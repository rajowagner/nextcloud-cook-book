<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Model;

/**
 * In-memory representation of a recipe. This is the bridge between the Markdown
 * file on disk (see RecipeParser) and the JSON returned by the API.
 */
class Recipe implements \JsonSerializable {
	/** @var Ingredient[] */
	public array $ingredients = [];

	/** @var RelatedLink[] */
	public array $related = [];

	/** @var string[] */
	public array $categories = [];

	/** @var string[] */
	public array $tags = [];

	public function __construct(
		public string $uuid = '',
		public string $title = '',
		public string $description = '',
		public ?int $servings = null,
		public ?int $prepTime = null,
		public ?int $cookTime = null,
		public ?string $image = null,
		/** Raw Markdown body holding the preparation steps. */
		public string $instructions = '',
		/** Folder path inside the user's storage; not persisted in frontmatter. */
		public ?string $path = null,
	) {
	}

	/**
	 * Split the Markdown instructions body into discrete steps for the
	 * step-by-step cooking view. Recognises a numbered list ("1. ...") and
	 * falls back to blank-line separated paragraphs.
	 *
	 * @return string[]
	 */
	public function getSteps(): array {
		$body = trim($this->instructions);
		if ($body === '') {
			return [];
		}

		// Numbered / bulleted list -> one step per list item.
		if (preg_match('/^\s*(\d+[.)]|[-*])\s+/m', $body)) {
			$parts = preg_split('/^\s*(?:\d+[.)]|[-*])\s+/m', $body);
			$steps = array_map('trim', $parts ?: []);
			return array_values(array_filter($steps, static fn ($s) => $s !== ''));
		}

		// Otherwise split on blank lines.
		$parts = preg_split('/\n\s*\n/', $body) ?: [];
		$steps = array_map('trim', $parts);
		return array_values(array_filter($steps, static fn ($s) => $s !== ''));
	}

	public function jsonSerialize(): array {
		return [
			'uuid' => $this->uuid,
			'title' => $this->title,
			'description' => $this->description,
			'servings' => $this->servings,
			'prepTime' => $this->prepTime,
			'cookTime' => $this->cookTime,
			'totalTime' => $this->prepTime !== null || $this->cookTime !== null
				? ($this->prepTime ?? 0) + ($this->cookTime ?? 0)
				: null,
			'categories' => array_values($this->categories),
			'tags' => array_values($this->tags),
			'ingredients' => $this->ingredients,
			'related' => $this->related,
			'image' => $this->image,
			'instructions' => $this->instructions,
			'steps' => $this->getSteps(),
			'path' => $this->path,
		];
	}
}
