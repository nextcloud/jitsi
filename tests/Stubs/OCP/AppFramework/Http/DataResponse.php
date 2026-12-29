<?php

declare(strict_types=1);

namespace OCP\AppFramework\Http;

use OCP\AppFramework\Http;

class DataResponse extends Response {
	private mixed $data;

	/**
	 * @param mixed $data
	 * @param int $statusCode
	 * @param array<string, string> $headers
	 */
	public function __construct(mixed $data = [], int $statusCode = Http::STATUS_OK, array $headers = []) {
		$this->data = $data;
		$this->status = $statusCode;
		$this->headers = $headers;
	}

	public function getData(): mixed {
		return $this->data;
	}
}
