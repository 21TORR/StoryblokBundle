<?php declare(strict_types=1);

namespace Torr\Storyblok;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use Torr\BundleHelpers\DependencyInjection\TagIndexFromStaticMethodPass;
use Torr\Storyblok\Adapter\AbstractStoryblokAdapter;
use Torr\Storyblok\Adapter\StoryblokAdapterRegistry;
use Torr\Storyblok\Component\AbstractComponent;
use Torr\Storyblok\DependencyInjection\StoryblokBundleExtension;
use Torr\Storyblok\Manager\ComponentManager;

final class TorrStoryblokBundle extends Bundle
{
	/**
	 * @inheritDoc
	 */
	public function getContainerExtension () : ExtensionInterface
	{
		return new StoryblokBundleExtension(
			$this,
			"storyblok",
		);
	}

	/**
	 * @inheritDoc
	 */
	public function build (ContainerBuilder $container) : void
	{
		$container->registerForAutoconfiguration(AbstractComponent::class)
			->addTag(ComponentManager::DI_TAG);

		$container->registerForAutoconfiguration(AbstractStoryblokAdapter::class)
			->addTag(StoryblokAdapterRegistry::DI_TAG);

		$container->addCompilerPass(new TagIndexFromStaticMethodPass(
			tag: ComponentManager::DI_TAG,
			attribute: ComponentManager::DI_INDEX_ATTRIBUTE,
			type: AbstractComponent::class,
			method: "getKey",
		));

		$container->addCompilerPass(new TagIndexFromStaticMethodPass(
			tag: StoryblokAdapterRegistry::DI_TAG,
			attribute: StoryblokAdapterRegistry::DI_INDEX_ATTRIBUTE,
			type: AbstractStoryblokAdapter::class,
			method: "getKey",
		));
	}

	/**
	 * @inheritDoc
	 */
	public function getPath () : string
	{
		return \dirname(__DIR__);
	}
}
