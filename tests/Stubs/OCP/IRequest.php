<?php

declare(strict_types=1);

namespace OCP;

interface IRequest {
	public function getServerProtocol(): string;

	public function getServerHost(): string;
}
