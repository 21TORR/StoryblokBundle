<?php declare(strict_types=1);

namespace Torr\Storyblok\Hosting;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Routing\RouterInterface;
use Torr\Hosting\Event\ValidateAppEvent;

/**
 * Validates that the routing of this bundle is loaded in the app.
 *
 * @final
 */
readonly class ValidateStoryblokRoutingListener
{
	/**
	 * The routes defined in `config/routes.yaml` of this bundle
	 */
	private const array REQUIRED_ROUTES = [
		"storyblok.webhook",
		"storyblok.asset-proxy",
	];

	/**
	 *
	 */
	public function __construct (
		private RouterInterface $router,
	) {}

	/**
	 *
	 */
	#[AsEventListener]
	public function onValidateApp (ValidateAppEvent $event) : void
	{
		$io = $event->io;
		$io->section("Storyblok: checking routing");

		$routes = $this->router->getRouteCollection();
		$missing = [];

		foreach (self::REQUIRED_ROUTES as $routeName)
		{
			if (null === $routes->get($routeName))
			{
				$missing[] = $routeName;
			}
		}

		if ([] === $missing)
		{
			$io->writeln("<fg=green>All routes are loaded</>");

			return;
		}

		$io->writeln(\sprintf(
			"<fg=red>Missing routes:</> %s",
			implode(", ", $missing),
		));
		$io->writeln("Please import the routing of the bundle: <fg=yellow>@TorrStoryblokBundle/config/routes.yaml</>");

		$event->markAppAsInvalid("Storyblok Routing");
	}
}
