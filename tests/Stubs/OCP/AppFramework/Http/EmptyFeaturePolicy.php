<?php

declare(strict_types=1);

namespace OCP\AppFramework\Http;

class EmptyFeaturePolicy {
	/** @var array<string> */
	protected array $cameraDomains = [];

	/** @var array<string> */
	protected array $microphoneDomains = [];

	public function addAllowedCameraDomain(string $domain): self {
		$this->cameraDomains[] = $domain;
		return $this;
	}

	public function addAllowedMicrophoneDomain(string $domain): self {
		$this->microphoneDomains[] = $domain;
		return $this;
	}

	/**
	 * @return array<string>
	 */
	public function getAllowedCameraDomains(): array {
		return $this->cameraDomains;
	}

	/**
	 * @return array<string>
	 */
	public function getAllowedMicrophoneDomains(): array {
		return $this->microphoneDomains;
	}
}
