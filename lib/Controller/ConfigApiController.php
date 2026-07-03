<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Controller;

use OCA\MdCookbook\AppInfo\Application;
use OCA\MdCookbook\Service\ConfigService;
use OCA\MdCookbook\Service\RecipeService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;

class ConfigApiController extends Controller {
	public function __construct(
		IRequest $request,
		private ConfigService $config,
		private RecipeService $service,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	public function get(): DataResponse {
		return new DataResponse([
			'recipeFolder' => $this->config->getRecipeFolder($this->uid()),
		]);
	}

	#[NoAdminRequired]
	public function set(string $recipeFolder): DataResponse {
		$path = $this->config->setRecipeFolder($this->uid(), $recipeFolder);
		// Folder changed: the index now points at the old location, so rebuild.
		$count = $this->service->reindex($this->uid());
		return new DataResponse(['recipeFolder' => $path, 'indexed' => $count]);
	}

	#[NoAdminRequired]
	public function reindex(): DataResponse {
		$count = $this->service->reindex($this->uid());
		return new DataResponse(['indexed' => $count]);
	}

	private function uid(): string {
		return $this->userSession->getUser()->getUID();
	}
}
