<?php

declare(strict_types=1);

namespace OCP\AppFramework\Db;

use OCP\IDBConnection;

/**
 * @template T of Entity
 */
abstract class QBMapper {
	protected IDBConnection $db;
	protected string $tableName;
	protected ?string $entityClass;

	public function __construct(IDBConnection $db, string $tableName, ?string $entityClass = null) {
		$this->db = $db;
		$this->tableName = $tableName;
		$this->entityClass = $entityClass;
	}

	public function getTableName(): string {
		return $this->tableName;
	}

	/**
	 * @param T $entity
	 * @return T
	 */
	public function delete(Entity $entity): Entity {
		return $entity;
	}

	/**
	 * @param T $entity
	 * @return T
	 */
	public function insert(Entity $entity): Entity {
		return $entity;
	}

	/**
	 * @return array<T>
	 */
	protected function findEntities(mixed $query): array {
		return [];
	}
}
