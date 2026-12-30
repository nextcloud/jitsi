<?php

declare(strict_types=1);

namespace OCA\jitsi\Tests\Controller;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use OCA\jitsi\Config\Config;
use OCA\jitsi\Controller\RoomController;
use OCA\jitsi\Db\Room;
use OCA\jitsi\Db\RoomMapper;
use OCA\jitsi\Service\JwtTokenService;
use OCA\jitsi\Tests\TestConfig;
use OCP\AppFramework\Db\Entity;
use OCP\AppFramework\Http;
use OCP\IConfig;
use OCP\IDBConnection;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

final class RoomControllerTest extends TestCase {
	private function makeController(
		?string $userId,
		?IUser $user,
		array $roomsByPublicId = [],
		array $configValues = []
	): array {
		$request = new class implements IRequest {
			public function getServerProtocol(): string {
				return 'https';
			}

			public function getServerHost(): string {
				return TestConfig::nextcloudHost();
			}
		};

		$session = new class($user) implements IUserSession {
			public function __construct(private ?IUser $user) {
			}

			public function getUser(): ?IUser {
				return $this->user;
			}

			public function isLoggedIn(): bool {
				return $this->user !== null;
			}
		};

		$db = new class implements IDBConnection {
			public function getQueryBuilder(): mixed {
				return null;
			}
		};

		$mapper = new class($db, $roomsByPublicId) extends RoomMapper {
			/** @var array<Room> */
			public array $inserted = [];
			/** @var array<Room> */
			public array $deleted = [];

			/** @param array<string, Room> $rooms */
			public function __construct(IDBConnection $db, private array $rooms) {
				parent::__construct($db);
			}

			public function findAllByCreator(IUser $user): array {
				return array_values(array_filter(
					$this->rooms,
					static fn (Room $r): bool => $r->getCreatorId() === $user->getUID()
				));
			}

			public function findOneByPublicId(string $publicId): ?Room {
				return $this->rooms[$publicId] ?? null;
			}

			public function insert(Entity $entity): Entity {
				if ($entity instanceof Room) {
					$this->inserted[] = $entity;
				}
				return $entity;
			}

			public function delete(Entity $entity): Entity {
				if ($entity instanceof Room) {
					$this->deleted[] = $entity;
				}
				return $entity;
			}
		};

		$icfg = new class($configValues) implements IConfig {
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

		$controller = new RoomController(
			'jitsi',
			$request,
			$mapper,
			$userId,
			$session,
			new Config($icfg),
			new JwtTokenService()
		);

		return [$controller, $mapper];
	}

	private function makeUser(string $uid, string $displayName): IUser {
		return new class($uid, $displayName) implements IUser {
			public function __construct(private string $uid, private string $displayName) {
			}

			public function getUID(): string {
				return $this->uid;
			}

			public function getDisplayName(): string {
				return $this->displayName;
			}
		};
	}

	private function makeRoom(string $publicId, string $creatorId, string $name = 'Team Sync'): Room {
		$room = new Room();
		$room->setPublicId($publicId);
		$room->setCreatorId($creatorId);
		$room->setName($name);
		return $room;
	}

	public function testIndexReturnsEmptyWhenLoggedOutAndCreatorRoomsWhenLoggedIn(): void {
		$roomAlice = $this->makeRoom('p1', 'alice', 'Alice Room');
		$roomBob = $this->makeRoom('p2', 'bob', 'Bob Room');

		[$anon] = $this->makeController(null, null, ['p1' => $roomAlice, 'p2' => $roomBob]);
		self::assertSame([], $anon->index()->getData());

		[$alice] = $this->makeController('alice', $this->makeUser('alice', 'Alice'), ['p1' => $roomAlice, 'p2' => $roomBob]);
		self::assertSame([$roomAlice], $alice->index()->getData());
	}

	public function testCreateGeneratesUuidV4AndStoresCreator(): void {
		[$controller, $mapper] = $this->makeController('alice', $this->makeUser('alice', 'Alice'));

		$response = $controller->create('Architecture Review');
		$room = $response->getData();

		self::assertInstanceOf(Room::class, $room);
		self::assertSame('Architecture Review', $room->getName());
		self::assertSame('alice', $room->getCreatorId());
		self::assertMatchesRegularExpression(
			'/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
			$room->getPublicId()
		);
		self::assertCount(1, $mapper->inserted);
	}

	public function testDeleteEnforcesOwnershipAndNotFound(): void {
		$room = $this->makeRoom('pub-1', 'alice');

		[$missing] = $this->makeController('alice', $this->makeUser('alice', 'Alice'), []);
		self::assertSame(Http::STATUS_NOT_FOUND, $missing->delete('pub-1')->getStatus());

		[$attacker, $attackerMapper] = $this->makeController('bob', $this->makeUser('bob', 'Bob'), ['pub-1' => $room]);
		self::assertSame(Http::STATUS_FORBIDDEN, $attacker->delete('pub-1')->getStatus());
		self::assertCount(0, $attackerMapper->deleted);

		[$owner, $ownerMapper] = $this->makeController('alice', $this->makeUser('alice', 'Alice'), ['pub-1' => $room]);
		$ok = $owner->delete('pub-1');
		self::assertSame(Http::STATUS_OK, $ok->getStatus());
		self::assertCount(1, $ownerMapper->deleted);
	}

	public function testGetReturnsNotFoundOrRoom(): void {
		$room = $this->makeRoom('pub-1', 'alice');
		[$controller] = $this->makeController(null, null, ['pub-1' => $room]);

		self::assertSame(Http::STATUS_NOT_FOUND, $controller->get('missing')->getStatus());
		$found = $controller->get('pub-1');
		self::assertSame(Http::STATUS_OK, $found->getStatus());
		self::assertSame($room, $found->getData());
	}

	public function testTokenHandlesMissingRoomEmptySecretAndAuthenticatedDisplayName(): void {
		$room = $this->makeRoom('pub-1', 'alice');
		$secret = 'room-controller-test-secret-32-chars!';

		[$noSecret] = $this->makeController(null, null, ['pub-1' => $room], []);
		self::assertSame(Http::STATUS_NOT_FOUND, $noSecret->token('pub-1', 'Guest')->getStatus());

		[$missingRoom] = $this->makeController(null, null, [], [Config::KEY_JWT_SECRET => $secret]);
		self::assertSame(Http::STATUS_NOT_FOUND, $missingRoom->token('pub-1', 'Guest')->getStatus());

		[$authed] = $this->makeController(
			'alice',
			$this->makeUser('alice', 'Authenticated Alice'),
			['pub-1' => $room],
			[Config::KEY_JWT_SECRET => $secret, Config::KEY_JWT_APP_ID => 'nc-jitsi']
		);
		$resp = $authed->token('pub-1', 'Spoofed Guest');
		self::assertSame(Http::STATUS_OK, $resp->getStatus());

		$data = $resp->getData();
		$decoded = JWT::decode($data['token'], new Key($secret, 'HS256'));
		self::assertSame('Authenticated Alice', $decoded->context->user->name);
		self::assertSame('pub-1', $decoded->room);
	}
}
