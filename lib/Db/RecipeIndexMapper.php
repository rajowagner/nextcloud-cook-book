<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<RecipeIndex>
 */
class RecipeIndexMapper extends QBMapper {
	public const TABLE = 'mdcookbook_recipes';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, self::TABLE, RecipeIndex::class);
	}

	/**
	 * @throws DoesNotExistException
	 */
	public function findByUuid(string $userId, string $uuid): RecipeIndex {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
			->andWhere($qb->expr()->eq('uuid', $qb->createNamedParameter($uuid)));
		return $this->findEntity($qb);
	}

	/**
	 * List recipes for a user, optionally filtered by free-text search, a
	 * category or a tag.
	 *
	 * @return RecipeIndex[]
	 */
	public function findAll(string $userId, ?string $search = null, ?string $category = null, ?string $tag = null): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)));

		if ($search !== null && trim($search) !== '') {
			$like = '%' . $this->db->escapeLikeParameter(mb_strtolower(trim($search))) . '%';
			$qb->andWhere($qb->expr()->like('search_text', $qb->createNamedParameter($like)));
		}
		if ($category !== null && $category !== '') {
			$qb->andWhere($qb->expr()->like('categories',
				$qb->createNamedParameter($this->jsonContains($category))));
		}
		if ($tag !== null && $tag !== '') {
			$qb->andWhere($qb->expr()->like('tags',
				$qb->createNamedParameter($this->jsonContains($tag))));
		}

		$qb->orderBy($qb->func()->lower('title'), 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * Recipes that link to the given uuid via their `related` list (backlinks).
	 *
	 * @return RecipeIndex[]
	 */
	public function findBacklinks(string $userId, string $uuid): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
			->andWhere($qb->expr()->like('related', $qb->createNamedParameter($this->jsonContains($uuid))));
		return $this->findEntities($qb);
	}

	public function deleteByUuid(string $userId, string $uuid): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
			->andWhere($qb->expr()->eq('uuid', $qb->createNamedParameter($uuid)));
		$qb->executeStatement();
	}

	public function deleteAllForUser(string $userId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)));
		$qb->executeStatement();
	}

	/** Match a value stored inside a JSON array string, e.g. ["Pasta","Quick"]. */
	private function jsonContains(string $value): string {
		return '%"' . $this->db->escapeLikeParameter($value) . '"%';
	}
}
