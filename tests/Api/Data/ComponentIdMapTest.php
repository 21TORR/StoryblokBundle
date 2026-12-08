<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Api\Data;

use PHPUnit\Framework\TestCase;
use Torr\Storyblok\Api\Data\ComponentIdMap;

/**
 * @internal
 */
final class ComponentIdMapTest extends TestCase
{
	public function testEmptyResponse () : void
	{
		$map = new ComponentIdMap([]);

		self::assertSame([], $map->getAllComponentKeys());
		self::assertNull($map->getComponentId("a"));
		self::assertNull($map->getGroupUuid("Blocks"));
	}

	public function testMapsComponentsAndGroups () : void
	{
		$map = new ComponentIdMap([
			"component_groups" => [
				["name" => "Blocks", "uuid" => "group-uuid"],
			],
			"components" => [
				["name" => "a", "id" => 1],
				["name" => "b", "id" => 2],
			],
		]);

		self::assertSame(["a", "b"], $map->getAllComponentKeys());
		self::assertSame(2, $map->getComponentId("b"));
		self::assertSame("group-uuid", $map->getGroupUuid("Blocks"));
	}
}
