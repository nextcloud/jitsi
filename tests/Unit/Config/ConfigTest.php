<?php

declare(strict_types=1);

namespace OCA\jitsi\Tests\Config;

use OCA\jitsi\AppInfo\Application;
use OCA\jitsi\Config\Config;
use OCA\jitsi\Tests\TestConfig;
use OCP\IConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase {
	private function makeStore(array $initial = []): IConfig {
		return new class($initial) implements IConfig {
			/** @param array<string, mixed> $data */
			public function __construct(public array $data) {
			}

			public function getAppValue($appName, $key, $default = ''): mixed {
				if ($appName !== Application::APP_ID) {
					return $default;
				}
				return $this->data[$key] ?? $default;
			}

			public function setAppValue($appName, $key, $value): void {
				$this->data[$key] = $value;
			}

			public function getUserValue($userId, $appName, $key, $default = ''): mixed {
				return $default;
			}
		};
	}

	#[DataProvider('legacyKeysProvider')]
	public function testPreservesAllSevenLegacyAppConfigKeys(
		string $constantValue,
		string $expectedKey,
		string $storedValue,
		string $getterMethod
	): void {
		self::assertSame($expectedKey, $constantValue);
		$config = new Config($this->makeStore([$expectedKey => $storedValue]));
		self::assertSame($storedValue, $config->$getterMethod());
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
	 */
	public static function legacyKeysProvider(): array {
		return [
			'jitsi_server_url' => [Config::KEY_JITSI_SERVER_URL, 'jitsi_server_url', TestConfig::jitsiServerUrl(), 'jitsiServerUrl'],
			'jwt_secret' => [Config::KEY_JWT_SECRET, 'jwt_secret', 's3cr3t', 'jwtSecret'],
			'jwt_app_id' => [Config::KEY_JWT_APP_ID, 'jwt_app_id', 'app-id', 'jwtAppId'],
			'jwt_audience' => [Config::KEY_JWT_AUDIENCE, 'jwt_audience', 'aud-1', 'jwtAudience'],
			'jwt_issuer' => [Config::KEY_JWT_ISSUER, 'jwt_issuer', 'iss-1', 'jwtIssuer'],
			'help_link' => [Config::KEY_HELP_LINK, 'help_link', 'https://docs.example.com', 'helpLink'],
		];
	}

	#[DataProvider('displayFlagProvider')]
	public function testDisplayJoinUsingTheJitsiAppCoercion(?string $stored, bool $expected): void {
		$initial = $stored === null ? [] : [Config::KEY_DISPLAY_JOIN_USING_THE_JITSI_APP => $stored];
		$config = new Config($this->makeStore($initial));
		self::assertSame($expected, $config->displayJoinUsingTheJitsiApp());
	}

	/**
	 * @return array<string, array{0: ?string, 1: bool}>
	 */
	public static function displayFlagProvider(): array {
		return [
			'unset defaults true' => [null, true],
			'empty defaults true' => ['', true],
			'one is true' => ['1', true],
			'zero is false' => ['0', false],
		];
	}

	public function testUpdateJitsiServerUrlPersistsUnderJitsiAppId(): void {
		$store = $this->makeStore();
		$config = new Config($store);
		$serverUrl = TestConfig::jitsiServerUrl();
		$config->updateJitsiServerUrl($serverUrl);
		self::assertSame($serverUrl, $config->jitsiServerUrl());
	}
}
