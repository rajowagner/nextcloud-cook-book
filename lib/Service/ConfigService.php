<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Service;

use OCA\MdCookbook\AppInfo\Application;
use OCP\IConfig;

/** Per-user app configuration (currently just the recipe storage folder). */
class ConfigService {
	private const KEY_FOLDER = 'recipe_folder';

	public function __construct(
		private IConfig $config,
	) {
	}

	public function getRecipeFolder(string $userId): string {
		$path = $this->config->getUserValue(
			$userId,
			Application::APP_ID,
			self::KEY_FOLDER,
			Application::DEFAULT_RECIPE_FOLDER,
		);
		return '/' . trim($path, '/');
	}

	public function setRecipeFolder(string $userId, string $path): string {
		$normalized = '/' . trim($path, '/');
		$this->config->setUserValue($userId, Application::APP_ID, self::KEY_FOLDER, $normalized);
		return $normalized;
	}
}
