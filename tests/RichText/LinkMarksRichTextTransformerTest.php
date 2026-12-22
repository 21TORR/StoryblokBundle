<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\RichText;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Torr\Storyblok\Field\Data\RichTextStoryLinkData;
use Torr\Storyblok\RichText\LinkMarksRichTextTransformer;

/**
 * @internal
 */
final class LinkMarksRichTextTransformerTest extends TestCase
{
	private const string STORY_UUID = "d334307e-cb01-4a1a-bf16-acfd3e41e13b";

	/**
	 */
	public static function provideTableCellTypes () : iterable
	{
		yield "cell" => ["tableCell"];
		yield "header" => ["tableHeader"];
	}

	/**
	 */
	#[DataProvider("provideTableCellTypes")]
	public function testLinksInTablesAreTransformed (string $cellType) : void
	{
		$cellAttributes = ["colspan" => 1, "rowspan" => 1, "colwidth" => null, "backgroundColor" => "#ff0000"];

		$result = $this->transformTableRow([
			[
				"type" => $cellType,
				"attrs" => $cellAttributes,
				"content" => [self::createParagraphWithLink()],
			],
		]);

		self::assertCount(1, $result);
		self::assertSame($cellType, $result[0]["type"]);
		self::assertSame($cellAttributes, $result[0]["attrs"]);

		$link = $result[0]["content"][0]["content"][0]["marks"][0]["attrs"];
		self::assertInstanceOf(RichTextStoryLinkData::class, $link);
		self::assertSame(self::STORY_UUID, $link->uuid);
	}

	/**
	 */
	#[DataProvider("provideTableCellTypes")]
	public function testEmptyTableCellsAreKept (string $cellType) : void
	{
		$result = $this->transformTableRow([
			["type" => $cellType, "content" => []],
			["type" => $cellType, "content" => [["type" => "paragraph", "content" => []]]],
			["type" => $cellType, "content" => [["type" => "paragraph"]]],
		]);

		self::assertSame([
			["type" => $cellType, "content" => []],
			["type" => $cellType, "content" => []],
			["type" => $cellType, "content" => [["type" => "paragraph"]]],
		], $result);
	}

	/**
	 * Transforms a table with a single row and returns the transformed cells
	 */
	private function transformTableRow (array $cells) : array
	{
		$result = (new LinkMarksRichTextTransformer())->transform([
			"type" => "doc",
			"content" => [
				[
					"type" => "table",
					"content" => [
						["type" => "tableRow", "content" => $cells],
					],
				],
			],
		]);

		self::assertNotNull($result);

		return $result["content"][0]["content"][0]["content"];
	}

	/**
	 */
	private static function createParagraphWithLink () : array
	{
		return [
			"type" => "paragraph",
			"content" => [
				[
					"type" => "text",
					"text" => "Link",
					"marks" => [
						[
							"type" => "link",
							"attrs" => [
								"href" => "/landing",
								"uuid" => self::STORY_UUID,
								"anchor" => null,
								"target" => "_self",
								"linktype" => "story",
							],
						],
					],
				],
			],
		];
	}
}
