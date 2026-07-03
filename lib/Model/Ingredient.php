<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Model;

/**
 * A single ingredient line: an optional numeric quantity, an optional unit and
 * the item text. Keeping the quantity numeric is what allows reliable serving
 * scaling on the client.
 */
class Ingredient implements \JsonSerializable {
	public function __construct(
		public ?float $qty = null,
		public ?string $unit = null,
		public string $item = '',
	) {
	}

	public static function fromArray(array $data): self {
		$qty = $data['qty'] ?? null;
		return new self(
			$qty === null || $qty === '' ? null : (float)$qty,
			isset($data['unit']) && $data['unit'] !== '' ? (string)$data['unit'] : null,
			(string)($data['item'] ?? ''),
		);
	}

	public function jsonSerialize(): array {
		return [
			'qty' => $this->qty,
			'unit' => $this->unit,
			'item' => $this->item,
		];
	}

	/** Frontmatter representation (drops null keys for clean YAML). */
	public function toFrontmatter(): array {
		$out = [];
		if ($this->qty !== null) {
			// Emit ints without a trailing ".0" for readability.
			$out['qty'] = $this->qty == (int)$this->qty ? (int)$this->qty : $this->qty;
		}
		if ($this->unit !== null) {
			$out['unit'] = $this->unit;
		}
		$out['item'] = $this->item;
		return $out;
	}
}
