<?php

declare(strict_types=1);

namespace OCP;

interface IConfig {
	/**
	 * @param string $appName
	 * @param string $key
	 * @param mixed $default
	 * @return mixed
	 */
	public function getAppValue($appName, $key, $default = '');

	/**
	 * @param string $appName
	 * @param string $key
	 * @param mixed $value
	 * @return void
	 */
	public function setAppValue($appName, $key, $value);

	/**
	 * @param string $userId
	 * @param string $appName
	 * @param string $key
	 * @param mixed $default
	 * @return mixed
	 */
	public function getUserValue($userId, $appName, $key, $default = '');
}
