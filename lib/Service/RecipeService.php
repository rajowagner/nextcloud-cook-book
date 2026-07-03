<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Service;

use OCA\MdCookbook\Db\RecipeIndex;
use OCA\MdCookbook\Db\RecipeIndexMapper;
use OCA\MdCookbook\Exception\InvalidRecipeException;
use OCA\MdCookbook\Exception\RecipeNotFoundException;
use OCA\MdCookbook\Model\Ingredient;
use OCA\MdCookbook\Model\Recipe;
use OCA\MdCookbook\Model\RelatedLink;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\Security\ISecureRandom;

/**
 * Orchestrates recipe operations across the file store (source of truth) and the
 * database index (search cache). Every write updates both.
 */
class RecipeService {
	public function __construct(
		private RecipeFileMapper $files,
		private RecipeIndexMapper $index,
		private IngredientParser $ingredientParser,
		private ImageService $images,
		private ISecureRandom $random,
	) {
	}

	/**
	 * Lightweight listing from the index (no instructions body).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function list(string $userId, ?string $search = null, ?string $category = null, ?string $tag = null): array {
		$rows = $this->index->findAll($userId, $search, $category, $tag);
		return array_map(fn (RecipeIndex $r) => $this->summary($r), $rows);
	}

	/** Full recipe, read fresh from the file (authoritative). */
	public function get(string $userId, string $uuid): Recipe {
		$path = $this->pathFor($userId, $uuid);
		return $this->files->readByPath($userId, $path);
	}

	public function create(string $userId, array $data): Recipe {
		$recipe = $this->hydrate(new Recipe(), $data);
		if (trim($recipe->title) === '') {
			throw new InvalidRecipeException('A recipe needs a title.');
		}
		$recipe->uuid = $this->newUuid();

		$path = $this->files->save($userId, $recipe, null);
		$recipe->path = $path;
		$this->indexRecipe($userId, $recipe);

		return $recipe;
	}

	public function update(string $userId, string $uuid, array $data): Recipe {
		$path = $this->pathFor($userId, $uuid);
		$existing = $this->files->readByPath($userId, $path);

		// Apply incoming fields on top of the existing recipe so unspecified
		// fields (notably the image) are preserved.
		$recipe = $this->hydrate($existing, $data);
		$recipe->uuid = $uuid;

		$newPath = $this->files->save($userId, $recipe, $path);
		$recipe->path = $newPath;
		$this->indexRecipe($userId, $recipe);

		return $recipe;
	}

	/** Store/replace the main image for a recipe and record it in the file. */
	public function setImage(string $userId, string $uuid, string $content, string $mime): Recipe {
		$this->images->assertSize(strlen($content));
		$extension = $this->images->extensionForMime($mime);

		$path = $this->pathFor($userId, $uuid);
		$recipe = $this->files->readByPath($userId, $path);

		$filename = $this->files->saveImage($userId, $path, $content, $extension);
		$recipe->image = $filename;
		$this->files->save($userId, $recipe, $path);
		$this->indexRecipe($userId, $recipe);

		return $recipe;
	}

	/**
	 * Return the raw bytes + mime of a recipe's main image, or null if none.
	 *
	 * @return array{content: string, mime: string}|null
	 */
	public function getImage(string $userId, string $uuid): ?array {
		$path = $this->pathFor($userId, $uuid);
		$recipe = $this->files->readByPath($userId, $path);
		if ($recipe->image === null) {
			return null;
		}
		return $this->files->getImage($userId, $path, $recipe->image);
	}

	public function delete(string $userId, string $uuid): void {
		$path = $this->pathFor($userId, $uuid);
		$this->files->delete($userId, $path);
		$this->index->deleteByUuid($userId, $uuid);
	}

	/**
	 * Rebuild the index from the files on disk. Adopts hand-created files that
	 * lack a uuid by generating one and writing it back.
	 *
	 * @return int number of recipes indexed
	 */
	public function reindex(string $userId): int {
		$this->index->deleteAllForUser($userId);
		$count = 0;
		foreach ($this->files->listRecipes($userId) as $recipe) {
			if ($recipe->uuid === '') {
				$recipe->uuid = $this->newUuid();
				// Persist the new id back into the file.
				$recipe->path = $this->files->save($userId, $recipe, $recipe->path);
			}
			$this->indexRecipe($userId, $recipe);
			$count++;
		}
		return $count;
	}

	/**
	 * Resolve a recipe's outgoing links and incoming backlinks to lightweight
	 * cards. Dangling links (target deleted) are reported with available=false.
	 *
	 * @return array{links: array<int,array<string,mixed>>, backlinks: array<int,array<string,mixed>>}
	 */
	public function getRelated(string $userId, string $uuid): array {
		$recipe = $this->get($userId, $uuid);

		$links = [];
		foreach ($recipe->related as $link) {
			$links[] = $this->resolveLink($userId, $link);
		}

		$backlinks = [];
		foreach ($this->index->findBacklinks($userId, $uuid) as $row) {
			$backlinks[] = $this->summary($row);
		}

		return ['links' => $links, 'backlinks' => $backlinks];
	}

	/** @return array<int, array{name: string, count: int}> */
	public function categories(string $userId): array {
		return $this->tally($userId, fn (RecipeIndex $r) => $r->getCategoriesArray());
	}

	/** @return array<int, array{name: string, count: int}> */
	public function tags(string $userId): array {
		return $this->tally($userId, fn (RecipeIndex $r) => $r->getTagsArray());
	}

	// ---- internals ---------------------------------------------------------

	private function pathFor(string $userId, string $uuid): string {
		try {
			return $this->index->findByUuid($userId, $uuid)->getPath();
		} catch (DoesNotExistException $e) {
			throw new RecipeNotFoundException('No recipe with uuid ' . $uuid, 0, $e);
		}
	}

	private function hydrate(Recipe $recipe, array $data): Recipe {
		if (array_key_exists('title', $data)) {
			$recipe->title = trim((string)$data['title']);
		}
		if (array_key_exists('description', $data)) {
			$recipe->description = (string)$data['description'];
		}
		if (array_key_exists('servings', $data)) {
			$recipe->servings = $this->intOrNull($data['servings']);
		}
		if (array_key_exists('prepTime', $data)) {
			$recipe->prepTime = $this->intOrNull($data['prepTime']);
		}
		if (array_key_exists('cookTime', $data)) {
			$recipe->cookTime = $this->intOrNull($data['cookTime']);
		}
		if (array_key_exists('instructions', $data)) {
			$recipe->instructions = (string)$data['instructions'];
		}
		if (array_key_exists('image', $data)) {
			$recipe->image = $data['image'] !== null && $data['image'] !== '' ? (string)$data['image'] : null;
		}
		if (array_key_exists('categories', $data)) {
			$recipe->categories = $this->stringList($data['categories']);
		}
		if (array_key_exists('tags', $data)) {
			$recipe->tags = $this->stringList($data['tags']);
		}
		if (array_key_exists('ingredients', $data) && is_array($data['ingredients'])) {
			$recipe->ingredients = array_values(array_filter(array_map(
				fn ($i) => $this->toIngredient($i),
				$data['ingredients'],
			), fn (Ingredient $i) => $i->item !== ''));
		}
		if (array_key_exists('related', $data) && is_array($data['related'])) {
			$recipe->related = array_values(array_filter(array_map(
				fn ($r) => is_array($r) && isset($r['uuid']) && $r['uuid'] !== ''
					? RelatedLink::fromArray($r) : null,
				$data['related'],
			)));
		}
		return $recipe;
	}

	private function toIngredient(mixed $raw): Ingredient {
		if (is_array($raw)) {
			// A structured object with no qty/unit but an item string still gets
			// a best-effort parse so "200 g flour" typed into one field works.
			if (($raw['qty'] ?? null) === null && ($raw['unit'] ?? null) === null && isset($raw['item'])) {
				return $this->ingredientParser->parse((string)$raw['item']);
			}
			return Ingredient::fromArray($raw);
		}
		return $this->ingredientParser->parse((string)$raw);
	}

	private function indexRecipe(string $userId, Recipe $recipe): void {
		try {
			$row = $this->index->findByUuid($userId, $recipe->uuid);
			$new = false;
		} catch (DoesNotExistException) {
			$row = new RecipeIndex();
			$row->setUuid($recipe->uuid);
			$row->setUserId($userId);
			$new = true;
		}

		$row->setPath((string)$recipe->path);
		$row->setTitle($recipe->title);
		$row->setDescription($recipe->description);
		$row->setCategories(json_encode(array_values($recipe->categories)));
		$row->setTags(json_encode(array_values($recipe->tags)));
		$row->setPrepTime($recipe->prepTime);
		$row->setCookTime($recipe->cookTime);
		$row->setImage($recipe->image);
		$row->setRelated(json_encode(array_map(
			static fn (RelatedLink $l) => $l->uuid,
			$recipe->related,
		)));
		$row->setSearchText($this->buildSearchText($recipe));
		$row->setMtime(time());

		if ($new) {
			$this->index->insert($row);
		} else {
			$this->index->update($row);
		}
	}

	private function buildSearchText(Recipe $recipe): string {
		$parts = [$recipe->title, $recipe->description];
		foreach ($recipe->ingredients as $ing) {
			$parts[] = $ing->item;
		}
		$parts = array_merge($parts, $recipe->categories, $recipe->tags);
		return mb_strtolower(trim(implode(' ', array_filter($parts))));
	}

	private function resolveLink(string $userId, RelatedLink $link): array {
		try {
			$row = $this->index->findByUuid($userId, $link->uuid);
			return [
				'uuid' => $link->uuid,
				'relation' => $link->relation,
				'label' => $row->getTitle(),
				'hasImage' => $row->getImage() !== null,
				'available' => true,
			];
		} catch (DoesNotExistException) {
			return [
				'uuid' => $link->uuid,
				'relation' => $link->relation,
				'label' => $link->label,
				'hasImage' => false,
				'available' => false,
			];
		}
	}

	private function summary(RecipeIndex $r): array {
		return [
			'uuid' => $r->getUuid(),
			'title' => $r->getTitle(),
			'description' => $r->getDescription(),
			'prepTime' => $r->getPrepTime(),
			'cookTime' => $r->getCookTime(),
			'totalTime' => $r->getPrepTime() !== null || $r->getCookTime() !== null
				? ($r->getPrepTime() ?? 0) + ($r->getCookTime() ?? 0)
				: null,
			'categories' => $r->getCategoriesArray(),
			'tags' => $r->getTagsArray(),
			'hasImage' => $r->getImage() !== null,
		];
	}

	/**
	 * @param callable(RecipeIndex): string[] $extract
	 * @return array<int, array{name: string, count: int}>
	 */
	private function tally(string $userId, callable $extract): array {
		$counts = [];
		foreach ($this->index->findAll($userId) as $row) {
			foreach ($extract($row) as $value) {
				$counts[$value] = ($counts[$value] ?? 0) + 1;
			}
		}
		ksort($counts, SORT_NATURAL | SORT_FLAG_CASE);
		$out = [];
		foreach ($counts as $name => $count) {
			$out[] = ['name' => (string)$name, 'count' => $count];
		}
		return $out;
	}

	private function newUuid(): string {
		// RFC 4122 v4 UUID built from a cryptographically secure hex source.
		$hex = $this->random->generate(32, ISecureRandom::CHAR_DIGITS . 'abcdef');
		return sprintf(
			'%s-%s-4%s-%s%s-%s',
			substr($hex, 0, 8),
			substr($hex, 8, 4),
			substr($hex, 13, 3),
			dechex(8 + random_int(0, 3)),
			substr($hex, 17, 3),
			substr($hex, 20, 12),
		);
	}

	private function intOrNull(mixed $v): ?int {
		if ($v === null || $v === '') {
			return null;
		}
		return (int)$v;
	}

	/** @return string[] */
	private function stringList(mixed $value): array {
		if (is_string($value)) {
			$value = explode(',', $value);
		}
		if (!is_array($value)) {
			return [];
		}
		$out = [];
		foreach ($value as $v) {
			$v = trim((string)$v);
			if ($v !== '') {
				$out[] = $v;
			}
		}
		return array_values(array_unique($out));
	}
}
