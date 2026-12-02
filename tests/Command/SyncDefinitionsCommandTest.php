<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Tests\Torr\Storyblok\Fixtures\Sync\ComponentSyncTestTrait;
use Tests\Torr\Storyblok\Fixtures\Sync\InvalidSyncComponent;
use Tests\Torr\Storyblok\Webhook\Fixtures\TestWebhookAdapter;
use Torr\Hosting\Hosting\HostingEnvironment;
use Torr\Hosting\Tier\HostingTier;
use Torr\Storyblok\Adapter\StoryblokAdapterRegistry;
use Torr\Storyblok\Command\SyncDefinitionsCommand;
use Torr\Storyblok\Event\StoryblokDefinitionsSyncedEvent;

/**
 * @internal
 */
final class SyncDefinitionsCommandTest extends TestCase
{
	use ComponentSyncTestTrait;

	/**
	 */
	public function testForceSyncIsSkippedInNonProduction () : void
	{
		$componentSync = $this->createComponentSyncWithUsedComponents([]);

		$dispatcher = $this->createMock(EventDispatcherInterface::class);
		$dispatcher->expects(self::never())->method("dispatch");

		$command = new SyncDefinitionsCommand(
			$componentSync,
			new StoryblokAdapterRegistry(new ServiceLocator([])),
			new HostingEnvironment(HostingTier::DEVELOPMENT, false),
			$dispatcher,
		);
		$tester = new CommandTester($command);
		$status = $tester->execute([
			"--force" => true,
		]);

		self::assertSame(Command::SUCCESS, $status);
	}

	/**
	 */
	public function testReturnsFailureWhenSyncThrowsException () : void
	{
		$adapter = $this->createAdapterWithSpaceResponse("Test Space");
		$registry = new StoryblokAdapterRegistry(new ServiceLocator([
			TestWebhookAdapter::getKey() => static fn () => $adapter,
		]));

		$componentSync = $this->createComponentSyncWithUsedComponents([
			new InvalidSyncComponent(),
		]);

		$dispatcher = $this->createMock(EventDispatcherInterface::class);
		$dispatcher->expects(self::never())->method("dispatch");

		$command = new SyncDefinitionsCommand(
			$componentSync,
			$registry,
			new HostingEnvironment(HostingTier::PRODUCTION, false),
			$dispatcher,
		);
		$tester = new CommandTester($command);
		$status = $tester->execute([]);

		self::assertSame(Command::FAILURE, $status);
	}

	/**
	 */
	public function testDispatchesEventOnSuccessfulSync () : void
	{
		$adapter = $this->createAdapterWithSpaceResponse("My Space");
		$registry = new StoryblokAdapterRegistry(new ServiceLocator([
			TestWebhookAdapter::getKey() => static fn () => $adapter,
		]));

		$componentSync = $this->createComponentSyncWithUsedComponents([]);

		$dispatcher = $this->createMock(EventDispatcherInterface::class);
		$dispatcher
			->expects(self::once())
			->method("dispatch")
			->with(self::callback(static fn (object $event) : bool => $event instanceof StoryblokDefinitionsSyncedEvent));

		$command = new SyncDefinitionsCommand(
			$componentSync,
			$registry,
			new HostingEnvironment(HostingTier::PRODUCTION, false),
			$dispatcher,
		);
		$tester = new CommandTester($command);
		$status = $tester->execute([]);

		self::assertSame(Command::SUCCESS, $status);
	}
}
