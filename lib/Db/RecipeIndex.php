<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Db;

use OCP\AppFramework\Db\Entity;

/**
 * Search-index row for one recipe. The Markdown file is authoritative; this
 * table is a rebuildable cache that powers fast listing, filtering and search.
 *
 * @method string getUuid()
 * @method void setUuid(string $uuid)
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getPath()
 * @method void setPath(string $path)
 * @method string getTitle()
 * @method void setTitle(string $title)
 * @method string|null getDescription()
 * @method void setDescription(?string $description)
 * @method string|null getCategories()
 * @method void setCategories(?string $categories)
 * @method string|null getTags()
 * @method void setTags(?string $tags)
 * @method int|null getPrepTime()
 * @method void setPrepTime(?int $prepTime)
 * @method int|null getCookTime()
 * @method void setCookTime(?int $cookTime)
 * @method string|null getImage()
 * @method void setImage(?string $image)
 * @method string|null getRelated()
 * @method void setRelated(?string $related)
 * @method string|null getSearchText()
 * @method void setSearchText(?string $searchText)
 * @method int getMtime()
 * @method void setMtime(int $mtime)
 */
class RecipeIndex extends Entity {
	protected string $uuid = '';
	protected string $userId = '';
	protected string $path = '';
	protected string $title = '';
	protected ?string $description = null;
	protected ?string $categories = null;
	protected ?string $tags = null;
	protected ?int $prepTime = null;
	protected ?int $cookTime = null;
	protected ?string $image = null;
	protected ?string $related = null;
	protected ?string $searchText = null;
	protected int $mtime = 0;

	public function __construct() {
		$this->addType('prepTime', 'integer');
		$this->addType('cookTime', 'integer');
		$this->addType('mtime', 'integer');
	}

	/** @return string[] */
	public function getCategoriesArray(): array {
		return $this->jsonArray($this->categories);
	}

	/** @return string[] */
	public function getTagsArray(): array {
		return $this->jsonArray($this->tags);
	}

	/** @return string[] uuids of related recipes */
	public function getRelatedArray(): array {
		return $this->jsonArray($this->related);
	}

	/** @return string[] */
	private function jsonArray(?string $json): array {
		if ($json === null || $json === '') {
			return [];
		}
		$decoded = json_decode($json, true);
		return is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];
	}
}
