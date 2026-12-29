<?php

declare(strict_types=1);

namespace OCP\AppFramework\Http;

class EmptyContentSecurityPolicy {
	/** @var array<string> */
	protected array $allowedFrameDomains = [];

	public function addAllowedFrameDomain(string $domain): self {
		$this->allowedFrameDomains[] = $domain;
		return $this;
	}

	/**
	 * @return array<string>
	 */
	public function getAllowedFrameDomains(): array {
		return $this->allowedFrameDomains;
	}
}
