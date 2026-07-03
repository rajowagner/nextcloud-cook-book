<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Controller;

use OCA\MdCookbook\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\ContentSecurityPolicy;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\Util;

class PageController extends Controller {
	public function __construct(IRequest $request) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): TemplateResponse {
		Util::addScript(Application::APP_ID, Application::APP_ID . '-main');
		Util::addStyle(Application::APP_ID, Application::APP_ID . '-main');
		Util::addStyle(Application::APP_ID, 'print');

		$response = new TemplateResponse(Application::APP_ID, 'main');

		// Allow recipe images (served same-origin) and inline blob previews.
		$csp = new ContentSecurityPolicy();
		$csp->addAllowedImageDomain("'self'");
		$response->setContentSecurityPolicy($csp);

		return $response;
	}
}
