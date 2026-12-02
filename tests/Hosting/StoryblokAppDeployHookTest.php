<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Hosting;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Tests\Torr\Storyblok\Fixtures\Sync\ComponentSyncTestTrait;
use Tests\Torr\Storyblok\Fixtures\Sync\InvalidSyncComponent;
use Tests\Torr\Storyblok\Webhook\Fixtures\TestWebhookAdapter;
use Torr\Hosting\Deployment\Exception\HookFailedException;
use Torr\Hosting\Deployment\TaskCli;
use Torr\Hosting\Hosting\HostingEnvironment;
use Torr\Hosting\Tier\HostingTier;
use Torr\Storyblok\Adapter\StoryblokAdapterRegistry;
use Torr\Storyblok\Command\SyncDefinitionsCommand;
use Torr\Storyblok\Component\AbstractComponent;
use Torr\Storyblok\Config\StoryblokBundleSettings;
use Torr\Storyblok\Hosting\StoryblokAppDeployHook;

/**
 * @internal
 */
final class StoryblokAppDeployHookTest extends TestCase
{
	use ComponentSyncTestTrait;

	/**
	 */
	public function testSkipsSyncWhenDisabled () : void
	{
		$output = new BufferedOutput();

		$this->createHook([new InvalidSyncComponent()], syncInProduction: false)
			->runDeployApp(new TaskCli(new ArrayInput([]), $output));

		self::assertStringContainsString("Sync disabled for environment 'production'", $output->fetch());
	}

	/**
	 */
	public function testSucceedsWhenSyncSucceeds () : void
	{
		$output = new BufferedOutput();

		$this->createHook([])
			->runDeployApp(new TaskCli(new ArrayInput([]), $output));

		self::assertStringContainsString("All adapters synced", $output->fetch());
	}

	/**
	 */
	public function testFailsWhenSyncFails () : void
	{
		$this->expectException(HookFailedException::class);
		$this->expectExceptionMessage("Failed to sync definitions for adapter(s): Test Webhook Adapter");

		$this->createHook([new InvalidSyncComponent()])
			->runDeployApp(new TaskCli(new ArrayInput([]), new BufferedOutput()));
	}

	/**
	 * @param list<AbstractComponent> $usedComponents
	 */
	private function createHook (array $usedComponents, bool $syncInProduction = true) : StoryblokAppDeployHook
	{
		$adapter = $this->createAdapterWithSpaceResponse("Test Space");
		$registry = new StoryblokAdapterRegistry(new ServiceLocator([
			TestWebhookAdapter::getKey() => static fn () => $adapter,
		]));
		$environment = new HostingEnvironment(HostingTier::PRODUCTION, false);

		return new StoryblokAppDeployHook(
			$environment,
			new StoryblokBundleSettings(
				syncDefinitionsOnAppDeployInStaging: false,
				syncDefinitionsOnAppDeployInProduction: $syncInProduction,
			),
			$registry,
			new SyncDefinitionsCommand(
				$this->createComponentSyncWithUsedComponents($usedComponents),
				$registry,
				$environment,
				new EventDispatcher(),
			),
		);
	}
}
