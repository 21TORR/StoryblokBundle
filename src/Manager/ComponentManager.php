<?php declare(strict_types=1);

namespace Torr\Storyblok\Manager;

use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Torr\Storyblok\Adapter\AbstractStoryblokAdapter;
use Torr\Storyblok\Component\AbstractComponent;
use Torr\Storyblok\Component\ComponentDiscoverer;
use Torr\Storyblok\Component\Filter\ComponentFilter;
use Torr\Storyblok\Exception\Component\UnknownComponentKeyException;
use Torr\Storyblok\Exception\Component\UnknownStoryTypeException;
use Torr\Storyblok\Story\Story;

/**
 * @final
 */
class ComponentManager
{
	public const string DI_TAG = "storyblok.component.definition";
	public const string DI_INDEX_ATTRIBUTE = "key";
	private readonly ComponentDiscoverer $discoverer;

	/**
	 */
	public function __construct (
		/** @var ServiceLocator<AbstractComponent> */
		#[AutowireLocator(services: self::DI_TAG, indexAttribute: self::DI_INDEX_ATTRIBUTE)]
		private readonly ServiceLocator $components,
	)
	{
		$this->discoverer = new ComponentDiscoverer($this);
	}

	/**
	 * @return list<AbstractComponent>
	 */
	public function getAllComponents () : array
	{
		$components = array_map(
			fn (string $key) => $this->getComponent($key),
			array_keys($this->components->getProvidedServices()),
		);

		usort(
			$components,
			static fn (AbstractComponent $left, AbstractComponent $right) => strnatcmp($left->getDisplayName(), $right->getDisplayName()),
		);

		return $components;
	}

	/**
	 * Returns the first component that creates a story of the given type
	 *
	 * @template TStory of Story
	 *
	 * @param class-string<TStory> $storyType
	 *
	 * @throws UnknownStoryTypeException
	 */
	public function getComponentByStoryType (string $storyType) : AbstractComponent
	{
		foreach ($this->getAllComponents() as $component)
		{
			if ($component->getStoryClass() === $storyType)
			{
				return $component;
			}
		}

		throw new UnknownStoryTypeException(\sprintf(
			"Found no component generating a story of type '%s'",
			$storyType,
		));
	}

	/**
	 * Returns the component keys for all components with any of the given tags
	 *
	 * @param list<string|\BackedEnum> $tags
	 *
	 * @return string[]
	 */
	public function getComponentKeysForTags (array $tags) : array
	{
		$matches = [];

		$normalizeTag = static fn (string|\BackedEnum $tag) => $tag instanceof \BackedEnum
			? $tag->value
			: $tag;

		$normalizedTags = array_map($normalizeTag, $tags);

		foreach ($this->getAllComponents() as $component)
		{
			$componentTags = array_map($normalizeTag, $component->getTags());

			if (!empty(array_intersect($normalizedTags, $componentTags)))
			{
				$matches[] = $component::getKey();
			}
		}

		return $matches;
	}

	/**
	 * Gets the component by key
	 *
	 * @throws UnknownComponentKeyException
	 */
	public function getComponent (string $key) : AbstractComponent
	{
		try
		{
			$component = $this->components->get($key);
			\assert($component instanceof AbstractComponent);

			return $component;
		}
		catch (ServiceNotFoundException $exception)
		{
			throw new UnknownComponentKeyException(
				message: \sprintf(
					"Unknown component type: %s",
					$key,
				),
				componentKey: $key,
				previous: $exception,
			);
		}
	}

	public function getComponentKeysForFilter (ComponentFilter $filter) : array
	{
		$result = [];

		foreach ($filter->components as $component)
		{
			if ($component instanceof \BackedEnum)
			{
				$result[$component->value] = true;
			}
			else
			{
				$result[$component] = true;
			}
		}

		if (!empty($filter->tags))
		{
			foreach ($this->getComponentKeysForTags($filter->tags) as $componentKey)
			{
				$result[$componentKey] = true;
			}
		}

		return array_keys($result);
	}

	/**
	 * Receives an adapter and returns the list of all used components in this specific adapter.
	 * This includes standalone components, as well as nested components that are used in these standalone components.
	 *
	 * @return AbstractComponent[]
	 */
	public function getAllUsedComponentsInAdapter (AbstractStoryblokAdapter $adapter) : array
	{
		$componentKeys = $this->discoverer->discoverReachableComponents(
			$adapter->getStandaloneComponentKeys(),
		);

		return array_map(
			$this->getComponent(...),
			$componentKeys,
		);
	}
}
