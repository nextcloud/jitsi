<?php

declare(strict_types=1);

namespace OCP\Search;

class SearchResultEntry {
	public string $thumbnailUrl;
	public string $title;
	public string $subline;
	public string $resourceUrl;
	public string $icon;
	public bool $rounded;

	public function __construct(
		string $thumbnailUrl,
		string $title,
		string $subline,
		string $resourceUrl,
		string $icon = '',
		bool $rounded = false
	) {
		$this->thumbnailUrl = $thumbnailUrl;
		$this->title = $title;
		$this->subline = $subline;
		$this->resourceUrl = $resourceUrl;
		$this->icon = $icon;
		$this->rounded = $rounded;
	}
}
