<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Hosting;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Torr\Cli\Console\Style\TorrStyle;
use Torr\Hosting\Event\ValidateAppEvent;
use Torr\Storyblok\Hosting\ValidateStoryblokRoutingListener;

/**
 * @internal
 */
final class ValidateStoryblokRoutingListenerTest extends TestCase
{
	/**
	 */
	public function testValidWithBundleRouting () : void
	{
		$routes = new RouteCollection();
		$routes->add("storyblok.webhook", new Route("/webhook/{adapterKey}/{urlSecret}"));
		$routes->add("storyblok.asset-proxy", new Route("/asset/{spaceId}/{path}"));

		$event = $this->validate($routes);

		self::assertTrue($event->isValid());
	}

	/**
	 */
	public function testInvalidWithoutBundleRouting () : void
	{
		$routes = new RouteCollection();
		$routes->add("app.home", new Route("/"));

		$event = $this->validate($routes);

		self::assertFalse($event->isValid());
		self::assertSame("Storyblok Routing", $event->getFailedCheck());
	}

	/**
	 */
	public function testInvalidWithPartialBundleRouting () : void
	{
		$routes = new RouteCollection();
		$routes->add("storyblok.webhook", new Route("/webhook"));

		$event = $this->validate($routes);

		self::assertFalse($event->isValid());
	}

	/**
	 */
	private function validate (RouteCollection $routes) : ValidateAppEvent
	{
		$router = self::createStub(RouterInterface::class);
		$router
			->method("getRouteCollection")
			->willReturn($routes);

		$event = new ValidateAppEvent(new TorrStyle(new ArrayInput([]), new BufferedOutput()));
		(new ValidateStoryblokRoutingListener($router))->onValidateApp($event);

		return $event;
	}
}
