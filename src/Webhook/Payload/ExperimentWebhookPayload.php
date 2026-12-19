<?php declare(strict_types=1);

namespace Torr\Storyblok\Webhook\Payload;

use Torr\Storyblok\Webhook\Action\WebhookAction;

final readonly class ExperimentWebhookPayload extends AbstractWebhookPayload
{
	public function __construct (
		WebhookAction $action,
		string $text,
		string $spaceId,
		public int $experimentId,
		public string $status,
	)
	{
		parent::__construct($action, $text, $spaceId);
	}
}
