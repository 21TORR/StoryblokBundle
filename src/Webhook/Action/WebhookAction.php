<?php declare(strict_types=1);

namespace Torr\Storyblok\Webhook\Action;

enum WebhookAction
{
	// Asset
	case AssetCreated;
	case AssetDeleted;
	case AssetReplaced;
	case AssetRestored;

	// Datasource
	case DatasourceEntryUpdated;
	case DatasourceEntryDeleted;

	// Discussion
	case DiscussionCreated;
	case DiscussionResolved;
	case DiscussionCommentCreated;
	case DiscussionCommentDeleted;
	case DiscussionCommentUpdated;

	// Experiments
	case ExperimentCreated;
	case ExperimentStarted;
	case ExperimentResumed;
	case ExperimentPaused;
	case ExperimentCompleted;
	case ExperimentWinnerSelected;
	case ExperimentDeleted;

	// Pipelines
	case PipelineDeployed;

	// Releases
	case ReleaseMerged;

	// Story
	case StoryDeleted;
	case StoryMoved;
	case StoryPublished;
	case StoryUnpublished;

	// Tasks
	case TaskExecution;

	// User
	case UserAdded;
	case UserRolesUpdated;
	case UserRemoved;

	// Workflow
	case WorkflowStageChanged;
}
