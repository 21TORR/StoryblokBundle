<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Component;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Tests\Torr\Storyblok\Fixtures\ComponentA;
use Tests\Torr\Storyblok\Fixtures\ComponentB;
use Tests\Torr\Storyblok\Fixtures\ComponentC;
use Tests\Torr\Storyblok\Fixtures\Discovery\NestingComponent;
use Torr\Storyblok\Component\ComponentDiscoverer;
use Torr\Storyblok\Manager\ComponentManager;

/**
 * @internal
 */
final class ComponentDiscovererTest extends TestCase
{
	/**
	 *
	 */
	public function testDiscoversComponentsInBloksAndRichTextFields () : void
	{
		$discoverer = new ComponentDiscoverer(new ComponentManager(new ServiceLocator([
			"a" => static fn () => new ComponentA(),
			"b" => static fn () => new ComponentB(),
			"c" => static fn () => new ComponentC(),
			"nesting" => static fn () => new NestingComponent(),
		])));

		$discovered = $discoverer->discoverReachableComponents(["nesting"]);
		sort($discovered);

		self::assertSame(["a", "b", "nesting"], $discovered);
	}
}
