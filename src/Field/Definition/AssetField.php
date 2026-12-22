<?php declare(strict_types=1);

namespace Torr\Storyblok\Field\Definition;

use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\IdenticalTo;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Type;
use Torr\Storyblok\Context\ComponentContext;
use Torr\Storyblok\Field\Asset\AssetFileType;
use Torr\Storyblok\Field\Data\AssetData;
use Torr\Storyblok\Field\FieldType;
use Torr\Storyblok\Visitor\DataVisitorInterface;

/**
 * Can't use `no_translate` option, as it is always disabled.
 *
 * @phpstan-type RawAssetData array{id: int|null, alt: string|null, name: string, focus: string|null, title: string|null, filename: string|null, copyright: string|null, fieldtype: string, is_external_url: bool}
 */
final class AssetField extends AbstractField
{
	public const array ALL_FILE_TYPES = [];

	/**
	 * @inheritDoc
	 */
	public function __construct (
		string $label,
		/**
		 * The allowed file types. Empty array allows all file types.
		 *
		 * @var AssetFileType[]
		 */
		private readonly array $fileTypes = self::ALL_FILE_TYPES,
		private readonly bool $allowMultiple = false,
		private readonly bool $allowExternalUrl = false,
		mixed $defaultValue = null,
		/**
		 * The description is the text that can be entered at the usage of the field.
		 * This flag controls whether the description should be used as alt text, if set.
		 */
		private readonly bool $useDescriptionAsAlt = true,
		/**
		 * The id of the asset folder, that is initially opened in the asset browser.
		 * This is only the default folder, assets from other folders can still be selected.
		 */
		private readonly ?int $defaultAssetFolderId = null,
	)
	{
		parent::__construct($label, $defaultValue);
	}

	/**
	 * @inheritDoc
	 */
	protected function getInternalStoryblokType () : FieldType
	{
		return $this->allowMultiple
			? FieldType::MultiAsset
			: FieldType::Asset;
	}

	/**
	 * @inheritDoc
	 */
	protected function toManagementApiData () : array
	{
		return array_replace(
			parent::toManagementApiData(),
			[
				"allow_external_url" => $this->allowExternalUrl,
				"filetypes" => array_map(
					static fn (AssetFileType $fileType) => $fileType->value,
					$this->fileTypes,
				),
				...array_filter([
					"asset_folder_id" => $this->defaultAssetFolderId,
				], static fn ($value) => null !== $value),
			],
		);
	}

	/**
	 * @inheritDoc
	 */
	public function validateData (ComponentContext $context, array $contentPath, mixed $data, array $fullData) : void
	{
		$idConstraints = [
			new Type("int"),
		];
		$fileNameConstraints = [
			new Type("string"),
		];
		$isExternalUrlConstraints = [
			new Type("bool"),
		];

		if (!$this->allowMissingData && $this->required)
		{
			$idConstraints[] = new NotNull();
			$fileNameConstraints[] = new NotNull();
			$isExternalUrlConstraints[] = new NotNull();
		}

		$constraints = [
			!$this->allowMissingData && $this->required ? new NotNull() : null,
			new Type("array"),
			// required fields
			new Collection(
				fields: [
					"id" => $idConstraints,
					"filename" => $fileNameConstraints,
					"fieldtype" => [
						new NotNull(),
						new IdenticalTo("asset"),
					],
				],
				allowExtraFields: true,
				allowMissingFields: false,
			),
			// optional fields
			new Collection(
				fields: [
					"alt" => [
						new Type("string"),
					],
					"name" => [
						new Type("string"),
					],
					"focus" => [
						new Type("string"),
					],
					"title" => [
						new Type("string"),
					],
					"source" => [
						new Type("string"),
					],
					"copyright" => [
						new Type("string"),
					],
					"is_external_url" => $isExternalUrlConstraints,
				],
				allowExtraFields: true,
				allowMissingFields: true,
			),
		];

		if ($this->allowMultiple)
		{
			$constraints = [
				!$this->allowMissingData && $this->required ? new NotNull() : null,
				new Type("array"),
				new All(
					constraints: array_filter($constraints),
				),
			];
		}

		$context->ensureDataIsValid(
			$contentPath,
			$this,
			$data,
			$constraints,
		);
	}

	/**
	 * @param RawAssetData|RawAssetData[]|null $data
	 *
	 * @inheritDoc
	 *
	 * @return AssetData|AssetData[]|null
	 */
	public function transformData (
		mixed $data,
		ComponentContext $context,
		array $fullData,
		?DataVisitorInterface $dataVisitor = null,
	) : AssetData|array|null
	{
		\assert(null === $data || \is_array($data));

		if (null === $data)
		{
			$dataVisitor?->onDataVisit($this, $data);

			return null;
		}

		if ($this->allowMultiple)
		{
			$result = [];

			/** @var RawAssetData $assetDataItem */
			foreach ($data as $assetDataItem)
			{
				$transformed = $this->transformAssetData($assetDataItem, $context);

				if (null !== $transformed)
				{
					$result[] = $transformed;
				}
			}
		}
		else
		{
			/** @var RawAssetData $data */
			$result = $this->transformAssetData($data, $context);
		}

		$dataVisitor?->onDataVisit($this, $result);

		return $result;
	}

	/**
	 * @param RawAssetData|null $data
	 */
	private function transformAssetData (mixed $data, ComponentContext $context) : ?AssetData
	{
		\assert(null === $data || \is_array($data));

		if (!\is_array($data))
		{
			return null;
		}

		$assetUrl = (string) ($data["filename"] ?? "");

		if ("" === $assetUrl)
		{
			return null;
		}

		[$width, $height] = $context->extractImageDimensions($assetUrl);

		return new AssetData(
			url: $assetUrl,
			id: $data["id"],
			alt: $context->normalizeOptionalString($data["alt"] ?? null),
			name: $context->normalizeOptionalString($data["name"] ?? null),
			focus: $context->normalizeOptionalString($data["focus"] ?? null),
			title: $context->normalizeOptionalString($data["title"] ?? null),
			source: $context->normalizeOptionalString($data["source"] ?? null),
			copyright: $context->normalizeOptionalString($data["copyright"] ?? null),
			isExternal: $data["is_external_url"] ?? false,
			width: $width,
			height: $height,
			useDescriptionAsAlt: $this->useDescriptionAsAlt,
		);
	}
}
