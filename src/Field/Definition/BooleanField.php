<?php declare(strict_types=1);

namespace Torr\Storyblok\Field\Definition;

use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Type;
use Torr\Storyblok\Context\ComponentContext;
use Torr\Storyblok\Field\FieldType;
use Torr\Storyblok\Visitor\DataVisitorInterface;

/**
 * Checkbox field type
 *
 * Can't use `no_translate` option, as it is always enabled.
 */
final class BooleanField extends AbstractField
{
	private readonly bool $inlineLabel;

	/**
	 * @inheritDoc
	 *
	 * @param bool|string|null $inlineLabel Whether to display the label of the field next to the toggle.
	 *                                      Passing a string or null is deprecated.
	 */
	public function __construct (
		string $label,
		private readonly bool $defaultValue = false,
		bool|string|null $inlineLabel = false,
	)
	{
		parent::__construct($label, $defaultValue);

		/** @todo remove in 6.x: only accept bool as $inlineLabel and promote the property again */
		if (!\is_bool($inlineLabel))
		{
			trigger_deprecation(
				"21torr/storyblok-bundle",
				"5.5.3",
				'Passing a string or null as $inlineLabel to "%s" is deprecated, pass a bool instead. Storyblok always displays the $label of the field.',
				self::class,
			);
			$inlineLabel = null !== $inlineLabel && "" !== $inlineLabel;
		}

		$this->inlineLabel = $inlineLabel;
	}

	/**
	 * @inheritDoc
	 */
	protected function getInternalStoryblokType () : FieldType
	{
		return FieldType::Boolean;
	}

	/**
	 * @inheritDoc
	 */
	protected function toManagementApiData () : array
	{
		return array_replace(
			parent::toManagementApiData(),
			[
				"inline_label" => $this->inlineLabel,
			],
		);
	}

	/**
	 * @inheritDoc
	 */
	public function validateData (ComponentContext $context, array $contentPath, mixed $data, array $fullData) : void
	{
		$context->ensureDataIsValid(
			$contentPath,
			$this,
			$data,
			[
				!$this->allowMissingData && $this->required ? new NotNull() : null,
				new Type("bool"),
			],
		);
	}

	/**
	 * @inheritDoc
	 */
	public function transformData (
		mixed $data,
		ComponentContext $context,
		array $fullData,
		?DataVisitorInterface $dataVisitor = null,
	) : bool
	{
		$data ??= $this->defaultValue;

		\assert(\is_bool($data));

		$dataVisitor?->onDataVisit($this, $data);

		return $data;
	}
}
