<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Controller;

use OCA\MdCookbook\AppInfo\Application;
use OCA\MdCookbook\Exception\InvalidRecipeException;
use OCA\MdCookbook\Exception\RecipeNotFoundException;
use OCA\MdCookbook\Service\RecipeService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Controller;
use OCP\IRequest;
use OCP\IUserSession;

class RecipeApiController extends Controller {
	public function __construct(
		IRequest $request,
		private RecipeService $service,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	public function index(?string $search = null, ?string $category = null, ?string $tag = null): DataResponse {
		return new DataResponse($this->service->list($this->uid(), $search, $category, $tag));
	}

	#[NoAdminRequired]
	public function show(string $uuid): DataResponse {
		return $this->guard(fn () => new DataResponse($this->service->get($this->uid(), $uuid)));
	}

	#[NoAdminRequired]
	public function create(
		string $title = '',
		string $description = '',
		?int $servings = null,
		?int $prepTime = null,
		?int $cookTime = null,
		string $instructions = '',
		array $categories = [],
		array $tags = [],
		array $ingredients = [],
		array $related = [],
	): DataResponse {
		return $this->guard(function () use ($title, $description, $servings, $prepTime, $cookTime, $instructions, $categories, $tags, $ingredients, $related) {
			$recipe = $this->service->create($this->uid(), compact(
				'title', 'description', 'servings', 'prepTime', 'cookTime',
				'instructions', 'categories', 'tags', 'ingredients', 'related',
			));
			return new DataResponse($recipe, Http::STATUS_CREATED);
		});
	}

	#[NoAdminRequired]
	public function update(
		string $uuid,
		string $title = '',
		string $description = '',
		?int $servings = null,
		?int $prepTime = null,
		?int $cookTime = null,
		string $instructions = '',
		array $categories = [],
		array $tags = [],
		array $ingredients = [],
		array $related = [],
	): DataResponse {
		return $this->guard(function () use ($uuid, $title, $description, $servings, $prepTime, $cookTime, $instructions, $categories, $tags, $ingredients, $related) {
			$recipe = $this->service->update($this->uid(), $uuid, compact(
				'title', 'description', 'servings', 'prepTime', 'cookTime',
				'instructions', 'categories', 'tags', 'ingredients', 'related',
			));
			return new DataResponse($recipe);
		});
	}

	#[NoAdminRequired]
	public function destroy(string $uuid): DataResponse {
		return $this->guard(function () use ($uuid) {
			$this->service->delete($this->uid(), $uuid);
			return new DataResponse(null, Http::STATUS_NO_CONTENT);
		});
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function image(string $uuid): DataDownloadResponse|DataResponse {
		try {
			$image = $this->service->getImage($this->uid(), $uuid);
		} catch (RecipeNotFoundException) {
			return new DataResponse(['message' => 'Recipe not found'], Http::STATUS_NOT_FOUND);
		}
		if ($image === null) {
			return new DataResponse(['message' => 'No image'], Http::STATUS_NOT_FOUND);
		}
		$response = new DataDownloadResponse($image['content'], 'image', $image['mime']);
		$response->cacheFor(3600);
		return $response;
	}

	#[NoAdminRequired]
	public function uploadImage(string $uuid): DataResponse {
		$file = $this->request->getUploadedFile('image');
		if ($file === null || !isset($file['tmp_name'])) {
			return new DataResponse(['message' => 'No image uploaded'], Http::STATUS_BAD_REQUEST);
		}
		return $this->guard(function () use ($uuid, $file) {
			$content = file_get_contents($file['tmp_name']);
			$mime = (string)($file['type'] ?? 'application/octet-stream');
			$recipe = $this->service->setImage($this->uid(), $uuid, $content, $mime);
			return new DataResponse($recipe);
		});
	}

	#[NoAdminRequired]
	public function related(string $uuid): DataResponse {
		return $this->guard(fn () => new DataResponse($this->service->getRelated($this->uid(), $uuid)));
	}

	#[NoAdminRequired]
	public function categories(): DataResponse {
		return new DataResponse($this->service->categories($this->uid()));
	}

	#[NoAdminRequired]
	public function tags(): DataResponse {
		return new DataResponse($this->service->tags($this->uid()));
	}

	private function uid(): string {
		return $this->userSession->getUser()->getUID();
	}

	/** Translate domain exceptions into HTTP responses. */
	private function guard(callable $fn): DataResponse {
		try {
			return $fn();
		} catch (RecipeNotFoundException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_NOT_FOUND);
		} catch (InvalidRecipeException $e) {
			return new DataResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}
}
