<?php

declare(strict_types=1);

namespace OCA\MdCookbook\AppInfo;

use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
	public const APP_ID = 'mdcookbook';

	/** Default folder (relative to the user's root) where recipes are stored. */
	public const DEFAULT_RECIPE_FOLDER = '/Recipes';

	/** File name used for each recipe's Markdown document. */
	public const RECIPE_FILE = 'recipe.md';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);

		// Load the bundled Composer dependencies (symfony/yaml). Nextcloud only
		// auto-registers an app's Composer autoloader when it lives in the app's
		// `composer/` directory; ours is in `vendor/`, so we include it ourselves.
		$autoload = __DIR__ . '/../../vendor/autoload.php';
		if (file_exists($autoload)) {
			require_once $autoload;
		}
	}

	public function register(IRegistrationContext $context): void {
		// Services are autowired via the App Framework container; nothing to
		// register explicitly yet.
	}

	public function boot(IBootContext $context): void {
	}
}
