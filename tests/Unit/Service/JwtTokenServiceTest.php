<?php

declare(strict_types=1);

namespace OCA\jitsi\Tests\Service;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use OCA\jitsi\Config\Config;
use OCA\jitsi\Db\Room;
use OCA\jitsi\Service\JwtTokenService;
use OCP\IConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JwtTokenServiceTest extends TestCase {
	private function makeConfig(array $values): Config {
		$icfg = new class($values) implements IConfig {
			/** @param array<string, mixed> $values */
			public function __construct(private array $values) {
			}

			public function getAppValue($appName, $key, $default = ''): mixed {
				return $this->values[$key] ?? $default;
			}

			public function setAppValue($appName, $key, $value): void {
				$this->values[$key] = $value;
			}

			public function getUserValue($userId, $appName, $key, $default = ''): mixed {
				return $default;
			}
		};

		return new Config($icfg);
	}

	private function makeRoom(string $publicId, string $name = 'Standup'): Room {
		$room = new Room();
		$room->setPublicId($publicId);
		$room->setName($name);
		$room->setCreatorId('alice');
		return $room;
	}

	public function testCreateRoomTokenEncodesVerifiableHs256Payload(): void {
		$secret = 'test-signing-secret-32-bytes-minimum!!';
		$config = $this->makeConfig([
			Config::KEY_JWT_SECRET => $secret,
			Config::KEY_JWT_APP_ID => 'nextcloud-app',
			Config::KEY_JWT_AUDIENCE => 'jitsi-aud',
			Config::KEY_JWT_ISSUER => 'jitsi-iss',
		]);
		$room = $this->makeRoom('550e8400-e29b-41d4-a716-446655440000');
		$now = 1798560000;

		$service = new JwtTokenService();
		$token = $service->createRoomToken($room, 'Alice Lovelace', $config, $now);

		self::assertIsString($token);
		$decoded = JWT::decode($token, new Key($secret, 'HS256'));

		self::assertSame('Alice Lovelace', $decoded->context->user->name);
		self::assertSame('jitsi-aud', $decoded->aud);
		self::assertSame('jitsi-iss', $decoded->iss);
		self::assertSame('*', $decoded->sub);
		self::assertSame('550e8400-e29b-41d4-a716-446655440000', $decoded->room);
		self::assertSame($now, $decoded->iat);
		self::assertSame($now + 43200, $decoded->exp);
	}

	public function testAudienceAndIssuerFallBackToAppId(): void {
		$secret = 'fallback-secret-value-at-least-32-chars';
		$config = $this->makeConfig([
			Config::KEY_JWT_SECRET => $secret,
			Config::KEY_JWT_APP_ID => 'shared-app-id',
		]);
		$room = $this->makeRoom('room-123');

		$token = (new JwtTokenService())->createRoomToken($room, null, $config, 1798560000);

		self::assertIsString($token);
		$decoded = JWT::decode($token, new Key($secret, 'HS256'));
		self::assertSame('shared-app-id', $decoded->aud);
		self::assertSame('shared-app-id', $decoded->iss);
		self::assertSame('', $decoded->context->user->name);
	}

	#[DataProvider('missingSecretProvider')]
	public function testEmptyOrMissingSecretReturnsNull(?string $secret): void {
		$values = $secret === null ? [] : [Config::KEY_JWT_SECRET => $secret];
		$config = $this->makeConfig($values);
		$room = $this->makeRoom('room-123');

		$token = (new JwtTokenService())->createRoomToken($room, 'Bob', $config, 1798560000);

		self::assertNull($token);
	}

	/**
	 * @return array<string, array{0: ?string}>
	 */
	public static function missingSecretProvider(): array {
		return [
			'unset' => [null],
			'empty' => [''],
			'whitespace' => ['   '],
		];
	}
}
