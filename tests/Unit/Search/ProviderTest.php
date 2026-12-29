<?php

declare(strict_types=1);

namespace OCA\jitsi\Tests\Search;

use OCA\jitsi\Db\Room;
use OCA\jitsi\Db\RoomMapper;
use OCA\jitsi\Search\Provider;
use OCA\jitsi\Tests\TestConfig;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use OCP\Search\ISearchQuery;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class ProviderTest extends TestCase {
	public function testDoesNotDependOnPrivateThemingDefaults(): void {
		$ref = new ReflectionClass(Provider::class);
		$ctor = $ref->getConstructor();
		self::assertNotNull($ctor);

		foreach ($ctor->getParameters() as $param) {
			$type = $param->getType();
			$typeName = $type instanceof \ReflectionNamedType ? $type->getName() : '';
			self::assertStringNotContainsString('ThemingDefaults', $typeName);
		}
	}

	public function testSearchUsesPublicIconPathAndTranslatedSubline(): void {
		$user = new class implements IUser {
			public function getUID(): string {
				return 'alice';
			}

			public function getDisplayName(): string {
				return 'Alice';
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

		$room = new Room();
		$room->setName('Weekly Planning');
		$room->setPublicId('uuid-1234');
		$room->setCreatorId('alice');

		$mapper = new class($db, [$room]) extends RoomMapper {
			/** @param array<Room> $rooms */
			public function __construct(IDBConnection $db, private array $rooms) {
				parent::__construct($db);
			}

			public function findAllByCreatorAndName(IUser $user, string $name): array {
				return $this->rooms;
			}
		};

		$urlGen = new class implements IURLGenerator {
			public function linkToRoute(string $routeName, array $arguments = []): string {
				return '/apps/jitsi/rooms/' . ($arguments['publicId'] ?? '');
			}

			public function linkToRouteAbsolute(string $routeName, array $arguments = []): string {
				return TestConfig::nextcloudOrigin() . $this->linkToRoute($routeName, $arguments);
			}

			public function imagePath(string $appName, string $file): string {
				return "/apps/{$appName}/img/{$file}";
			}

			public function getAbsoluteURL(string $url): string {
				return TestConfig::nextcloudOrigin() . $url;
			}
		};

		$l10n = new class implements IL10N {
			public function t(string $text, $parameters = []): string {
				return $text;
			}
		};

		$query = new class implements ISearchQuery {
			public function getTerm(): string {
				return 'Weekly';
			}
		};

		$provider = new Provider($l10n, $urlGen, $session, $mapper);
		$result = $provider->search($user, $query);
		$entries = $result->getEntries();

		self::assertCount(1, $entries);
		self::assertSame('/apps/jitsi/img/app.svg', $entries[0]->thumbnailUrl);
		self::assertSame('Weekly Planning', $entries[0]->title);
		self::assertNotSame('asd', $entries[0]->subline);
		self::assertNotSame('', $entries[0]->subline);
		self::assertSame('/apps/jitsi/rooms/uuid-1234', $entries[0]->resourceUrl);
	}
}
