<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Fixtures\Discovery;

use Torr\Storyblok\Component\AbstractComponent;
use Torr\Storyblok\Component\Config\ComponentType;
use Torr\Storyblok\Component\Filter\ComponentFilter;
use Torr\Storyblok\Field\Definition\BloksField;
use Torr\Storyblok\Field\Definition\RichTextField;

/**
 * @final
 */
class NestingComponent extends AbstractComponent
{
	/**
	 *
	 */
	#[\Override]
	public static function getKey () : string
	{
		return "nesting";
	}

	/**
	 *
	 */
	#[\Override]
	protected function configureFields () : array
	{
		return [
			"bloks" => new BloksField("Bloks", allowedComponents: new ComponentFilter(components: ["a"])),
			"text" => new RichTextField("Text", allowedComponents: new ComponentFilter(components: ["b"])),
		];
	}

	/**
	 *
	 */
	#[\Override]
	protected function getComponentType () : ComponentType
	{
		return ComponentType::Standalone;
	}

	/**
	 *
	 */
	#[\Override]
	public function getDisplayName () : string
	{
		return "Nesting";
	}
}
