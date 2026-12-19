<?php declare(strict_types=1);

namespace Torr\Storyblok\Webhook\Payload;

use Torr\Storyblok\Webhook\Action\WebhookAction;

final readonly class TaskWebhookPayload extends AbstractWebhookPayload
{
	/**
	 * @param array{id: string, name: string} $task
	 */
	public function __construct (
		WebhookAction $action,
		string $text,
		string $spaceId,
		public array $task,
		public array $dialogValues,
	)
	{
		parent::__construct($action, $text, $spaceId);
	}
}
