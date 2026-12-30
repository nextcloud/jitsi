<?php

declare(strict_types=1);

namespace OCA\jitsi\Service;

use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\FeaturePolicy;
use OCP\AppFramework\Http\Response;

class PolicyBuilder {
	public function applyRoomPolicies(
		Response $response,
		?string $jitsiServerUrl,
		string $requestProtocol,
		string $requestHost
	): void {
		$parsedJitsi = $this->parseHttpOrigin($jitsiServerUrl);
		if ($parsedJitsi === null) {
			return;
		}

		[$frameDomain, $jitsiOrigin] = $parsedJitsi;

		$csp = new ContentSecurityPolicy();
		$csp->addAllowedFrameDomain($frameDomain);
		$response->setContentSecurityPolicy($csp);

		$fp = new FeaturePolicy();
		$hostOrigin = $this->buildRequestOrigin($requestProtocol, $requestHost);
		if ($hostOrigin !== null) {
			$fp->addAllowedCameraDomain($hostOrigin);
			$fp->addAllowedMicrophoneDomain($hostOrigin);
		}
		$fp->addAllowedCameraDomain($jitsiOrigin);
		$fp->addAllowedMicrophoneDomain($jitsiOrigin);
		$response->setFeaturePolicy($fp);
	}

	/**
	 * @return array{0: string, 1: string}|null
	 */
	private function parseHttpOrigin(?string $url): ?array {
		if ($url === null || trim($url) === '') {
			return null;
		}

		$parts = parse_url($url);
		if (!is_array($parts)) {
			return null;
		}

		$scheme = strtolower((string) ($parts['scheme'] ?? ''));
		$host = (string) ($parts['host'] ?? '');
		if (($scheme !== 'http' && $scheme !== 'https') || $host === '') {
			return null;
		}

		$portSuffix = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
		$authority = $host . $portSuffix;
		return [$authority, $scheme . '://' . $authority];
	}

	private function buildRequestOrigin(string $protocol, string $host): ?string {
		$normalizedProtocol = strtolower(trim($protocol));
		$normalizedHost = trim($host);
		if (($normalizedProtocol !== 'http' && $normalizedProtocol !== 'https') || $normalizedHost === '') {
			return null;
		}

		return $normalizedProtocol . '://' . $normalizedHost;
	}
}
