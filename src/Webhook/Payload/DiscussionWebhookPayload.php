<?php declare(strict_types=1);

namespace Torr\Storyblok\Webhook\Payload;

use Torr\Storyblok\Webhook\Action\WebhookAction;

final readonly class DiscussionWebhookPayload extends AbstractWebhookPayload
{
	public function __construct (
		WebhookAction $action,
		string $text,
		string $spaceId,
		public int $discussionId,
		public string $lang,
		public string $title,
		public int $storyId,
		public string $blockUid,
		public string $component,
		public string $fieldName,
	)
	{
		parent::__construct($action, $text, $spaceId);
	}
}
