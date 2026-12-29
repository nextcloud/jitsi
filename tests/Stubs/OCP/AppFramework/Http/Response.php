<?php

declare(strict_types=1);

namespace OCP\AppFramework\Http;

use OCP\AppFramework\Http;

class Response {
	protected int $status = Http::STATUS_OK;
	/** @var array<string, string> */
	protected array $headers = [];
	protected ?EmptyContentSecurityPolicy $contentSecurityPolicy = null;
	protected ?EmptyFeaturePolicy $featurePolicy = null;

	public function setStatus(int $status): static {
		$this->status = $status;
		return $this;
	}

	public function getStatus(): int {
		return $this->status;
	}

	public function addHeader(string $name, string $value): static {
		$this->headers[$name] = $value;
		return $this;
	}

	public function cacheFor(int $cacheSeconds): static {
		return $this;
	}

	public function setContentSecurityPolicy(EmptyContentSecurityPolicy $csp): void {
		$this->contentSecurityPolicy = $csp;
	}

	public function getContentSecurityPolicy(): ?EmptyContentSecurityPolicy {
		return $this->contentSecurityPolicy;
	}

	public function setFeaturePolicy(EmptyFeaturePolicy $featurePolicy): static {
		$this->featurePolicy = $featurePolicy;
		return $this;
	}

	public function getFeaturePolicy(): ?EmptyFeaturePolicy {
		return $this->featurePolicy;
	}
}
