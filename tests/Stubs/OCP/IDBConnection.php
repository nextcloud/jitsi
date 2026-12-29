<?php

declare(strict_types=1);

namespace OCP;

interface IDBConnection {
	/**
	 * @return mixed
	 */
	public function getQueryBuilder();
}
