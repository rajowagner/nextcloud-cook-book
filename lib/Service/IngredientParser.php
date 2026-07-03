<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Service;

use OCA\MdCookbook\Model\Ingredient;

/**
 * Best-effort parsing of a free-text ingredient line such as "200 g flour" or
 * "2 eggs" into a structured {@see Ingredient}. Used when the client sends a
 * plain string instead of an already-structured object.
 */
class IngredientParser {
	/** Units we recognise so that e.g. "200g flour" splits cleanly. */
	private const UNITS = [
		'g', 'kg', 'mg', 'ml', 'cl', 'dl', 'l',
		'tsp', 'tbsp', 'cup', 'cups', 'oz', 'lb', 'lbs',
		'pcs', 'pc', 'pinch', 'clove', 'cloves', 'slice', 'slices',
		'can', 'cans', 'pack', 'packs', 'bunch',
	];

	public function parse(string $line): Ingredient {
		$line = trim($line);
		if ($line === '') {
			return new Ingredient();
		}

		// Leading quantity: integer, decimal, simple fraction (1/2) or mixed (1 1/2).
		$pattern = '/^\s*(\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:[.,]\d+)?)\s*(.*)$/u';
		if (!preg_match($pattern, $line, $m)) {
			return new Ingredient(null, null, $line);
		}

		$qty = $this->parseQuantity($m[1]);
		$rest = trim($m[2]);

		// Optional unit immediately after the quantity.
		$unit = null;
		if ($rest !== '' && preg_match('/^(\S+)\s*(.*)$/u', $rest, $um)) {
			$candidate = rtrim(mb_strtolower($um[1]), '.');
			if (in_array($candidate, self::UNITS, true)) {
				$unit = $um[1];
				$rest = trim($um[2]);
			}
		}

		return new Ingredient($qty, $unit, $rest);
	}

	private function parseQuantity(string $raw): float {
		$raw = str_replace(',', '.', trim($raw));

		// Mixed number "1 1/2"
		if (preg_match('/^(\d+)\s+(\d+)\/(\d+)$/', $raw, $m)) {
			return (float)$m[1] + (float)$m[2] / (float)$m[3];
		}
		// Fraction "1/2"
		if (preg_match('#^(\d+)/(\d+)$#', $raw, $m)) {
			return (float)$m[1] / (float)$m[2];
		}
		return (float)$raw;
	}
}
