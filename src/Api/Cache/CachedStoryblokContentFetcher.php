<?php declare(strict_types=1);

namespace Torr\Storyblok\Api\Cache;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Contracts\Service\ResetInterface;
use Torr\Storyblok\Api\ContentApi;
use Torr\Storyblok\Exception\Component\UnknownStoryTypeException;
use Torr\Storyblok\Exception\Config\InvalidConfigException;
use Torr\Storyblok\Release\ReleaseVersion;
use Torr\Storyblok\Story\Story;

/**
 * Fetches stories of a given type and caches the results for the current request.
 */
#[Exclude]
final class CachedStoryblokContentFetcher implements ResetInterface
{
	/**
	 * The highest allowed value for the single story request limit
	 */
	public const int MAX_SINGLE_STORY_REQUEST_LIMIT = 20;
	private readonly ContentCache $cache;
	private int $singleStoryRequestCount = 0;

	/**
	 * @param int $singleStoryRequestLimit the number of single story API requests per request, after which an error is logged
	 *
	 * @throws InvalidConfigException if the limit is higher than {@see self::MAX_SINGLE_STORY_REQUEST_LIMIT}
	 */
	public function __construct (
		private readonly ContentApi $contentApi,
		private readonly LoggerInterface $logger = new NullLogger(),
		private readonly int $singleStoryRequestLimit = 10,
	)
	{
		if ($this->singleStoryRequestLimit > self::MAX_SINGLE_STORY_REQUEST_LIMIT)
		{
			throw new InvalidConfigException(\sprintf(
				"The single story request limit must not be higher than %d, but %d was given.",
				self::MAX_SINGLE_STORY_REQUEST_LIMIT,
				$this->singleStoryRequestLimit,
			));
		}

		$this->cache = new ContentCache();
	}

	/**
	 * Fetches all stories of the given type matching the slug.
	 *
	 * @template TStory of object
	 *
	 * @param class-string<TStory> $storyType        the story class, or with `$storyTypeIsExact = false` also any other class or interface
	 * @param bool                 $storyTypeIsExact whether only stories of exactly this story type are fetched (filtered by the API),
	 *                                               instead of all stories that are an instance of it
	 *
	 * @return array<string, TStory> indexed by uuid
	 *
	 * @throws UnknownStoryTypeException if the story type is exact, but is no story class
	 */
	public function fetchStories (
		string $slug,
		string $storyType,
		ReleaseVersion $version = ReleaseVersion::PUBLISHED,
		bool $storyTypeIsExact = true,
	) : array
	{
		if ($storyTypeIsExact && !is_a($storyType, Story::class, true))
		{
			throw new UnknownStoryTypeException(\sprintf(
				"Only story classes can be fetched as exact story type, but '%s' was given. Pass `storyTypeIsExact: false` to fetch all stories that are an instance of it.",
				$storyType,
			));
		}

		return $this->cache->get(
			\sprintf("list:%s:%s:%s", $storyTypeIsExact ? "exact" : "instance", $storyType, $slug),
			$version,
			function () use ($slug, $storyType, $version, $storyTypeIsExact) : array
			{
				$stories = $storyTypeIsExact
					? $this->contentApi->fetchStories($storyType, $slug, version: $version)
					: $this->contentApi->fetchAllStories($slug, version: $version);

				$result = [];

				foreach ($stories as $story)
				{
					if ($story instanceof $storyType)
					{
						$result[$story->getUuid()] = $story;
					}
				}

				return $result;
			},
		);
	}

	/**
	 * Fetches the story with the given uuid or full slug, if it is of the given type.
	 *
	 * Stories that were already fetched in this request (also as part of a list) are reused.
	 *
	 * @template TStory of object
	 *
	 * @param class-string<TStory> $storyType can also be an interface
	 *
	 * @return TStory|null
	 */
	public function fetchSingleStory (
		string $uuidOrFullSlug,
		string $storyType,
		ReleaseVersion $version = ReleaseVersion::PUBLISHED,
	) : ?object
	{
		$identifier = trim($uuidOrFullSlug, "/");

		$story = $this->cache->getStoryByUuid($identifier, $version)
			?? $this->cache->getStoryBySlug($identifier, $version)
			?? $this->cache->get(
				\sprintf("single:%s", $identifier),
				$version,
				fn () : ?Story => $this->requestSingleStory($identifier, $version),
			);

		return $story instanceof $storyType
			? $story
			: null;
	}

	/**
	 * Returns how often a single story was actually requested from the API in this request.
	 */
	public function getSingleStoryRequestCount () : int
	{
		return $this->singleStoryRequestCount;
	}

	/**
	 * Requests a single story from the API and logs an error once the limit is exceeded.
	 */
	private function requestSingleStory (string $identifier, ReleaseVersion $version) : ?Story
	{
		++$this->singleStoryRequestCount;

		// only log once per request
		if ($this->singleStoryRequestCount === $this->singleStoryRequestLimit + 1)
		{
			$this->logger->error("Requested more than {limit} single stories from the Storyblok API in this request, consider fetching them in bulk via fetchStories(). Last requested story: {identifier}", [
				"limit" => $this->singleStoryRequestLimit,
				"identifier" => $identifier,
				"version" => $version->value,
			]);
		}

		return $this->contentApi->fetchSingleStory($identifier, $version);
	}

	/**
	 */
	#[\Override]
	public function reset () : void
	{
		$this->cache->reset();
		$this->singleStoryRequestCount = 0;
	}
}
