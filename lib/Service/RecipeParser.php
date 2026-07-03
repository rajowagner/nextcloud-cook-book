<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Service;

use OCA\MdCookbook\Exception\InvalidRecipeException;
use OCA\MdCookbook\Model\Ingredient;
use OCA\MdCookbook\Model\Recipe;
use OCA\MdCookbook\Model\RelatedLink;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Converts between the on-disk Markdown-with-YAML-frontmatter representation and
 * the in-memory {@see Recipe} model. The Markdown file is the source of truth,
 * so parsing must be tolerant of files hand-edited outside the app.
 */
class RecipeParser {
	private const DELIMITER = '---';

	/**
	 * Parse a recipe.md file's content into a Recipe.
	 *
	 * @throws InvalidRecipeException if the frontmatter is not valid YAML
	 */
	public function parse(string $content): Recipe {
		[$frontmatter, $body] = $this->split($content);

		try {
			$meta = $frontmatter === '' ? [] : (Yaml::parse($frontmatter) ?? []);
		} catch (ParseException $e) {
			throw new InvalidRecipeException('Invalid YAML frontmatter: ' . $e->getMessage(), 0, $e);
		}
		if (!is_array($meta)) {
			$meta = [];
		}

		$recipe = new Recipe();
		$recipe->uuid = (string)($meta['uuid'] ?? '');
		$recipe->title = (string)($meta['title'] ?? '');
		$recipe->description = (string)($meta['description'] ?? '');
		$recipe->servings = isset($meta['servings']) ? (int)$meta['servings'] : null;
		$recipe->prepTime = isset($meta['prepTime']) ? (int)$meta['prepTime'] : null;
		$recipe->cookTime = isset($meta['cookTime']) ? (int)$meta['cookTime'] : null;
		$recipe->image = isset($meta['image']) && $meta['image'] !== '' ? (string)$meta['image'] : null;
		$recipe->categories = $this->stringList($meta['categories'] ?? []);
		$recipe->tags = $this->stringList($meta['tags'] ?? []);

		foreach ($this->asList($meta['ingredients'] ?? []) as $raw) {
			if (is_array($raw)) {
				$recipe->ingredients[] = Ingredient::fromArray($raw);
			} elseif (is_string($raw) && trim($raw) !== '') {
				// Tolerate a plain-string ingredient written by hand.
				$recipe->ingredients[] = new Ingredient(null, null, trim($raw));
			}
		}

		foreach ($this->asList($meta['related'] ?? []) as $raw) {
			if (is_array($raw) && isset($raw['uuid'])) {
				$recipe->related[] = RelatedLink::fromArray($raw);
			}
		}

		$recipe->instructions = trim($body);

		return $recipe;
	}

	/**
	 * Serialize a Recipe back into recipe.md content. Round-trips losslessly
	 * with {@see parse()} for the structured fields.
	 */
	public function serialize(Recipe $recipe): string {
		$meta = [
			'uuid' => $recipe->uuid,
			'title' => $recipe->title,
		];
		if ($recipe->description !== '') {
			$meta['description'] = $recipe->description;
		}
		if ($recipe->servings !== null) {
			$meta['servings'] = $recipe->servings;
		}
		if ($recipe->prepTime !== null) {
			$meta['prepTime'] = $recipe->prepTime;
		}
		if ($recipe->cookTime !== null) {
			$meta['cookTime'] = $recipe->cookTime;
		}
		if ($recipe->categories !== []) {
			$meta['categories'] = array_values($recipe->categories);
		}
		if ($recipe->tags !== []) {
			$meta['tags'] = array_values($recipe->tags);
		}
		if ($recipe->ingredients !== []) {
			$meta['ingredients'] = array_map(
				static fn (Ingredient $i) => $i->toFrontmatter(),
				$recipe->ingredients,
			);
		}
		if ($recipe->related !== []) {
			$meta['related'] = array_map(
				static fn (RelatedLink $r) => $r->toFrontmatter(),
				$recipe->related,
			);
		}
		if ($recipe->image !== null) {
			$meta['image'] = $recipe->image;
		}

		// Flow style for the leaf maps (ingredients/related) keeps them on one
		// line each, matching the documented format.
		$yaml = Yaml::dump($meta, 4, 2, Yaml::DUMP_NULL_AS_TILDE);

		return self::DELIMITER . "\n" . $yaml . self::DELIMITER . "\n\n" . trim($recipe->instructions) . "\n";
	}

	/**
	 * Split raw content into [frontmatter, body]. If there is no frontmatter
	 * block the whole content is treated as the body.
	 *
	 * @return array{0: string, 1: string}
	 */
	private function split(string $content): array {
		// Normalise line endings so CRLF files (e.g. edited on Windows) parse.
		$content = str_replace(["\r\n", "\r"], "\n", $content);
		$content = ltrim($content, "\xEF\xBB\xBF"); // strip UTF-8 BOM

		if (!str_starts_with($content, self::DELIMITER . "\n")) {
			return ['', $content];
		}

		$rest = substr($content, strlen(self::DELIMITER) + 1);
		$end = strpos($rest, "\n" . self::DELIMITER);
		if ($end === false) {
			return ['', $content];
		}

		$frontmatter = substr($rest, 0, $end + 1);
		$body = substr($rest, $end + 1 + strlen(self::DELIMITER));

		return [$frontmatter, ltrim($body, "\n")];
	}

	/** @return list<mixed> */
	private function asList(mixed $value): array {
		if (is_array($value)) {
			return array_values($value);
		}
		return [];
	}

	/** @return string[] */
	private function stringList(mixed $value): array {
		if (is_string($value)) {
			$value = array_map('trim', explode(',', $value));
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
