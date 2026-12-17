<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Api\Cache;

use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Torr\Storyblok\Api\Cache\CachedStoryblokContentFetcher;
use Torr\Storyblok\Api\ContentApi;
use Torr\Storyblok\Component\AbstractComponent;
use Torr\Storyblok\Component\Config\ComponentType;
use Torr\Storyblok\Config\StoryblokConfig;
use Torr\Storyblok\Context\ComponentContext;
use Torr\Storyblok\Exception\Component\UnknownStoryTypeException;
use Torr\Storyblok\Exception\Config\InvalidConfigException;
use Torr\Storyblok\Field\Definition\TextField;
use Torr\Storyblok\Image\ImageDimensionsExtractor;
use Torr\Storyblok\Manager\ComponentManager;
use Torr\Storyblok\Release\ReleaseVersion;
use Torr\Storyblok\Story\Story;
use Torr\Storyblok\Story\StoryFactory;
use Torr\Storyblok\Transformer\DataTransformer;
use Torr\Storyblok\Validator\DataValidator;

/**
 * Uses draft versions, as the content API itself already caches published responses.
 *
 * @internal
 */
final class CachedStoryblokContentFetcherTest extends TestCase
{
	private int $requests = 0;

	/** @var list<string> */
	private array $requestUrls = [];

	/**
	 */
	public function testFetchStoriesFiltersByExactStoryTypeInTheApi () : void
	{
		$fetcher = $this->createFetcher([
			$this->createStoriesResponse([$this->createStoryData(1, TestStoryComponent::getKey())]),
		]);

		$stories = $fetcher->fetchStories("en/*", TestStory::class, ReleaseVersion::DRAFT);

		self::assertSame([$this->createUuid(1)], array_keys($stories));
		self::assertContainsOnlyInstancesOf(TestStory::class, $stories);
		self::assertStringContainsString("content_type=test-story", urldecode($this->requestUrls[1]));
	}

	/**
	 */
	public function testFetchStoriesFiltersByInstanceIfStoryTypeIsNotExact () : void
	{
		$fetcher = $this->createFetcher([
			$this->createStoriesResponse([
				$this->createStoryData(1, TestStoryComponent::getKey()),
				$this->createStoryData(2, OtherStoryComponent::getKey()),
			]),
		]);

		$stories = $fetcher->fetchStories("en/*", TestStoryInterface::class, ReleaseVersion::DRAFT, storyTypeIsExact: false);

		self::assertSame([$this->createUuid(1)], array_keys($stories));
		self::assertContainsOnlyInstancesOf(TestStory::class, $stories);
		self::assertStringNotContainsString("content_type", urldecode($this->requestUrls[1]));
	}

	/**
	 */
	public function testFetchStoriesThrowsIfExactStoryTypeIsNoStory () : void
	{
		$fetcher = $this->createFetcher([]);

		$this->expectException(UnknownStoryTypeException::class);

		$fetcher->fetchStories("en/*", TestStoryInterface::class, ReleaseVersion::DRAFT);
	}

	/**
	 */
	public function testFetchStoriesIsCachedPerVersion () : void
	{
		$fetcher = $this->createFetcher([
			$this->createStoriesResponse([$this->createStoryData(1, TestStoryComponent::getKey())]),
			$this->createStoriesResponse([$this->createStoryData(1, TestStoryComponent::getKey())]),
		]);

		$first = $fetcher->fetchStories("en/*", TestStory::class, ReleaseVersion::DRAFT);
		$second = $fetcher->fetchStories("en/*", TestStory::class, ReleaseVersion::DRAFT);

		self::assertSame($first, $second);
		// space info + stories
		self::assertSame(2, $this->requests);

		$published = $fetcher->fetchStories("en/*", TestStory::class);

		self::assertNotSame($first, $published);
		self::assertSame(3, $this->requests);
	}

	/**
	 */
	public function testFetchSingleStoryReusesStoriesFromLists () : void
	{
		$fetcher = $this->createFetcher([
			$this->createStoriesResponse([$this->createStoryData(1, TestStoryComponent::getKey())]),
		]);

		$stories = $fetcher->fetchStories("en/*", TestStory::class, ReleaseVersion::DRAFT);
		$story = $stories[$this->createUuid(1)];

		self::assertSame($story, $fetcher->fetchSingleStory($this->createUuid(1), TestStory::class, ReleaseVersion::DRAFT));
		self::assertSame($story, $fetcher->fetchSingleStory("/en/story-1/", TestStory::class, ReleaseVersion::DRAFT));
		self::assertSame(2, $this->requests);
	}

	/**
	 */
	public function testFetchSingleStoryFetchesAndCachesMissingStories () : void
	{
		$fetcher = $this->createFetcher([
			new MockResponse((string) json_encode([
				"story" => $this->createStoryData(5, TestStoryComponent::getKey()),
			], \JSON_THROW_ON_ERROR)),
		]);

		$story = $fetcher->fetchSingleStory("en/story-5", TestStory::class, ReleaseVersion::DRAFT);

		self::assertInstanceOf(TestStory::class, $story);
		self::assertSame($story, $fetcher->fetchSingleStory("en/story-5", TestStory::class, ReleaseVersion::DRAFT));
		self::assertSame($story, $fetcher->fetchSingleStory($this->createUuid(5), TestStory::class, ReleaseVersion::DRAFT));
		self::assertNull($fetcher->fetchSingleStory("en/story-5", OtherStory::class, ReleaseVersion::DRAFT));
		self::assertSame(2, $this->requests);
	}

	/**
	 */
	public function testFetchSingleStoryCachesNotFound () : void
	{
		$fetcher = $this->createFetcher([
			new MockResponse("", [
				"http_code" => 404,
			]),
		]);

		self::assertNull($fetcher->fetchSingleStory("en/missing", TestStory::class, ReleaseVersion::DRAFT));
		self::assertNull($fetcher->fetchSingleStory("en/missing", TestStory::class, ReleaseVersion::DRAFT));
		self::assertSame(2, $this->requests);
	}

	/**
	 */
	public function testResetClearsTheCache () : void
	{
		$fetcher = $this->createFetcher([
			$this->createStoriesResponse([$this->createStoryData(1, TestStoryComponent::getKey())]),
			$this->createStoriesResponse([$this->createStoryData(1, TestStoryComponent::getKey())]),
		]);

		$fetcher->fetchStories("en/*", TestStory::class, ReleaseVersion::DRAFT);
		$fetcher->reset();
		$fetcher->fetchStories("en/*", TestStory::class, ReleaseVersion::DRAFT);

		self::assertSame(3, $this->requests);
	}

	/**
	 */
	public function testLogsErrorOnceIfSingleStoryRequestLimitIsExceeded () : void
	{
		$logger = new class() extends AbstractLogger {
			/** @var list<array{mixed, string}> */
			public array $records = [];

			/**
			 */
			#[\Override]
			public function log ($level, string|\Stringable $message, array $context = []) : void
			{
				$this->records[] = [$level, (string) $message];
			}
		};

		$fetcher = $this->createFetcher(
			[
				$this->createStoryResponse(1),
				$this->createStoryResponse(2),
				$this->createStoryResponse(3),
				$this->createStoryResponse(4),
			],
			$logger,
			singleStoryRequestLimit: 2,
		);

		$fetcher->fetchSingleStory("en/story-1", TestStory::class, ReleaseVersion::DRAFT);
		$fetcher->fetchSingleStory("en/story-2", TestStory::class, ReleaseVersion::DRAFT);
		// cached, so not counted
		$fetcher->fetchSingleStory("en/story-2", TestStory::class, ReleaseVersion::DRAFT);
		self::assertSame(2, $fetcher->getSingleStoryRequestCount());
		self::assertSame([], $logger->records);

		$fetcher->fetchSingleStory("en/story-3", TestStory::class, ReleaseVersion::DRAFT);
		$fetcher->fetchSingleStory("en/story-4", TestStory::class, ReleaseVersion::DRAFT);
		self::assertSame(4, $fetcher->getSingleStoryRequestCount());
		self::assertCount(1, $logger->records);
		self::assertSame(LogLevel::ERROR, $logger->records[0][0]);

		$fetcher->reset();
		self::assertSame(0, $fetcher->getSingleStoryRequestCount());
	}

	/**
	 */
	public function testAllowsSingleStoryRequestLimitUpToTheMaximum () : void
	{
		$fetcher = $this->createFetcher([], singleStoryRequestLimit: CachedStoryblokContentFetcher::MAX_SINGLE_STORY_REQUEST_LIMIT);

		self::assertSame(0, $fetcher->getSingleStoryRequestCount());
	}

	/**
	 */
	public function testThrowsIfSingleStoryRequestLimitIsAboveTheMaximum () : void
	{
		$this->expectException(InvalidConfigException::class);

		$this->createFetcher([], singleStoryRequestLimit: CachedStoryblokContentFetcher::MAX_SINGLE_STORY_REQUEST_LIMIT + 1);
	}

	/**
	 * @param list<MockResponse> $responses the responses after the space info response
	 */
	private function createFetcher (
		array $responses,
		LoggerInterface $logger = new NullLogger(),
		int $singleStoryRequestLimit = 10,
	) : CachedStoryblokContentFetcher
	{
		$this->requests = 0;
		$this->requestUrls = [];

		array_unshift($responses, new MockResponse((string) json_encode([
			"space" => [
				"id" => 12345,
				"name" => "Test Space",
				"version" => 42,
				"language_codes" => ["en"],
				"domain" => "example.com",
			],
		], \JSON_THROW_ON_ERROR)));

		$httpClient = new MockHttpClient(function (string $method, string $url) use (&$responses) : MockResponse
		{
			++$this->requests;
			$this->requestUrls[] = $url;

			return array_shift($responses) ?? throw new \LogicException("Unexpected request");
		});

		$componentManager = new ComponentManager(new ServiceLocator([
			TestStoryComponent::getKey() => static fn () => new TestStoryComponent(),
			OtherStoryComponent::getKey() => static fn () => new OtherStoryComponent(),
		]));
		$context = new ComponentContext(
			$componentManager,
			new DataTransformer(),
			new NullLogger(),
			new DataValidator(),
			new ImageDimensionsExtractor(),
		);

		return new CachedStoryblokContentFetcher(
			new ContentApi(
				$httpClient,
				new StoryblokConfig(
					spaceId: "12345",
					managementToken: "management-token",
					contentToken: "content-token",
				),
				new StoryFactory($componentManager, $context, new NullLogger()),
				$componentManager,
				new NullLogger(),
				new TagAwareAdapter(new ArrayAdapter()),
			),
			$logger,
			$singleStoryRequestLimit,
		);
	}

	/**
	 */
	private function createStoryResponse (int $id) : MockResponse
	{
		return new MockResponse((string) json_encode([
			"story" => $this->createStoryData($id, TestStoryComponent::getKey()),
		], \JSON_THROW_ON_ERROR));
	}

	/**
	 */
	private function createStoriesResponse (array $stories) : MockResponse
	{
		return new MockResponse((string) json_encode([
			"stories" => $stories,
		], \JSON_THROW_ON_ERROR), [
			"response_headers" => [
				"per-page: 100",
				\sprintf("total: %d", \count($stories)),
				"cache-control: max-age=0",
			],
		]);
	}

	/**
	 */
	private function createStoryData (int $id, string $componentKey) : array
	{
		return [
			"id" => $id,
			"name" => "Story {$id}",
			"uuid" => $this->createUuid($id),
			"full_slug" => "en/story-{$id}",
			"is_startpage" => false,
			"lang" => "en",
			"created_at" => "2026-03-20T00:00:00.000+00:00",
			"first_published_at" => null,
			"published_at" => null,
			"content" => [
				"_uid" => "uid-{$id}",
				"component" => $componentKey,
				"title" => "Title {$id}",
			],
		];
	}

	/**
	 */
	private function createUuid (int $id) : string
	{
		return "11111111-1111-1111-1111-" . str_pad((string) $id, 12, "0", \STR_PAD_LEFT);
	}
}

interface TestStoryInterface
{
}

final class TestStory extends Story implements TestStoryInterface
{
}

final class OtherStory extends Story
{
}

final class TestStoryComponent extends AbstractComponent
{
	#[\Override]
	public static function getKey () : string
	{
		return "test-story";
	}

	#[\Override]
	protected function configureFields () : array
	{
		return [
			"title" => new TextField("Title"),
		];
	}

	#[\Override]
	protected function getComponentType () : ComponentType
	{
		return ComponentType::Standalone;
	}

	#[\Override]
	public function getDisplayName () : string
	{
		return "Test Story";
	}

	#[\Override]
	public function getStoryClass () : string
	{
		return TestStory::class;
	}
}

final class OtherStoryComponent extends AbstractComponent
{
	#[\Override]
	public static function getKey () : string
	{
		return "other-story";
	}

	#[\Override]
	protected function configureFields () : array
	{
		return [
			"title" => new TextField("Title"),
		];
	}

	#[\Override]
	protected function getComponentType () : ComponentType
	{
		return ComponentType::Standalone;
	}

	#[\Override]
	public function getDisplayName () : string
	{
		return "Other Story";
	}

	#[\Override]
	public function getStoryClass () : string
	{
		return OtherStory::class;
	}
}
