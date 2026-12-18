<?php declare(strict_types=1);

namespace Torr\Storyblok\Webhook\Payload;

use Torr\Storyblok\Webhook\Action\WebhookAction;

final readonly class DatasourceEntryWebhookPayload extends AbstractWebhookPayload
{
	/**
	 * @param array{id: int, value: string}|null $dimension
	 */
	public function __construct (
		WebhookAction $action,
		string $text,
		public string $datasourceSlug,
		public ?array $dimension,
		string $spaceId,
	)
	{
		parent::__construct($action, $text, $spaceId);
	}
}
