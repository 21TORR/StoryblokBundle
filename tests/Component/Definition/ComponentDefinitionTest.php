<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Component\Definition;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Torr\Storyblok\Component\Definition\ComponentDefinition;
use Torr\Storyblok\Exception\InvalidComponentConfigurationException;

/**
 * @internal
 */
final class ComponentDefinitionTest extends TestCase
{
	/**
	 *
	 */
	public static function provideValidIconBackgroundColor () : iterable
	{
		yield "no color" => [null];
		yield "short, only digits" => ["#123"];
		yield "short, only letters" => ["#abc"];
		yield "long, only digits" => ["#123456"];
		yield "long, only letters" => ["#abcdef"];
		yield "long, mixed" => ["#00b3af"];
		yield "uppercase" => ["#00B3AF"];
	}

	/**
	 *
	 */
	#[DataProvider("provideValidIconBackgroundColor")]
	public function testValidIconBackgroundColor (?string $color) : void
	{
		$definition = new ComponentDefinition(iconBackgroundColor: $color);

		self::assertSame($color, $definition->iconBackgroundColor);
	}

	/**
	 *
	 */
	public static function provideInvalidIconBackgroundColor () : iterable
	{
		yield "empty" => [""];
		yield "missing #" => ["00b3af"];
		yield "only #" => ["#"];
		yield "too short" => ["#ab"];
		yield "between short and long" => ["#abcd"];
		yield "too long" => ["#00b3af0"];
		yield "non-hex letter" => ["#00b3ag"];
		yield "color name" => ["red"];
		yield "trailing newline" => ["#00b3af\n"];
	}

	/**
	 *
	 */
	#[DataProvider("provideInvalidIconBackgroundColor")]
	public function testInvalidIconBackgroundColor (string $color) : void
	{
		$this->expectException(InvalidComponentConfigurationException::class);
		$this->expectExceptionMessage("icon background color must be hex with #");

		new ComponentDefinition(iconBackgroundColor: $color);
	}
}
