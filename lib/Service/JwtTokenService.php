<?php

declare(strict_types=1);

namespace OCA\jitsi\Service;

use Firebase\JWT\JWT;
use OCA\jitsi\Config\Config;
use OCA\jitsi\Db\Room;

class JwtTokenService {
	public const TOKEN_TTL_SECONDS = 43200;

	public function createRoomToken(
		Room $room,
		?string $displayName,
		Config $config,
		?int $now = null
	): ?string {
		$secret = $config->jwtSecret();
		if ($secret === null || trim($secret) === '') {
			return null;
		}

		$issuedAt = $now ?? time();
		$payload = [
			'context' => [
				'user' => [
					'name' => $displayName ?? '',
				],
			],
			'aud' => $config->jwtAudience(),
			'iss' => $config->jwtIssuer(),
			'sub' => '*',
			'room' => $room->getPublicId(),
			'iat' => $issuedAt,
			'exp' => $issuedAt + self::TOKEN_TTL_SECONDS,
		];

		return JWT::encode($payload, $secret, 'HS256');
	}
}
