<?php declare(strict_types=1);

namespace Torr\Storyblok\Api\Cache;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Contracts\Service\ResetInterface;
use Torr\Storyblok\Release\ReleaseVersion;
use Torr\Storyblok\Story\Story;

/**
 * Caches the results of content fetches for the current request, separately per release version.
 *
 * All stories contained in fetched results are additionally indexed by uuid and full slug.
 *
 * @internal
 */
#[Exclude]
final class ContentCache implements ResetInterface
{
	/** @var array<string, array<string, mixed>> version -> key -> value */
	private array $entries = [];

	/** @var array<string, array<string, Story>> version -> uuid -> story */
	private array $storiesByUuid = [];

	/** @var array<string, array<string, Story>> version -> full slug -> story */
	private array $storiesBySlug = [];

	/**
	 * Returns the cached value for the given key and version, or fetches (and caches) it.
	 *
	 * @template TValue
	 *
	 * @param callable() : TValue $fetch
	 *
	 * @return TValue
	 */
	public function get (string $key, ReleaseVersion $version, callable $fetch) : mixed
	{
		if (!\array_key_exists($key, $this->entries[$version->value] ?? []))
		{
			$value = $fetch();
			$this->entries[$version->value][$key] = $value;
			$this->indexStories($value, $version);
		}

		/** @var TValue */
		return $this->entries[$version->value][$key];
	}

	/**
	 * Returns an already fetched story by its uuid
	 */
	public function getStoryByUuid (
		string $uuid,
		ReleaseVersion $version = ReleaseVersion::PUBLISHED,
	) : ?Story
	{
		return $this->storiesByUuid[$version->value][$uuid] ?? null;
	}

	/**
	 * Returns an already fetched story by its full slug
	 */
	public function getStoryBySlug (
		string $fullSlug,
		ReleaseVersion $version = ReleaseVersion::PUBLISHED,
	) : ?Story
	{
		return $this->storiesBySlug[$version->value][trim($fullSlug, "/")] ?? null;
	}

	/**
	 * Indexes the story or the list of stories in the given value
	 */
	private function indexStories (mixed $value, ReleaseVersion $version) : void
	{
		$stories = is_iterable($value)
			? $value
			: [$value];

		foreach ($stories as $story)
		{
			if ($story instanceof Story)
			{
				$this->storiesByUuid[$version->value][$story->getUuid()] = $story;
				$this->storiesBySlug[$version->value][$story->getFullSlug()] = $story;
			}
		}
	}

	/**
	 */
	#[\Override]
	public function reset () : void
	{
		$this->entries = [];
		$this->storiesByUuid = [];
		$this->storiesBySlug = [];
	}
}
