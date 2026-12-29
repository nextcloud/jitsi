<?php

declare(strict_types=1);

namespace OCA\jitsi\Tests\Service;

use OCA\jitsi\Service\PolicyBuilder;
use OCA\jitsi\Tests\TestConfig;
use OCP\AppFramework\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PolicyBuilderTest extends TestCase {
	#[DataProvider('validServerUrlProvider')]
	public function testAppliesExpectedCspAndFeaturePolicy(
		string $jitsiServerUrl,
		string $requestProto,
		string $requestHost,
		string $expectedFrameDomain,
		array $expectedMediaDomains
	): void {
		$response = new Response();
		$builder = new PolicyBuilder();

		$builder->applyRoomPolicies($response, $jitsiServerUrl, $requestProto, $requestHost);

		$csp = $response->getContentSecurityPolicy();
		$fp = $response->getFeaturePolicy();

		self::assertNotNull($csp);
		self::assertNotNull($fp);
		self::assertSame([$expectedFrameDomain], $csp->getAllowedFrameDomains());
		self::assertSame($expectedMediaDomains, $fp->getAllowedCameraDomains());
		self::assertSame($expectedMediaDomains, $fp->getAllowedMicrophoneDomains());
		self::assertNotContains('https://nextcloud.local', $fp->getAllowedCameraDomains());
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: string, 3: string, 4: array<string>}>
	 */
	public static function validServerUrlProvider(): array {
		return [
			'standard https instance' => [
				TestConfig::jitsiServerUrl(),
				'https',
				TestConfig::nextcloudHost(),
				TestConfig::jitsiHost(),
				[TestConfig::nextcloudOrigin('https'), TestConfig::jitsiOrigin()],
			],
			'custom port and path' => [
				'https://meet.example.com:8443/subpath',
				'https',
				'cloud.example.com:8444',
				'meet.example.com:8443',
				['https://cloud.example.com:8444', 'https://meet.example.com:8443'],
			],
			'http dev request' => [
				'http://jitsi.local/',
				'http',
				'localhost',
				'jitsi.local',
				['http://localhost', 'http://jitsi.local'],
			],
		];
	}

	#[DataProvider('invalidOrEmptyUrlProvider')]
	public function testSkipsPoliciesForEmptyOrUnsafeUrls(?string $jitsiServerUrl): void {
		$response = new Response();
		$builder = new PolicyBuilder();

		$builder->applyRoomPolicies($response, $jitsiServerUrl, 'https', TestConfig::nextcloudHost());

		self::assertNull($response->getContentSecurityPolicy());
		self::assertNull($response->getFeaturePolicy());
	}

	/**
	 * @return array<string, array{0: ?string}>
	 */
	public static function invalidOrEmptyUrlProvider(): array {
		return [
			'null' => [null],
			'empty' => [''],
			'javascript scheme' => ['javascript:alert(1)'],
			'ftp scheme' => ['ftp://meet.example.com/'],
			'missing host' => ['https:///path-only'],
		];
	}

	public function testDoesNotReadSuperglobalServerHttpHost(): void {
		$source = file_get_contents(__DIR__ . '/../../../lib/Service/PolicyBuilder.php');
		self::assertIsString($source);
		self::assertStringNotContainsString('$_SERVER', $source);
		self::assertStringNotContainsString('nextcloud.local', $source);
	}
}
