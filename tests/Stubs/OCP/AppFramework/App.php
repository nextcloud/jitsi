<?php

declare(strict_types=1);

namespace OCP\AppFramework;

class App {
	protected string $appName;

	/**
	 * @param string $appName
	 * @param array<mixed> $urlParams
	 */
	public function __construct(string $appName, array $urlParams = []) {
		$this->appName = $appName;
	}
}
