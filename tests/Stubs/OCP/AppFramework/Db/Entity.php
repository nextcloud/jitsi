<?php

declare(strict_types=1);

namespace OCP\AppFramework\Db;

abstract class Entity {
	protected mixed $id = null;

	/** @var array<string, string> */
	private array $fieldTypes = [];

	public function getId(): mixed {
		return $this->id;
	}

	public function setId(mixed $id): void {
		$this->id = $id;
	}

	protected function addType(string $fieldName, string $type): void {
		$this->fieldTypes[$fieldName] = $type;
	}

	/**
	 * @param array<mixed> $args
	 */
	public function __call(string $methodName, array $args): mixed {
		if (str_starts_with($methodName, 'get')) {
			$prop = lcfirst(substr($methodName, 3));
			return $this->$prop ?? null;
		}
		if (str_starts_with($methodName, 'set')) {
			$prop = lcfirst(substr($methodName, 3));
			$this->$prop = $args[0] ?? null;
			return null;
		}
		throw new \BadMethodCallException("Unknown method {$methodName}");
	}
}
