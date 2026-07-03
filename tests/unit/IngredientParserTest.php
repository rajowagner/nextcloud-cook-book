<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Tests\Unit;

use OCA\MdCookbook\Service\IngredientParser;
use PHPUnit\Framework\TestCase;

class IngredientParserTest extends TestCase {
	private IngredientParser $parser;

	protected function setUp(): void {
		$this->parser = new IngredientParser();
	}

	public function testQuantityUnitItem(): void {
		$ing = $this->parser->parse('200 g flour');
		$this->assertSame(200.0, $ing->qty);
		$this->assertSame('g', $ing->unit);
		$this->assertSame('flour', $ing->item);
	}

	public function testNoSpaceBetweenQtyAndUnit(): void {
		$ing = $this->parser->parse('200g flour');
		$this->assertSame(200.0, $ing->qty);
		$this->assertSame('g', $ing->unit);
		$this->assertSame('flour', $ing->item);
	}

	public function testQuantityWithoutUnit(): void {
		$ing = $this->parser->parse('2 eggs');
		$this->assertSame(2.0, $ing->qty);
		$this->assertNull($ing->unit);
		$this->assertSame('eggs', $ing->item);
	}

	public function testFraction(): void {
		$ing = $this->parser->parse('1/2 cup sugar');
		$this->assertSame(0.5, $ing->qty);
		$this->assertSame('cup', $ing->unit);
		$this->assertSame('sugar', $ing->item);
	}

	public function testMixedNumber(): void {
		$ing = $this->parser->parse('1 1/2 tsp salt');
		$this->assertSame(1.5, $ing->qty);
		$this->assertSame('tsp', $ing->unit);
		$this->assertSame('salt', $ing->item);
	}

	public function testDecimalWithComma(): void {
		$ing = $this->parser->parse('1,5 l water');
		$this->assertSame(1.5, $ing->qty);
		$this->assertSame('l', $ing->unit);
		$this->assertSame('water', $ing->item);
	}

	public function testPlainText(): void {
		$ing = $this->parser->parse('salt to taste');
		$this->assertNull($ing->qty);
		$this->assertNull($ing->unit);
		$this->assertSame('salt to taste', $ing->item);
	}
}
