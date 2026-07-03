<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Service;

use OCA\MdCookbook\Exception\InvalidRecipeException;

/** Validates uploaded recipe images and maps their MIME type to an extension. */
class ImageService {
	private const ALLOWED = [
		'image/jpeg' => 'jpg',
		'image/png' => 'png',
		'image/webp' => 'webp',
		'image/gif' => 'gif',
	];

	private const MAX_BYTES = 20 * 1024 * 1024; // 20 MB

	public function extensionForMime(string $mime): string {
		$mime = strtolower(trim($mime));
		if (!isset(self::ALLOWED[$mime])) {
			throw new InvalidRecipeException('Unsupported image type: ' . $mime);
		}
		return self::ALLOWED[$mime];
	}

	public function assertSize(int $bytes): void {
		if ($bytes <= 0) {
			throw new InvalidRecipeException('Empty image upload.');
		}
		if ($bytes > self::MAX_BYTES) {
			throw new InvalidRecipeException('Image is too large (max 20 MB).');
		}
	}
}
