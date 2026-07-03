<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Tests\Unit;

use OCA\MdCookbook\Exception\InvalidRecipeException;
use OCA\MdCookbook\Model\Ingredient;
use OCA\MdCookbook\Model\Recipe;
use OCA\MdCookbook\Model\RelatedLink;
use OCA\MdCookbook\Service\RecipeParser;
use PHPUnit\Framework\TestCase;

class RecipeParserTest extends TestCase {
	private RecipeParser $parser;

	protected function setUp(): void {
		$this->parser = new RecipeParser();
	}

	public function testParseFullRecipe(): void {
		$content = <<<MD
		---
		uuid: abc-123
		title: Spaghetti Carbonara
		description: Classic Roman pasta.
		servings: 4
		prepTime: 15
		cookTime: 20
		categories: [Pasta]
		tags: [italian, quick]
		ingredients:
		  - { qty: 200, unit: g, item: spaghetti }
		  - { qty: 2, item: egg yolk }
		related:
		  - { uuid: def-456, relation: side, label: Garlic Bread }
		image: full.jpg
		---

		1. Boil the pasta.
		2. Mix eggs and cheese.
		MD;

		$recipe = $this->parser->parse($content);

		$this->assertSame('abc-123', $recipe->uuid);
		$this->assertSame('Spaghetti Carbonara', $recipe->title);
		$this->assertSame(4, $recipe->servings);
		$this->assertSame(15, $recipe->prepTime);
		$this->assertSame(20, $recipe->cookTime);
		$this->assertSame(['Pasta'], $recipe->categories);
		$this->assertSame(['italian', 'quick'], $recipe->tags);
		$this->assertSame('full.jpg', $recipe->image);

		$this->assertCount(2, $recipe->ingredients);
		$this->assertSame(200.0, $recipe->ingredients[0]->qty);
		$this->assertSame('g', $recipe->ingredients[0]->unit);
		$this->assertSame('spaghetti', $recipe->ingredients[0]->item);
		$this->assertNull($recipe->ingredients[1]->unit);

		$this->assertCount(1, $recipe->related);
		$this->assertSame('def-456', $recipe->related[0]->uuid);
		$this->assertSame('side', $recipe->related[0]->relation);

		$this->assertStringContainsString('Boil the pasta', $recipe->instructions);
		$this->assertCount(2, $recipe->getSteps());
	}

	public function testRoundTripIsLossless(): void {
		$recipe = new Recipe(
			uuid: 'r-1',
			title: 'Pancakes',
			description: 'Fluffy.',
			servings: 2,
			prepTime: 10,
			cookTime: 15,
			image: 'full.jpg',
			instructions: "1. Mix.\n2. Fry.",
		);
		$recipe->categories = ['Breakfast'];
		$recipe->tags = ['sweet', 'quick'];
		$recipe->ingredients = [
			new Ingredient(200.0, 'g', 'flour'),
			new Ingredient(2.0, null, 'eggs'),
			new Ingredient(null, null, 'a pinch of salt'),
		];
		$recipe->related = [new RelatedLink('r-2', 'variant', 'Vegan Pancakes')];

		$serialized = $this->parser->serialize($recipe);
		$reparsed = $this->parser->parse($serialized);

		$this->assertEquals($recipe->jsonSerialize(), $reparsed->jsonSerialize());
	}

	public function testParseBodyWithoutFrontmatter(): void {
		$recipe = $this->parser->parse("Just some notes\n\nwith two paragraphs.");
		$this->assertSame('', $recipe->uuid);
		$this->assertSame('', $recipe->title);
		$this->assertCount(2, $recipe->getSteps());
	}

	public function testCrlfAndBomAreTolerated(): void {
		$content = "\xEF\xBB\xBF---\r\ntitle: Test\r\nservings: 3\r\n---\r\n\r\nStep one.";
		$recipe = $this->parser->parse($content);
		$this->assertSame('Test', $recipe->title);
		$this->assertSame(3, $recipe->servings);
		$this->assertSame('Step one.', $recipe->instructions);
	}

	public function testInvalidYamlThrows(): void {
		$this->expectException(InvalidRecipeException::class);
		$this->parser->parse("---\ntitle: [unclosed\n---\n\nbody");
	}
}
