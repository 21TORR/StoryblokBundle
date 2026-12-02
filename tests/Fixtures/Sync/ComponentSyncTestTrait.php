<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Fixtures\Sync;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Tests\Torr\Storyblok\Webhook\Fixtures\TestWebhookAdapter;
use Torr\Storyblok\Adapter\AbstractStoryblokAdapter;
use Torr\Storyblok\Component\AbstractComponent;
use Torr\Storyblok\Config\StoryblokConfig;
use Torr\Storyblok\Context\ComponentContext;
use Torr\Storyblok\Image\ImageDimensionsExtractor;
use Torr\Storyblok\Manager\ComponentManager;
use Torr\Storyblok\Manager\Normalizer\ComponentNormalizer;
use Torr\Storyblok\Manager\Sync\ComponentConfigResolver;
use Torr\Storyblok\Manager\Sync\ComponentSync;
use Torr\Storyblok\Manager\Sync\Diff\ComponentConfigDiffer;
use Torr\Storyblok\Story\StoryFactory;
use Torr\Storyblok\Transformer\DataTransformer;
use Torr\Storyblok\Validator\DataValidator;

/**
 * Helpers to set up a component sync against a mocked Storyblok space.
 */
trait ComponentSyncTestTrait
{
	/**
	 * @param list<AbstractComponent> $usedComponents
	 */
	private function createComponentSyncWithUsedComponents (array $usedComponents) : ComponentSync
	{
		$manager = self::createStub(ComponentManager::class);
		$manager
			->method("getAllUsedComponentsInAdapter")
			->willReturn($usedComponents);

		return new ComponentSync(
			new ComponentNormalizer(new ComponentConfigResolver($manager)),
			new ComponentConfigDiffer(),
			$manager,
		);
	}

	/**
	 */
	private function createAdapterWithSpaceResponse (string $spaceName) : TestWebhookAdapter
	{
		$componentManager = new ComponentManager(new ServiceLocator([]));
		$logger = new NullLogger();
		$rateLimiter = self::createStub(LimiterInterface::class);
		$rateLimiter->method("consume")->willReturn(new RateLimit(
			availableTokens: 1,
			retryAfter: new \DateTimeImmutable("-1 second"),
			accepted: true,
			limit: 1,
		));
		$rateLimiterFactory = self::createStub(RateLimiterFactoryInterface::class);
		$rateLimiterFactory->method("create")->willReturn($rateLimiter);

		$context = new ComponentContext(
			$componentManager,
			new DataTransformer(),
			$logger,
			new DataValidator(),
			new ImageDimensionsExtractor(),
		);
		$storyFactory = new StoryFactory($componentManager, $context, $logger);

		$locator = new ServiceLocator([
			HttpClientInterface::class => static fn () => new MockHttpClient([
				new MockResponse((string) json_encode([
					"space" => [
						"id" => 12345,
						"name" => $spaceName,
						"version" => 1,
						"language_codes" => [],
						"domain" => "example.com",
					],
				], \JSON_THROW_ON_ERROR)),
				new MockResponse((string) json_encode([
					"components" => [],
				], \JSON_THROW_ON_ERROR)),
			]),
			StoryFactory::class => static fn () => $storyFactory,
			ComponentManager::class => static fn () => $componentManager,
			"limiter.storyblok_management" => static fn () => $rateLimiterFactory,
			AbstractStoryblokAdapter::CONTENT_API_CACHE_POOL => static fn () => new TagAwareAdapter(new ArrayAdapter()),
			LoggerInterface::class => static fn () => $logger,
		]);

		return new TestWebhookAdapter(
			$locator,
			new StoryblokConfig(
				spaceId: "12345",
				managementToken: "management-token",
				contentToken: "content-token",
			),
		);
	}
}
