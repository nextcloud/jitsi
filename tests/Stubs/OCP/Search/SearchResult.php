<?php

declare(strict_types=1);

namespace OCP\Search;

class SearchResult {
	private string $name;
	/** @var array<SearchResultEntry> */
	private array $entries;

	/**
	 * @param string $name
	 * @param array<SearchResultEntry> $entries
	 */
	private function __construct(string $name, array $entries) {
		$this->name = $name;
		$this->entries = $entries;
	}

	/**
	 * @param string $name
	 * @param array<SearchResultEntry> $entries
	 */
	public static function complete(string $name, array $entries): self {
		return new self($name, $entries);
	}

	public function getName(): string {
		return $this->name;
	}

	/**
	 * @return array<SearchResultEntry>
	 */
	public function getEntries(): array {
		return $this->entries;
	}
}
