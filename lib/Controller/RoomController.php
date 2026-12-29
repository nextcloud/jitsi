<?php

declare(strict_types=1);

namespace OCA\jitsi\Controller;

use OCA\jitsi\Config\Config;
use OCA\jitsi\Db\Room;
use OCA\jitsi\Db\RoomMapper;
use OCA\jitsi\Service\JwtTokenService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;
use Ramsey\Uuid\Uuid;

class RoomController extends Controller {
	private RoomMapper $roomMapper;
	private ?string $userId;
	private IUserSession $userSession;
	private Config $appConfig;
	private JwtTokenService $jwtTokenService;

	public function __construct(
		string $AppName,
		IRequest $request,
		RoomMapper $roomMapper,
		?string $UserId,
		IUserSession $userSession,
		Config $appConfig,
		JwtTokenService $jwtTokenService
	) {
		parent::__construct($AppName, $request);
		$this->roomMapper = $roomMapper;
		$this->userId = $UserId;
		$this->userSession = $userSession;
		$this->appConfig = $appConfig;
		$this->jwtTokenService = $jwtTokenService;
	}

	#[NoAdminRequired]
	public function index(): DataResponse {
		if ($this->userSession->isLoggedIn() === false) {
			return new DataResponse([]);
		}

		$user = $this->userSession->getUser();

		if ($user === null) {
			$rooms = [];
		} else {
			$rooms = $this->roomMapper->findAllByCreator($user);
		}

		return new DataResponse($rooms);
	}

	#[NoAdminRequired]
	public function create(string $name): DataResponse {
		if ($this->userId === null) {
			return new DataResponse([]);
		}

		$room = new Room();
		$room->setName($name);
		$room->setCreatorId($this->userId);

		$uuid = Uuid::uuid4();
		$room->setPublicId($uuid->toString());

		return new DataResponse($this->roomMapper->insert($room));
	}

	#[NoAdminRequired]
	public function delete(string $id): DataResponse {
		$room = $this->roomMapper->findOneByPublicId($id);

		if ($room === null) {
			return new DataResponse([], Http::STATUS_NOT_FOUND);
		}

		if ($room->getCreatorId() !== $this->userId) {
			return new DataResponse(null, Http::STATUS_FORBIDDEN);
		}

		$this->roomMapper->delete($room);
		return new DataResponse($room);
	}

	#[NoAdminRequired]
	#[PublicPage]
	public function get(string $publicId): DataResponse {
		$room = $this->roomMapper->findOneByPublicId($publicId);

		if ($room === null) {
			return new DataResponse([], Http::STATUS_NOT_FOUND);
		}

		return new DataResponse($room);
	}

	#[NoAdminRequired]
	#[PublicPage]
	public function token(string $publicId, ?string $displayName): DataResponse {
		$user = $this->userSession->getUser();

		if ($user !== null) {
			$displayName = $user->getDisplayName();
		}

		$room = $this->roomMapper->findOneByPublicId($publicId);

		if ($room === null) {
			return new DataResponse([], Http::STATUS_NOT_FOUND);
		}

		$token = $this->jwtTokenService->createRoomToken($room, $displayName, $this->appConfig);

		if ($token === null) {
			return new DataResponse([], Http::STATUS_NOT_FOUND);
		}

		return new DataResponse(
			[
				'token' => $token,
			]
		);
	}
}
