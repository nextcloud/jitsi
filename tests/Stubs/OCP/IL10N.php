<?php

declare(strict_types=1);

namespace OCP;

interface IL10N {
	/**
	 * @param string $text
	 * @param array<mixed> $parameters
	 */
	public function t(string $text, $parameters = []): string;
}
