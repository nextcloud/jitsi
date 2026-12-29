<?php

declare(strict_types=1);

namespace OCP\AppFramework\Bootstrap;

interface IRegistrationContext {
	public function registerSearchProvider(string $provider): void;
}
