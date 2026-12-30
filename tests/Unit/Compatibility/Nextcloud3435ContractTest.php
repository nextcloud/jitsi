<?php

declare(strict_types=1);

namespace OCA\jitsi\Tests\Compatibility;

use OCA\jitsi\Controller\AssetsController;
use OCA\jitsi\Controller\PageController;
use OCA\jitsi\Controller\RoomController;
use OCA\jitsi\Controller\UserController;
use OCA\jitsi\Settings\AdminSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\TemplateResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

final class Nextcloud3435ContractTest extends TestCase {
	private static function rootDir(): string {
		return dirname(__DIR__, 3);
	}

	#[DataProvider('controllerAttributesProvider')]
	public function testControllerActionsDeclarePhp8HttpAttributes(
		string $className,
		string $methodName,
		array $expectedAttributes
	): void {
		$method = new ReflectionMethod($className, $methodName);
		$actual = array_map(
			static fn (\ReflectionAttribute $attr): string => $attr->getName(),
			$method->getAttributes()
		);

		foreach ($expectedAttributes as $attrClass) {
			self::assertContains($attrClass, $actual, "{$className}::{$methodName} missing {$attrClass}");
		}

		$doc = $method->getDocComment() ?: '';
		self::assertDoesNotMatchRegularExpression('/@(NoAdminRequired|NoCSRFRequired|PublicPage)\b/', $doc);
	}

	/**
	 * @return array<string, array{0: class-string, 1: string, 2: array<class-string>}>
	 */
	public static function controllerAttributesProvider(): array {
		return [
			'AssetsController::soundsTest' => [AssetsController::class, 'soundsTest', [NoAdminRequired::class, NoCSRFRequired::class, PublicPage::class]],
			'PageController::index' => [PageController::class, 'index', [NoAdminRequired::class, NoCSRFRequired::class]],
			'PageController::blank' => [PageController::class, 'blank', [NoAdminRequired::class, NoCSRFRequired::class, PublicPage::class]],
			'PageController::room' => [PageController::class, 'room', [NoAdminRequired::class, NoCSRFRequired::class, PublicPage::class]],
			'RoomController::index' => [RoomController::class, 'index', [NoAdminRequired::class]],
			'RoomController::create' => [RoomController::class, 'create', [NoAdminRequired::class]],
			'RoomController::delete' => [RoomController::class, 'delete', [NoAdminRequired::class]],
			'RoomController::get' => [RoomController::class, 'get', [NoAdminRequired::class, PublicPage::class]],
			'RoomController::token' => [RoomController::class, 'token', [NoAdminRequired::class, PublicPage::class]],
			'UserController::get' => [UserController::class, 'get', [NoAdminRequired::class, PublicPage::class]],
		];
	}

	public function testObsoleteBrowserCheckAndAbstractControllerAreRetired(): void {
		self::assertFileDoesNotExist(self::rootDir() . '/lib/Controller/AbstractController.php');
		self::assertFileDoesNotExist(self::rootDir() . '/templates/outdated_browser.php');

		self::assertSame(Controller::class, (new ReflectionClass(PageController::class))->getParentClass()->getName());
		self::assertSame(Controller::class, (new ReflectionClass(RoomController::class))->getParentClass()->getName());
	}

	public function testApplicationUsesPsr11ContainerGetInsteadOfQuery(): void {
		$src = file_get_contents(self::rootDir() . '/lib/AppInfo/Application.php');
		self::assertIsString($src);
		self::assertStringContainsString('->get(Config::class)', $src);
		self::assertStringNotContainsString('->query(', $src);
	}

	public function testAdminSettingsDeclaresStrictReturnTypes(): void {
		$ref = new ReflectionClass(AdminSettings::class);
		self::assertSame(TemplateResponse::class, (string) $ref->getMethod('getForm')->getReturnType());
		self::assertSame('string', (string) $ref->getMethod('getSection')->getReturnType());
		self::assertSame('int', (string) $ref->getMethod('getPriority')->getReturnType());
	}

	public function testMigrationDropsDirectDoctrineDbalImport(): void {
		$src = file_get_contents(self::rootDir() . '/lib/Migration/Version10000Date20201018172823.php');
		self::assertIsString($src);
		self::assertStringNotContainsString('Doctrine\\DBAL', $src);
	}

	public function testInfoXmlAndComposerJsonDeclareVersion0200AndNc33To35(): void {
		$xml = simplexml_load_file(self::rootDir() . '/appinfo/info.xml');
		self::assertNotFalse($xml);
		self::assertSame('jitsi', (string) $xml->id);
		self::assertSame('0.20.0', (string) $xml->version);
		self::assertSame('AGPL-3.0-or-later', (string) $xml->licence);
		self::assertSame('33', (string) $xml->dependencies->nextcloud['min-version']);
		self::assertSame('35', (string) $xml->dependencies->nextcloud['max-version']);
		self::assertSame('https://github.com/icefinger/jitsi', (string) $xml->website);
		self::assertSame('https://github.com/icefinger/jitsi/issues', (string) $xml->bugs);

		$authors = [];
		foreach ($xml->author as $author) {
			$authors[] = (string) $author;
		}
		self::assertContains('Michael Weimann', $authors);
		self::assertContains('Christophe Hugon, behalf of Lovelace', $authors);

		$composerRaw = file_get_contents(self::rootDir() . '/composer.json');
		self::assertIsString($composerRaw);
		$composer = json_decode($composerRaw, true, 512, JSON_THROW_ON_ERROR);
		self::assertArrayNotHasKey('cbschuld/browser.php', $composer['require']);
		self::assertArrayNotHasKey('adhocore/jwt', $composer['require']);
		self::assertArrayHasKey('firebase/php-jwt', $composer['require']);
	}
}
