<?php

declare(strict_types=1);

namespace OCP\AppFramework\Http;

use OCP\AppFramework\Http;

class TemplateResponse extends Response {
	public const RENDER_AS_USER = 'user';

	private string $appName;
	private string $templateName;
	/** @var array<string, mixed> */
	private array $params;
	private string $renderAs;

	/**
	 * @param string $appName
	 * @param string $templateName
	 * @param array<string, mixed> $params
	 * @param string $renderAs
	 * @param int $status
	 * @param array<string, string> $headers
	 */
	public function __construct(
		string $appName,
		string $templateName,
		array $params = [],
		string $renderAs = self::RENDER_AS_USER,
		int $status = Http::STATUS_OK,
		array $headers = []
	) {
		$this->appName = $appName;
		$this->templateName = $templateName;
		$this->params = $params;
		$this->renderAs = $renderAs;
		$this->status = $status;
		$this->headers = $headers;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getParams(): array {
		return $this->params;
	}

	public function getTemplateName(): string {
		return $this->templateName;
	}

	public function getRenderAs(): string {
		return $this->renderAs;
	}
}
