<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Service;

use OCA\MdCookbook\AppInfo\Application;
use OCA\MdCookbook\Exception\InvalidRecipeException;
use OCA\MdCookbook\Exception\RecipeNotFoundException;
use OCA\MdCookbook\Model\Recipe;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\Node;
use OCP\Files\NotFoundException;

/**
 * Low-level reading and writing of recipe folders inside a user's Nextcloud
 * Files. Each recipe lives in its own folder containing a {@see Application::RECIPE_FILE}
 * plus optional image files. Folder paths are stored relative to the user's
 * files root (e.g. "/Recipes/Spaghetti Carbonara").
 */
class RecipeFileMapper {
	public function __construct(
		private IRootFolder $rootFolder,
		private ConfigService $config,
		private RecipeParser $parser,
	) {
	}

	/** The configured recipe root folder, created on first use. */
	public function getRecipesFolder(string $userId): Folder {
		$userFolder = $this->rootFolder->getUserFolder($userId);
		$path = $this->config->getRecipeFolder($userId);

		if (!$userFolder->nodeExists($path)) {
			return $userFolder->newFolder($path);
		}
		$node = $userFolder->get($path);
		if (!$node instanceof Folder) {
			throw new InvalidRecipeException('Configured recipe path is not a folder: ' . $path);
		}
		return $node;
	}

	/**
	 * Read every recipe under the recipe root.
	 *
	 * @return Recipe[]
	 */
	public function listRecipes(string $userId): array {
		$root = $this->getRecipesFolder($userId);
		$recipes = [];
		foreach ($root->getDirectoryListing() as $node) {
			if (!$node instanceof Folder || !$node->nodeExists(Application::RECIPE_FILE)) {
				continue;
			}
			try {
				$recipes[] = $this->readFolder($userId, $node);
			} catch (InvalidRecipeException) {
				// Skip unparseable folders rather than failing the whole listing.
				continue;
			}
		}
		return $recipes;
	}

	/** Read a single recipe given its folder path relative to the user root. */
	public function readByPath(string $userId, string $path): Recipe {
		$node = $this->resolveFolder($userId, $path);
		return $this->readFolder($userId, $node);
	}

	private function readFolder(string $userId, Folder $folder): Recipe {
		try {
			$file = $folder->get(Application::RECIPE_FILE);
			$content = $file->getContent();
		} catch (NotFoundException $e) {
			throw new RecipeNotFoundException('recipe.md missing in ' . $folder->getName(), 0, $e);
		}
		$recipe = $this->parser->parse($content);
		$recipe->path = $this->relativePath($userId, $folder);
		return $recipe;
	}

	/**
	 * Create or update a recipe on disk. When $existingPath is given and the
	 * title changed, the folder is renamed. Returns the resulting folder path.
	 */
	public function save(string $userId, Recipe $recipe, ?string $existingPath = null): string {
		$root = $this->getRecipesFolder($userId);

		$folder = null;
		if ($existingPath !== null) {
			try {
				$folder = $this->resolveFolder($userId, $existingPath);
			} catch (RecipeNotFoundException) {
				$folder = null;
			}
		}

		$desiredName = $this->uniqueFolderName($root, $this->slug($recipe->title), $folder);

		if ($folder === null) {
			$folder = $root->newFolder($desiredName);
		} elseif ($folder->getName() !== $desiredName) {
			$folder->move($root->getPath() . '/' . $desiredName);
		}

		$content = $this->parser->serialize($recipe);
		if ($folder->nodeExists(Application::RECIPE_FILE)) {
			$folder->get(Application::RECIPE_FILE)->putContent($content);
		} else {
			$folder->newFile(Application::RECIPE_FILE, $content);
		}

		return $this->relativePath($userId, $folder);
	}

	public function delete(string $userId, string $path): void {
		$this->resolveFolder($userId, $path)->delete();
	}

	/**
	 * @return array{content: string, mime: string}|null
	 */
	public function getImage(string $userId, string $path, string $imageName): ?array {
		$folder = $this->resolveFolder($userId, $path);
		if ($imageName === '' || !$folder->nodeExists($imageName)) {
			return null;
		}
		$file = $folder->get($imageName);
		return ['content' => $file->getContent(), 'mime' => $file->getMimeType()];
	}

	/** Store the main image, returning the stored filename. */
	public function saveImage(string $userId, string $path, string $content, string $extension): string {
		$folder = $this->resolveFolder($userId, $path);
		$name = 'full.' . ltrim($extension, '.');
		if ($folder->nodeExists($name)) {
			$folder->get($name)->putContent($content);
		} else {
			$folder->newFile($name, $content);
		}
		return $name;
	}

	private function resolveFolder(string $userId, string $path): Folder {
		$userFolder = $this->rootFolder->getUserFolder($userId);
		try {
			$node = $userFolder->get($path);
		} catch (NotFoundException $e) {
			throw new RecipeNotFoundException('No recipe at ' . $path, 0, $e);
		}
		if (!$node instanceof Folder) {
			throw new RecipeNotFoundException('Not a recipe folder: ' . $path);
		}
		return $node;
	}

	private function relativePath(string $userId, Node $node): string {
		$userFolder = $this->rootFolder->getUserFolder($userId);
		$base = rtrim($userFolder->getPath(), '/');
		$full = $node->getPath();
		return str_starts_with($full, $base) ? substr($full, strlen($base)) : $full;
	}

	/** Turn a title into a safe folder name. */
	private function slug(string $title): string {
		$title = trim($title);
		if ($title === '') {
			return 'Recipe';
		}
		// Strip characters that are problematic across filesystems.
		$slug = preg_replace('#[/\\\\:*?"<>|]+#', ' ', $title) ?? $title;
		$slug = trim(preg_replace('/\s+/', ' ', $slug) ?? $slug);
		return $slug === '' ? 'Recipe' : mb_substr($slug, 0, 100);
	}

	/** Find a folder name not already taken (ignoring the folder being saved). */
	private function uniqueFolderName(Folder $root, string $base, ?Folder $current): string {
		$name = $base;
		$i = 2;
		while ($root->nodeExists($name)
			&& ($current === null || $root->get($name)->getId() !== $current->getId())) {
			$name = $base . ' ' . $i;
			$i++;
		}
		return $name;
	}
}
