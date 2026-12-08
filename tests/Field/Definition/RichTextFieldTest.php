<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Field\Definition;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Torr\Storyblok\Context\ComponentContextTestHelperTrait;
use Tests\Torr\Storyblok\Fixtures\ComponentA;
use Torr\Storyblok\Component\Data\ComponentData;
use Torr\Storyblok\Component\Filter\ComponentFilter;
use Torr\Storyblok\Field\Definition\RichTextField;
use Torr\Storyblok\Field\RichText\RichTextStyling;
use Torr\Storyblok\Management\ManagementApiData;
use Torr\Storyblok\Manager\ComponentManager;
use Torr\Storyblok\Manager\Sync\Filter\ResolvableComponentFilter;

/**
 * @internal
 */
final class RichTextFieldTest extends TestCase
{
	use ComponentContextTestHelperTrait;

	private static function getApiData (RichTextField $field) : array
	{
		$apiData = new ManagementApiData();
		$field->registerManagementApiData("field", $apiData);

		return $apiData->getFullConfig()["field"];
	}

	public function testDefaults () : void
	{
		$actual = self::getApiData(new RichTextField("My Label"));

		self::assertSame("richtext", $actual["type"]);
		self::assertSame("My Label", $actual["display_name"]);
		self::assertNull($actual["default_value"]);
		self::assertNull($actual["description"]);
		self::assertFalse($actual["tooltip"]);
		self::assertFalse($actual["translatable"]);
		self::assertFalse($actual["required"]);
		self::assertNull($actual["regex"]);
		self::assertNull($actual["max_length"]);
		self::assertFalse($actual["customize_toolbar"]);
		self::assertSame([], $actual["toolbar"]);
		self::assertSame([], $actual["style_options"]);
		self::assertInstanceOf(ResolvableComponentFilter::class, $actual["component_whitelist"]);
	}

	public function testMaxLength () : void
	{
		$actual = self::getApiData(new RichTextField("label", maxLength: 1000));

		self::assertSame(1000, $actual["max_length"]);
	}

	public function testToolbarOptions () : void
	{
		$actual = self::getApiData(new RichTextField(
			"label",
			toolbarOptions: [RichTextStyling::Bold, RichTextStyling::Italic, RichTextStyling::Link],
		));

		self::assertTrue($actual["customize_toolbar"]);
		self::assertSame(["bold", "italic", "link"], $actual["toolbar"]);
	}

	public function testEmptyToolbarDisablesCustomization () : void
	{
		$actual = self::getApiData(new RichTextField("label", toolbarOptions: []));

		self::assertFalse($actual["customize_toolbar"]);
		self::assertSame([], $actual["toolbar"]);
	}

	public function testStyleOptions () : void
	{
		$actual = self::getApiData(new RichTextField(
			"label",
			styleOptions: [
				"Highlighted" => "text-highlight",
				"Muted" => "text-muted",
			],
		));

		self::assertSame(
			[
				["name" => "Highlighted", "value" => "text-highlight"],
				["name" => "Muted", "value" => "text-muted"],
			],
			$actual["style_options"],
		);
	}

	public static function provideAllowedComponentsProducesResolvableFilter () : iterable
	{
		yield "empty filter (unrestricted)" => [
			new ComponentFilter(),
		];

		yield "filtered by component keys" => [
			ComponentFilter::keys("teaser", "hero"),
		];

		yield "filtered by tags" => [
			ComponentFilter::tags("embeddable"),
		];
	}

	#[DataProvider("provideAllowedComponentsProducesResolvableFilter")]
	public function testAllowedComponentsProducesResolvableFilter (ComponentFilter $filter) : void
	{
		$actual = self::getApiData(new RichTextField("label", allowedComponents: $filter));

		self::assertInstanceOf(ResolvableComponentFilter::class, $actual["component_whitelist"]);
	}

	public function testTransformWithoutBloksOmitsBlokMap () : void
	{
		$field = new RichTextField("label");

		$actual = $field->transformData(
			[
				"type" => "doc",
				"content" => [
					[
						"type" => "paragraph",
						"content" => [
							["type" => "text", "text" => "Some text"],
						],
					],
				],
			],
			$this->createDummyContext(),
			[],
		);

		self::assertIsArray($actual);
		self::assertSame("doc", $actual["type"]);
		self::assertArrayNotHasKey("_bloks", $actual);
	}

	public function testTransformWithBloksAddsBlokMap () : void
	{
		$componentManager = self::createStub(ComponentManager::class);
		$componentManager
			->method("getComponent")
			->willReturn(new ComponentA());

		$field = new RichTextField("label");

		$actual = $field->transformData(
			[
				"type" => "doc",
				"content" => [
					[
						"type" => "paragraph",
						"content" => [
							["type" => "text", "text" => "Some text"],
						],
					],
					[
						"type" => "blok",
						"attrs" => [
							"id" => "blok-id",
							"body" => [
								["_uid" => "first", "component" => "a"],
								["_uid" => "second", "component" => "a"],
							],
						],
					],
				],
			],
			$this->createDummyContext($componentManager),
			[],
		);

		self::assertIsArray($actual);
		self::assertSame(["first", "second"], array_keys($actual["_bloks"]));
		self::assertInstanceOf(ComponentData::class, $actual["_bloks"]["first"]);
		self::assertSame("first", $actual["_bloks"]["first"]->uid);
		self::assertSame("a", $actual["_bloks"]["first"]->type);
	}
}
