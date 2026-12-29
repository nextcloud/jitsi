<?php

declare(strict_types=1);

namespace OCA\jitsi\Controller;

use OCA\jitsi\Config\Config;
use OCA\jitsi\Service\PolicyBuilder;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IUserSession;

class PageController extends Controller {
	private IUserSession $userSession;
	private Config $appConfig;
	private PolicyBuilder $policyBuilder;

	public function __construct(
		string $AppName,
		IRequest $request,
		IUserSession $userSession,
		Config $appConfig,
		PolicyBuilder $policyBuilder
	) {
		parent::__construct($AppName, $request);
		$this->userSession = $userSession;
		$this->appConfig = $appConfig;
		$this->policyBuilder = $policyBuilder;
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): TemplateResponse {
		return new TemplateResponse('jitsi', 'index');
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function blank(): TemplateResponse {
		return new TemplateResponse('jitsi', 'blank');
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[PublicPage]
	public function room(string $publicId): TemplateResponse {
		$loggedIn = (bool) $this->userSession->isLoggedIn();
		$renderAs = $loggedIn ? 'user' : 'public';

		$response = new TemplateResponse(
			'jitsi',
			'room',
			[
				'loggedIn' => $loggedIn,
				'serverUrl' => $this->appConfig->jitsiServerUrl(),
				'helpLink' => $this->appConfig->helpLink(),
				'display_join_using_the_jitsi_app' => $this->appConfig->displayJoinUsingTheJitsiApp(),
			],
			$renderAs
		);

		$this->policyBuilder->applyRoomPolicies(
			$response,
			$this->appConfig->jitsiServerUrl(),
			$this->request->getServerProtocol(),
			$this->request->getServerHost()
		);

		return $response;
	}
}
