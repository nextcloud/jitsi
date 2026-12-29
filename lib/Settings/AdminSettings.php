<?php

declare(strict_types=1);

namespace OCA\jitsi\Settings;

use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

class AdminSettings implements ISettings {
	public function getForm(): TemplateResponse {
		return new TemplateResponse('jitsi', 'admin', []);
	}

	public function getSection(): string {
		return 'jitsi';
	}

	public function getPriority(): int {
		return 50;
	}
}
