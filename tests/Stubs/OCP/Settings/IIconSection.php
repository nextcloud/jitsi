<?php

declare(strict_types=1);

namespace OCP\Settings;

interface IIconSection {
	public function getIcon(): string;

	public function getID(): string;

	public function getName(): string;

	public function getPriority(): int;
}
