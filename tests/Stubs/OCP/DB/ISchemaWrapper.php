<?php

declare(strict_types=1);

namespace OCP\DB;

interface ISchemaWrapper {
	public function createTable(string $tableName): mixed;
}
