<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Model;

/**
 * A link from one recipe to another. The target is referenced by its stable
 * uuid so the link survives folder renames; the label is a human-friendly
 * cached title and relation is a free-form kind (variant, side, source, ...).
 */
class RelatedLink implements \JsonSerializable {
	public function __construct(
		public string $uuid,
		public string $relation = 'related',
		public string $label = '',
	) {
	}

	public static function fromArray(array $data): self {
		return new self(
			(string)($data['uuid'] ?? ''),
			(string)($data['relation'] ?? 'related'),
			(string)($data['label'] ?? ''),
		);
	}

	public function jsonSerialize(): array {
		return [
			'uuid' => $this->uuid,
			'relation' => $this->relation,
			'label' => $this->label,
		];
	}

	public function toFrontmatter(): array {
		return [
			'uuid' => $this->uuid,
			'relation' => $this->relation,
			'label' => $this->label,
		];
	}
}
