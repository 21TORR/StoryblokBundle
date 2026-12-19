<?php declare(strict_types=1);

namespace Torr\Storyblok\Webhook\Parser;

use Psr\Log\LoggerInterface;
use Torr\Storyblok\Adapter\StoryblokAdapterRegistry;
use Torr\Storyblok\Webhook\Action\WebhookAction;
use Torr\Storyblok\Webhook\Exception\WebhookParseFailedException;
use Torr\Storyblok\Webhook\Payload\AbstractWebhookPayload;
use Torr\Storyblok\Webhook\Payload\AssetWebhookPayload;
use Torr\Storyblok\Webhook\Payload\DatasourceEntryWebhookPayload;
use Torr\Storyblok\Webhook\Payload\DiscussionWebhookPayload;
use Torr\Storyblok\Webhook\Payload\ExperimentWebhookPayload;
use Torr\Storyblok\Webhook\Payload\PipelineWebhookPayload;
use Torr\Storyblok\Webhook\Payload\ReleaseWebhookPayload;
use Torr\Storyblok\Webhook\Payload\StoryWebhookPayload;
use Torr\Storyblok\Webhook\Payload\TaskWebhookPayload;
use Torr\Storyblok\Webhook\Payload\UserWebhookPayload;
use Torr\Storyblok\Webhook\Payload\WorkflowStageWebhookPayload;

/**
 * Parses Storyblok webhook payloads into typed objects.
 *
 * @see https://www.storyblok.com/docs/concepts/webhooks#webhook-triggers-and-example-payloads
 */
final readonly class WebhookPayloadParser
{
	/**
	 */
	public function __construct (
		private StoryblokAdapterRegistry $storyblokAdapterRegistry,
		private LoggerInterface $logger,
	) {}

	/**
	 * Parses the storyblok webhook event from the given payload
	 */
	public function parseFromRawArray (array $payload, string $spaceId) : ?AbstractWebhookPayload
	{
		$text = $payload["text"] ?? null;
		$action = $payload["action"] ?? null;
		$payloadSpaceId = $payload["space_id"] ?? null;

		// check basic structure
		if (
			!\is_string($text)
			|| !\is_string($action)
			|| (!\is_string($payloadSpaceId) && !\is_int($payloadSpaceId))
		)
		{
			$this->logger->error("Storyblok Webhook: could not parse basic structure", [
				"payload" => $payload,
			]);

			return null;
		}

		$payloadSpaceId = (string) $payloadSpaceId;

		if ($payloadSpaceId !== $spaceId)
		{
			$this->logger->error("Storyblok Webhook: received webhook for different space. Got id {provided}, but expected {expected}", [
				"provided" => $payloadSpaceId,
				"expected" => $spaceId,
				"payload" => $payload,
			]);

			return null;
		}

		if (null === $this->storyblokAdapterRegistry->getBySpaceId($spaceId))
		{
			$this->logger->error("Storyblok Webhook: no storyblok adapter found for space id {spaceId}", [
				"spaceId" => $spaceId,
				"payload" => $payload,
			]);

			return null;
		}

		try
		{
			return $this->parseAction($text, $action, $payloadSpaceId, $payload);
		}
		catch (WebhookParseFailedException $exception)
		{
			$this->logger->error("Storyblok Webhook: failed to parse payload: {message}", [
				"message" => $exception->getMessage(),
				"exception" => $exception,
				"payload" => $payload,
			]);

			return null;
		}
	}

	/**
	 * Parses the webhook action from the plain text action and the payload.
	 * Unfortunately, the action keys are not unique, so they depend on other keys.
	 */
	private function parseAction (string $text, string $action, string $spaceId, array $payload) : ?AbstractWebhookPayload
	{
		if ("task_execution" === $action)
		{
			return $this->parseTaskEvent($text, $spaceId, $payload);
		}

		// Workflow and discussion events also carry a story ID.
		if (isset($payload["workflow_name"]))
		{
			$parsedAction = match ($action)
			{
				"stage.changed" => WebhookAction::WorkflowStageChanged,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid workflow webhook action found: %s",
					$action,
				)),
			};

			return $this->parseWorkflowEvent($text, $parsedAction, $spaceId, $payload);
		}

		if (isset($payload["id"], $payload["block_uid"]))
		{
			$parsedAction = match ($action)
			{
				"created" => WebhookAction::DiscussionCreated,
				"resolved" => WebhookAction::DiscussionResolved,
				"comment_created" => WebhookAction::DiscussionCommentCreated,
				"comment_deleted" => WebhookAction::DiscussionCommentDeleted,
				"comment_updated" => WebhookAction::DiscussionCommentUpdated,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid discussion webhook action found: %s",
					$action,
				)),
			};

			return $this->parseDiscussionEvent($text, $parsedAction, $spaceId, $payload);
		}

		if (isset($payload["asset_id"]))
		{
			$parsedAction = match ($action)
			{
				"created" => WebhookAction::AssetCreated,
				"deleted" => WebhookAction::AssetDeleted,
				"replaced" => WebhookAction::AssetReplaced,
				"restored" => WebhookAction::AssetRestored,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid asset webhook action found: %s",
					$action,
				)),
			};

			return $this->parseAssetEvent($text, $parsedAction, $spaceId, $payload);
		}

		if (isset($payload["datasource_slug"]))
		{
			$parsedAction = match ($action)
			{
				"entries_updated" => WebhookAction::DatasourceEntryUpdated,
				"entries_deleted" => WebhookAction::DatasourceEntryDeleted,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid datasource webhook action found: %s",
					$action,
				)),
			};

			return $this->parseDatasourceEvent($text, $parsedAction, $spaceId, $payload);
		}

		if (isset($payload["story_id"]))
		{
			$parsedAction = match ($action)
			{
				"deleted" => WebhookAction::StoryDeleted,
				"moved" => WebhookAction::StoryMoved,
				"published" => WebhookAction::StoryPublished,
				"unpublished" => WebhookAction::StoryUnpublished,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid story webhook action found: %s",
					$action,
				)),
			};

			return $this->parseStoryEvent($text, $parsedAction, $spaceId, $payload);
		}

		if (isset($payload["experiment_id"]))
		{
			$parsedAction = match ($action)
			{
				"experiment.created" => WebhookAction::ExperimentCreated,
				"experiment.started" => WebhookAction::ExperimentStarted,
				"experiment.resumed" => WebhookAction::ExperimentResumed,
				"experiment.paused" => WebhookAction::ExperimentPaused,
				"experiment.completed" => WebhookAction::ExperimentCompleted,
				"experiment.winner_selected" => WebhookAction::ExperimentWinnerSelected,
				"experiment.deleted" => WebhookAction::ExperimentDeleted,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid experiment webhook action found: %s",
					$action,
				)),
			};

			return $this->parseExperimentEvent($text, $parsedAction, $spaceId, $payload);
		}

		if (isset($payload["branch_id"]))
		{
			$parsedAction = match ($action)
			{
				"deployed" => WebhookAction::PipelineDeployed,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid pipeline webhook action found: %s",
					$action,
				)),
			};

			return $this->parsePipelineEvent($text, $parsedAction, $spaceId, $payload);
		}

		if (isset($payload["user_id"]))
		{
			$parsedAction = match ($action)
			{
				"added" => WebhookAction::UserAdded,
				"roles_updated" => WebhookAction::UserRolesUpdated,
				"removed" => WebhookAction::UserRemoved,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid user webhook action found: %s",
					$action,
				)),
			};

			return $this->parseUserEvent($text, $parsedAction, $spaceId, $payload);
		}

		if (isset($payload["release_id"]))
		{
			$parsedAction = match ($action)
			{
				"merged" => WebhookAction::ReleaseMerged,
				default => throw new WebhookParseFailedException(\sprintf(
					"Invalid release webhook action found: %s",
					$action,
				)),
			};

			return $this->parseReleaseAction($text, $parsedAction, $spaceId, $payload);
		}

		$this->logger->error("Storyblok Webhook: could not match any action", [
			"payload" => $payload,
		]);

		return null;
	}

	/**
	 * Parses all asset events
	 */
	private function parseAssetEvent (string $text, WebhookAction $action, string $spaceId, array $payload) : ?AssetWebhookPayload
	{
		$assetId = $payload["asset_id"] ?? null;

		if (!\is_int($assetId))
		{
			$this->logger->error("Storyblok Webhook, could not parse asset event: invalid asset id", [
				"asset_id" => $assetId,
				"payload" => $payload,
			]);

			return null;
		}

		if (!preg_match('~\nhttps://a\.storyblok\.com/f/\d+(?P<path>/.+)$~D', $text, $matches))
		{
			$this->logger->error("Storyblok Webhook, could not parse asset event: missing/invalid asset URL", [
				"asset_id" => $assetId,
				"payload" => $payload,
				"text" => $text,
			]);

			return null;
		}

		return new AssetWebhookPayload($action, $text, $assetId, $matches["path"], $spaceId);
	}

	/**
	 * Parses the datasource action
	 */
	private function parseDatasourceEvent (string $text, WebhookAction $action, string $spaceId, array $payload) : ?DatasourceEntryWebhookPayload
	{
		$slug = $payload["datasource_slug"] ?? null;

		if (!\is_string($slug))
		{
			$this->logger->error("Storyblok Webhook, could not parse datasource event: no datasource slug matched", [
				"datasource_slug" => $slug,
				"payload" => $payload,
			]);

			return null;
		}

		$dimension = null;

		if (\array_key_exists("dimension", $payload))
		{
			$rawDimension = $payload["dimension"];

			if (
				WebhookAction::DatasourceEntryUpdated !== $action
				|| !\is_array($rawDimension)
				|| !\is_int($rawDimension["id"] ?? null)
				|| !\is_string($rawDimension["value"] ?? null)
			)
			{
				throw new WebhookParseFailedException("Invalid datasource webhook dimension");
			}

			$dimension = ["id" => $rawDimension["id"], "value" => $rawDimension["value"]];
		}

		return new DatasourceEntryWebhookPayload($action, $text, $slug, $dimension, $spaceId);
	}

	/**
	 * Parses story events.
	 */
	private function parseStoryEvent (string $text, WebhookAction $action, string $spaceId, array $payload) : StoryWebhookPayload
	{
		$storyId = $payload["story_id"] ?? null;
		$fullSlug = $payload["full_slug"] ?? null;
		$storyUuid = $payload["story_uuid"] ?? null;

		if (!\is_int($storyId) || !\is_string($fullSlug) || !\is_string($storyUuid))
		{
			throw new WebhookParseFailedException("Invalid story webhook fields");
		}

		$oldFullSlug = null;

		if (WebhookAction::StoryMoved === $action)
		{
			$oldFullSlug = $payload["old_full_slug"] ?? null;

			if (!\is_string($oldFullSlug))
			{
				throw new WebhookParseFailedException("Invalid previous slug for moved story");
			}
		}
		elseif (\array_key_exists("old_full_slug", $payload))
		{
			throw new WebhookParseFailedException("Previous slug is only valid for moved stories");
		}

		return new StoryWebhookPayload(
			$action,
			$text,
			$storyId,
			$fullSlug,
			$storyUuid,
			$oldFullSlug,
			$spaceId,
		);
	}

	/**
	 * Parses discussion and discussion comment events.
	 */
	private function parseDiscussionEvent (string $text, WebhookAction $action, string $spaceId, array $payload) : DiscussionWebhookPayload
	{
		$discussionId = $payload["id"] ?? null;
		$lang = $payload["lang"] ?? null;
		$title = $payload["title"] ?? null;
		$storyId = $payload["story_id"] ?? null;
		$blockUid = $payload["block_uid"] ?? null;
		$component = $payload["component"] ?? null;
		$fieldName = $payload["fieldname"] ?? null;

		if (
			!\is_int($discussionId)
			|| !\is_string($lang)
			|| !\is_string($title)
			|| !\is_int($storyId)
			|| !\is_string($blockUid)
			|| !\is_string($component)
			|| !\is_string($fieldName)
		)
		{
			throw new WebhookParseFailedException("Invalid discussion webhook fields");
		}

		return new DiscussionWebhookPayload(
			$action,
			$text,
			$spaceId,
			$discussionId,
			$lang,
			$title,
			$storyId,
			$blockUid,
			$component,
			$fieldName,
		);
	}

	/**
	 * Parses experiment events.
	 */
	private function parseExperimentEvent (string $text, WebhookAction $action, string $spaceId, array $payload) : ExperimentWebhookPayload
	{
		$experimentId = $payload["experiment_id"] ?? null;
		$status = $payload["status"] ?? null;

		if (!\is_int($experimentId) || !\is_string($status))
		{
			throw new WebhookParseFailedException("Invalid experiment webhook fields");
		}

		return new ExperimentWebhookPayload($action, $text, $spaceId, $experimentId, $status);
	}

	/**
	 * Parses a manual trigger from the Tasks app.
	 */
	private function parseTaskEvent (string $text, string $spaceId, array $payload) : TaskWebhookPayload
	{
		$task = $payload["task"] ?? null;
		$dialogValues = $payload["dialog_values"] ?? null;

		if (
			!\is_array($task)
			|| !\is_string($task["id"] ?? null)
			|| !\is_string($task["name"] ?? null)
			|| !\is_array($dialogValues)
		)
		{
			throw new WebhookParseFailedException("Invalid task webhook fields");
		}

		return new TaskWebhookPayload(
			WebhookAction::TaskExecution,
			$text,
			$spaceId,
			["id" => $task["id"], "name" => $task["name"]],
			$dialogValues,
		);
	}

	/**
	 * Parses the user event
	 */
	private function parseUserEvent (string $text, WebhookAction $action, string $spaceId, array $payload) : ?UserWebhookPayload
	{
		$userId = $payload["user_id"] ?? null;

		if (!\is_int($userId))
		{
			$this->logger->error("Storyblok Webhook, could not parse user event: invalid user id", [
				"user_id" => $userId,
				"payload" => $payload,
			]);

			return null;
		}

		return new UserWebhookPayload($action, $text, $userId, $spaceId);
	}

	/**
	 * Parses workflow events.
	 */
	private function parseWorkflowEvent (string $text, WebhookAction $action, string $spaceId, array $payload) : ?WorkflowStageWebhookPayload
	{
		$storyId = $payload["story_id"] ?? null;
		$workflowName = $payload["workflow_name"] ?? null;
		$workflowStageName = $payload["workflow_stage_name"] ?? null;

		if (!\is_int($storyId) || !\is_string($workflowName) || !\is_string($workflowStageName))
		{
			$this->logger->error("Storyblok Webhook, could not parse workflow event: invalid data", [
				"story_id" => $storyId,
				"workflow_name" => $workflowName,
				"workflow_stage_name" => $workflowStageName,
				"payload" => $payload,
			]);

			return null;
		}

		return new WorkflowStageWebhookPayload(
			$action,
			$text,
			$storyId,
			$workflowName,
			$workflowStageName,
			$spaceId,
		);
	}

	/**
	 * Parses the pipeline event
	 */
	private function parsePipelineEvent (string $text, WebhookAction $action, string $spaceId, array $payload) : ?PipelineWebhookPayload
	{
		$branchId = $payload["branch_id"] ?? null;

		if (!\is_int($branchId))
		{
			$this->logger->error("Storyblok Webhook, could not parse pipeline event: invalid branch id", [
				"branch_id" => $branchId,
				"payload" => $payload,
			]);

			return null;
		}

		return new PipelineWebhookPayload($action, $text, $branchId, $spaceId);
	}

	/**
	 * Parses release events.
	 */
	private function parseReleaseAction (string $text, WebhookAction $action, string $spaceId, array $payload) : ?ReleaseWebhookPayload
	{
		$releaseId = $payload["release_id"] ?? null;

		if (!\is_int($releaseId))
		{
			$this->logger->error("Storyblok Webhook, could not parse release event: invalid release id", [
				"release_id" => $releaseId,
				"payload" => $payload,
			]);

			return null;
		}

		return new ReleaseWebhookPayload($action, $text, $releaseId, $spaceId);
	}
}
