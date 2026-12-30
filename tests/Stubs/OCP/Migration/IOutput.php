<?php

declare(strict_types=1);

namespace OCP\Migration;

interface IOutput {
	public function info(string $message): void;
}
