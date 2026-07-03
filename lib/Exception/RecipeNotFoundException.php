<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Exception;

/** Thrown when a recipe with the requested uuid does not exist. */
class RecipeNotFoundException extends \RuntimeException {
}
