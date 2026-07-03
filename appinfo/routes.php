<?php

declare(strict_types=1);

return [
	'routes' => [
		// SPA shell
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],

		// Recipes
		['name' => 'recipeApi#index', 'url' => '/api/recipes', 'verb' => 'GET'],
		['name' => 'recipeApi#show', 'url' => '/api/recipes/{uuid}', 'verb' => 'GET'],
		['name' => 'recipeApi#create', 'url' => '/api/recipes', 'verb' => 'POST'],
		['name' => 'recipeApi#update', 'url' => '/api/recipes/{uuid}', 'verb' => 'PUT'],
		['name' => 'recipeApi#destroy', 'url' => '/api/recipes/{uuid}', 'verb' => 'DELETE'],

		// Images
		['name' => 'recipeApi#image', 'url' => '/api/recipes/{uuid}/image', 'verb' => 'GET'],
		['name' => 'recipeApi#uploadImage', 'url' => '/api/recipes/{uuid}/image', 'verb' => 'POST'],

		// Related recipes (resolved links + backlinks)
		['name' => 'recipeApi#related', 'url' => '/api/recipes/{uuid}/related', 'verb' => 'GET'],

		// Taxonomy
		['name' => 'recipeApi#categories', 'url' => '/api/categories', 'verb' => 'GET'],
		['name' => 'recipeApi#tags', 'url' => '/api/tags', 'verb' => 'GET'],

		// Config + maintenance
		['name' => 'configApi#get', 'url' => '/api/config', 'verb' => 'GET'],
		['name' => 'configApi#set', 'url' => '/api/config', 'verb' => 'PUT'],
		['name' => 'configApi#reindex', 'url' => '/api/reindex', 'verb' => 'POST'],
	],
];
