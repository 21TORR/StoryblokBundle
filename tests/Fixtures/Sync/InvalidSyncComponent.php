<?php declare(strict_types=1);

namespace Tests\Torr\Storyblok\Fixtures\Sync;

use Torr\Storyblok\Component\AbstractComponent;
use Torr\Storyblok\Component\Config\ComponentType;

/**
 * Component that makes the definitions sync fail.
 */
final class InvalidSyncComponent extends AbstractComponent
{
	#[\Override]
	public static function getKey () : string
	{
		return "invalid-sync";
	}

	#[\Override]
	protected function configureFields () : array
	{
		return [];
	}

	#[\Override]
	protected function getComponentType () : ComponentType
	{
		return ComponentType::Standalone;
	}

	#[\Override]
	public function getDisplayName () : string
	{
		return "Invalid Sync";
	}
}
