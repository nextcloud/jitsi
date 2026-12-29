<?php

declare(strict_types=1);

namespace OCP;

interface IUser {
	/**
	 * @return string
	 */
	public function getUID();

	/**
	 * @return string
	 */
	public function getDisplayName();
}
