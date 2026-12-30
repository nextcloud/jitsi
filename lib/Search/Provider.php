<?php

declare(strict_types=1);

namespace OCA\jitsi\Search;

use OCA\jitsi\AppInfo\Application;
use OCA\jitsi\Db\Room;
use OCA\jitsi\Db\RoomMapper;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserSession;
use OCP\Search\IProvider;
use OCP\Search\ISearchQuery;
use OCP\Search\SearchResult;
use OCP\Search\SearchResultEntry;

use function array_map;
use function strpos;

class Provider implements IProvider {
	private IL10N $l;
	private IURLGenerator $urlGenerator;
	private IUserSession $userSession;
	private RoomMapper $roomMapper;

	public function __construct(
		IL10N $l,
		IURLGenerator $urlGenerator,
		IUserSession $userSession,
		RoomMapper $roomMapper
	) {
		$this->l = $l;
		$this->urlGenerator = $urlGenerator;
		$this->userSession = $userSession;
		$this->roomMapper = $roomMapper;
	}

	public function getId(): string {
		return Application::APP_ID;
	}

	public function getName(): string {
		return $this->l->t('conferences');
	}

	/**
	 * @param string $route
	 * @param array<mixed> $routeParameters
	 */
	public function getOrder(
		string $route,
		array $routeParameters
	): int {
		if (strpos($route, Application::APP_ID . '.') === 0) {
			// Active app, prefer my results
			return -1;
		}

		return 50;
	}

	public function search(IUser $user, ISearchQuery $query): SearchResult {
		$rooms = $this->retrieveRooms($query);
		$iconUrl = $this->urlGenerator->imagePath(Application::APP_ID, 'app.svg');
		$subline = $this->l->t('Conference room');

		$roomResults = array_map(
			function (Room $room) use ($iconUrl, $subline): SearchResultEntry {
				return new SearchResultEntry(
					$iconUrl,
					$room->getName(),
					$subline,
					$this->urlGenerator->linkToRoute(
						Application::APP_ID . '.page.room',
						[
							'publicId' => $room->getPublicId(),
							'roomName' => $room->getName(),
						]
					)
				);
			},
			$rooms
		);

		return SearchResult::complete(
			$this->getName(),
			$roomResults
		);
	}

	/**
	 * @param ISearchQuery $query
	 * @return array<Room>
	 */
	private function retrieveRooms(ISearchQuery $query): array {
		$user = $this->userSession->getUser();

		if ($user === null) {
			return [];
		}

		return $this->roomMapper->findAllByCreatorAndName($user, $query->getTerm());
	}
}
