<?php

declare(strict_types=1);

namespace OCP\AppFramework\Http;

use OCP\AppFramework\Http;

class StreamResponse extends Response {
	private mixed $filePath;

	/**
	 * @param mixed $filePath
	 * @param int $status
	 * @param array<string, string> $headers
	 */
	public function __construct(mixed $filePath, int $status = Http::STATUS_OK, array $headers = []) {
		$this->filePath = $filePath;
		$this->status = $status;
		$this->headers = $headers;
	}

	public function getFilePath(): mixed {
		return $this->filePath;
	}
}
