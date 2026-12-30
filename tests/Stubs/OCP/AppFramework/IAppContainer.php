<?php

declare(strict_types=1);

namespace OCP\AppFramework;

interface IAppContainer {
	public function get(string $id): mixed;

	public function query(string $name, bool $autoload = true): mixed;
}
