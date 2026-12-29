<?php

declare(strict_types=1);

namespace OCA\jitsi\Tests;

use RuntimeException;

/**
 * Loads non-production host and server fixtures from JSON config or env overrides.
 */
final class TestConfig {
	/**
	 * @return array<string, string>
	 */
	private static function readJsonFile(string $path): array {
		if (!is_file($path)) {
			return [];
		}

		$raw = file_get_contents($path);
		if ($raw === false) {
			throw new RuntimeException('Unable to read test config file: ' . $path);
		}

		$decoded = json_decode($raw, true);
		if (!is_array($decoded)) {
			throw new RuntimeException('Invalid JSON in test config file: ' . $path);
		}

		$result = [];
		foreach ($decoded as $key => $value) {
			if (is_string($key) && is_string($value) && $value !== '') {
				$result[$key] = $value;
			}
		}

		return $result;
	}

	private static function getValue(string $key, string $envName): string {
		$env = getenv($envName);
		if (is_string($env) && trim($env) !== '') {
			return trim($env);
		}

		$local = self::readJsonFile(__DIR__ . '/../test-config.local.json');
		if (isset($local[$key])) {
			return $local[$key];
		}

		$dist = self::readJsonFile(__DIR__ . '/../test-config.dist.json');
		if (isset($dist[$key])) {
			return $dist[$key];
		}

		throw new RuntimeException('Missing required test config key: ' . $key);
	}

	public static function nextcloudHost(): string {
		return self::getValue('nextcloudHost', 'JITSI_TEST_NEXTCLOUD_HOST');
	}

	public static function nextcloudOrigin(string $protocol = 'https'): string {
		return $protocol . '://' . self::nextcloudHost();
	}

	public static function jitsiServerUrl(): string {
		return self::getValue('jitsiServerUrl', 'JITSI_TEST_SERVER_URL');
	}

	/**
	 * @return array{scheme: string, authority: string}
	 */
	private static function parsedJitsiUrl(): array {
		$url = self::jitsiServerUrl();
		$parts = parse_url($url);
		if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
			throw new RuntimeException('Invalid jitsiServerUrl in test config: ' . $url);
		}

		$authority = $parts['host'];
		if (isset($parts['port'])) {
			$authority .= ':' . (string) $parts['port'];
		}

		return [
			'scheme' => strtolower($parts['scheme']),
			'authority' => $authority,
		];
	}

	public static function jitsiHost(): string {
		return self::parsedJitsiUrl()['authority'];
	}

	public static function jitsiOrigin(): string {
		$parsed = self::parsedJitsiUrl();
		return $parsed['scheme'] . '://' . $parsed['authority'];
	}
}
