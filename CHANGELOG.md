5.6.0
=====

* (feature) Add `$defaultAssetFolderId` to `AssetField`, to define the folder that is initially opened in the asset browser.
* (feature) Add the missing toolbar options to `RichTextStyling`: text alignment, text direction, background and cell color, import / export and the AI actions.
* (bug) Transform links inside of tables in rich text fields.


5.5.3
=====

* (bug) Send `inline_label` of `BooleanField` as boolean, as expected by Storyblok. Components with a `BooleanField` show up as changed in the next sync.
* (bug) Allow hex colors with letters as icon background color in `ComponentDefinition`.
* (deprecation) Deprecate passing a string or `null` as `$inlineLabel` to `BooleanField`, pass a boolean instead.


5.5.2
=====

* (improvement) Update webhook payloads to match the current Storyblok schema. [Storyblok webhook documentation](https://www.storyblok.com/docs/concepts/webhooks#webhook-triggers-and-example-payloads)
    * Story events require `story_uuid`, and move events also require `old_full_slug`.
    * Add support for discussion, experiment, and task events, plus datasource entry deletions and dimension-specific updates.
    * Expose `spaceId` as a string on every webhook payload.


5.5.1
=====

* (improvement) `CachedStoryblokContentFetcher::fetchStories()` only fetches stories of exactly the given story type by default, filtered by the Storyblok API.
    * Pass `storyTypeIsExact: false` to fetch all stories that are an instance of the given class or interface, like before.
    * The `$type` parameter of `fetchStories()` and `fetchSingleStory()` is renamed to `$storyType`.


5.5.0
=====

* (feature) Add `CachedStoryblokContentFetcher`, that caches fetched stories for the current request and reuses already fetched stories when fetching a single story by uuid or full slug.
    * It logs an error if more single stories than the configured limit (default: 10, max: 20) are requested from the API in a single request.


5.4.4
=====

* (bug) Fix column order in the component library table of `storyblok:debug`, so that the usage is shown in the "Usage" column.
* (bug) Fix wrong check for unknown components in Storyblok.


5.4.3
=====

* (bug) Also discover components that are nested in rich text fields.
* (bug) Don't fail `storyblok:debug` if the asset proxy storage directory doesn't exist.


5.4.2
=====

* (improvement) Omit the `_bloks` key in the transformed rich text data if it contains no bloks, as an empty map would be encoded as `[]` in JSON.
* (bug) Fix error when listing the component keys of a Storyblok space without components.


5.4.1
=====

* (bug) Fail the app deploy hook if syncing the definitions of an adapter fails.


5.4.0
=====

* (feature) Cache published Content API responses per cache version in the `cache.storyblok.content_api` cache pool. Draft and error responses are never cached.
* (improvement) Sign asset proxy URLs with an expiration of one year, as signing without expiration is deprecated since Symfony 8.2. URLs without expiration stay valid.
* (feature) Add app validator that checks that the routing of this bundle is loaded.
* (improvement) Index components and adapters via the tag attribute `key` instead of the deprecated `defaultIndexMethod`. An explicitly set `key` tag attribute or `#[AsTaggedItem]` index must match `getKey()`.
* (improvement) Require `21torr/bundle-helpers` 2.4+.


5.3.6
=====

* (improvement) Make `$locator` and `$logger` accessible in the Storyblok adapter.


5.3.5
=====

* (bug) Update `ueberdosis/tiptap-php` to v2.2 to fix CVE-2026-47110.


5.3.4
=====

* (bug) Allow negative `minValue` in `NumberField` and validate the configured range at hydration time.


5.3.3
=====

* (improvement) Add `id` and `uuid` to `FolderData`.


5.3.2
=====

* (bug) Fix floating point rounding issues in `NumberField`'s step validation.
* (bug) Explicitly reject `steps <= 0` in `NumberField` instead of causing a division by zero.


5.3.1
=====

* (bug) Normalize default values of number fields.


5.3.0
=====

* (improvement) Require PHP 8.5+ and Symfony 8.0+
* (feature) Integrate definitions sync into app deploy hooks.


5.2.9
=====

* (bug) Parse `DateTimeField`s as UTC date. 


5.2.8
=====

* (bug) Trim trailing slashes from story slug.


5.2.7
=====

* (improvement) Explicitly pass the `cv` when fetching single stories to avoid the redirect.
* (internal) Add tests for management API data.


5.2.6
=====

* (bug) Fix missing reset of `ContentApi` and `StoryblokIdSlugMapper`.


5.2.5
=====

* (bug) Fix asset metadata structure when translating stories.
* (deprecation) Deprecate passing json string to `ManagementApi::updateStory()`.


5.2.4
=====

* (improvement) Pass `fullData` in all link variants.


5.2.3
=====

* (improvement) Allow setting `allowLinksOpeningInNewWindow` in `RichTextField`s. 


5.2.2
=====

* (bug) Respect `allowMissingData` in `ChoiceField` validation for single-select and multi-select fields.


5.2.1
=====

* (improvement) Add more settings for `RichTextField`.


5.2.0
=====

* (feature) Add `ContentApi::fetchFoldersInPath()`, using a faster content api endpoint.
* (feature) Add `ContentApi::fetchFolderTitleMap()`, using a faster content api endpoint.
* (deprecation) Deprecate `ManagementApi::fetchFoldersInPath()` in favor of `ContentApi::fetchFoldersInPath()`.
* (deprecation) Deprecate `ManagementApi::fetchFolderTitleMap()` in favor of `ContentApi::fetchFolderTitleMap()`.
* (improvement) Add `allow_target_blank` and `allow_custom_attributes` settings to `LinkField`.
* (improvement) Add `allow_multiline` setting to `MarkdownField`.
* (improvement) Add `inline_label` setting to `BooleanField`.
* (improvement) Add management API data tests for all field types.
* (feature) Extract Storyblok asset URL parsing for `AssetProxyUrlGenerator` into a dedicated parser service with DTO.


5.1.4
=====

* (bug) Fix invalid pagination handling `ManagementApi::sendPaginatedRequest()`.


5.1.3
=====

* (improvement) Add `useDescriptionAsAlt` setting in `AssetField`.


5.1.2
=====

* (bug) Consistently use `string`s for IDs from Storyblok.


5.1.1
=====

* (bug) Use the adapter key as the webhook token, not the space id.
* (improvement) Add app validator to check that adapter keys are valid "snail"s.


5.1.0
=====

* (improvement) Open up `ManagementApi::sendRequest()` to be public.
* (feature) Add `StoryblokDefinitionsSyncedEvent`.


5.0.0
=====

* (bc) The Storyblok webhook URL has changed, it now contains the storyblok adapter key.
* (bc) Remove global bundle config.
* (bc) Remove global `ContentApi` and `ManagementApi` services, as well as some others.
* (bug) Always sort query parameters when sending content API requests.
* (feature) Add `ManagementApi::fetchAllAssets()`.
* (improvement) Add all relevant getters for `AssetData`.
* (feature) Add first support for private assets in the asset proxy.


3.21.3
======

* (bug) Properly support '0' in `decimals` and `minValue` option for `NumberField`


3.21.2
======

* (improvement) Support new config options `minValue`, `maxValue`, `decimals` and `steps` for `NumberField`s.


3.21.1
======

* (improvement) Fix deprecation in `Choice` asserts.


3.21.0
======

* (feature) Use new differ for rendering the component changes.


3.20.2
======

* (improvement) Fix deprecation in `Choice` asserts and rate limiter.
* (improvement) Bump required packages.


3.20.1
======

* (improvement) Add more getters for `AssetData`.


3.20.0
======

* (feature) Add management API method to update an asset.
* (feature) Add management API asset folder fetcher.


3.19.4
======

* (improvement) Make URI signer more lenient by ignoring all other query parameters in the asset proxy.


3.19.3
======

* (bug) Remove URL check for Storyblok asset proxy, as Storyblok has changed their URL structure.


3.19.2
======

* (bug) Send strings instead of integers to Storyblok for ChoiceField minimum and maximum option settings


3.19.1
======

* (improvement) Add support for richtext table toolbar options
* (bug) Fix handling of "empty" (= structure is there, but filename is empty) assets from Storyblok.


3.19.0
======

* (feature) Add story import/export infrastructure with integration as translation library
* (improvement) Update `ComponentIcon` with new `::ADD` icon.
* (improvement) Handle empty space ids in env vars better.


3.18.0
======

* (feature) Add function to get `first published at` date.
* (improvement) Allow `sebastian/diff` v6 + v7.
* (improvement) Require PHP 8.4+.
* (improvement) Improve type definitions.
* (internal) Update CI.


3.17.2
======

* (improvement) Ignore key `metadata` when diffing the component definitions.


3.17.1
======

* (improvement) Improve type declarations.
* (improvement) Allow trailing slashes in webhook URL to not affect verification process.
* (improvement) Ignore more keys when diffing the component definitions.
* (improvement) Decrease memory consumption in debug mode.


3.17.0
======

* (feature) Support `description` in components.
* (improvement) Improve diff header description.
* (bug) Properly HTML-encode the preview template of components.


3.16.1
======

* (bug) Fix invalid directory name.


3.16.0
======

* (feature) Add `AssetProxyUrlGenerator` to rewrite asset URLs.
* (feature) Sign asset proxy URLs for more secure proxying.



3.15.0
======

* (feature) Add integration for app validation from the hosting bundle.
* (improvement) Bump dependencies.
* (feature) Integrate Symfony webhooks and add global `storyblok` webhook.
* (feature) Parse all supported types of webhooks and dispatch them as events.
* (feature) Add automatic asset proxy.
* (feature) Add ability to clear asset storage via CLI via `storyblok:assets:clear-proxy-storage`.
* (improvement) Add asset proxy stats to debug command.
* (feature) Automatically integrate into Storyblok webhooks to clear the image proxy storage.


3.14.3
======

* (improvement) Allow `21torr/hosting` v4.


3.14.2
======

* (improvement) Widen support for tags in TipTaps HTML to rich text transformer


3.14.1
======

* (bug) Don't crash hard when RichText Links don't contain optional properties.


3.14.0
======

* (feature) Add `ManagementApi::exportTranslationsXmlFile()` and `::importTranslationsXmlFile()`.


3.13.1
======

* (improvement) Make `StoryblokIdSlugMapper` mock-able.


3.13.0
======

* (improvement) Detect space id / content token mismatch and automatically abort all further requests.
* (feature) Add `storyblok:debug` command.
* (deprecation) Deprecate `storyblok:components:overview` command, use `storyblok:debug` instead.


3.12.1
======

* (improvement) Allow `21torr/hosting` v3.
* (improvement) Require Symfony 7.
* (improvement) Remove useless type parameter in `AbstractComponent`.
* (improvement) Improve type definitions.
* (internal) Update CI.


3.12.0
======

* (feature) Add support for rendering a `StoryChoice`'s entry appearance as Link or Card (argument: `$displayAsCard`).
* (feature) Add support for using modal / advanced search when selecting a `StoryChoice` (argument: `allowAdvancedSearch`) instead of a dropdown.


3.11.1
======

* (improvement) Ignore even more key when diffing.


3.11.0
======

* (feature) Add fetching links in `ContentApi`.
* (improvement) Use in `StoryblokIdSlugMapper` the links data from Storyblok instead of stories.


3.10.2
======

* (improvement) Allow Symfony 7.
* (improvement) Require PHP 8.3+.


3.10.1
======

* (improvement) Add `StoryblokBackendUrlGenerator::generateStoryEditUrlById()`.
* (improvement) Simplify diff generation.
* (improvement) Don't sync structure to Storyblok if not in prod.
* (improvement) Add new RichTextStyling option `RichTextStyling::UnsetFormatting`.
* (improvement) Add support for transforming HardBreak, CodeBlock, HorizontalRule and Emoji in `RichTextTransformer`.


3.10.0
======

* (feature) Add option `automaticallyTransformNonRichTextContent` to `RichTextField` to allow string as data from Storyblok and transform it to rich text data.


3.9.3
=====

* (bug) Use configurable `locale_level` to get the correct locale in `StoryMetaData::getAlternateLanguages()`.


3.9.2
=====

* (improvement) Also support older versions of `sebastian/diff`.


3.9.1
=====

* (improvement) Make types in `StoryLinkData` more strict.
* (improvement) Transform empty links in `LinkField` directly to `null`.
* (improvement) Pass `fullData` in `StoryLinkData`.


3.9.0
=====

* (feature) Show diff before syncing component definitions.
* (feature) Only sync components that actually have a change.


3.8.1
=====

* (bug) Fix sync of preview fields - Storyblok changed the way they are defined.


3.8.0
=====

* (internal) Add generic `ManagementApi::sendRequest()` to unify call structures.
* (internal) Reuse existing folder API calls in management API to not duplicate requests anymore.
* (feature) Add `ManagementApi::syncDatasourceEntries()`.
* (improvement) Require PHP 8.2+.


3.7.1
=====

* (bug) Fix invalid service excludes.


3.7.0
=====

* (feature) Add `HtmlToRichTextTransformer` to transform HTML to rich text.


3.6.0
=====

* (feature) Add option to exclude/include certain fields into the translation export.


3.5.1
=====

* (bug) Add missing validation and transformation for `AssetField` if multiple assets are allowed (allowMultiple = true).


3.5.0
=====

* (feature) Add configurable `locale_level` to better support different Storyblok directory layouts.


3.4.0
=====

* (feature) Add support for fetching `DatasourceEntry`s via `ContentApi`.


3.3.0
=====

* (feature) Extract parsing of `_editable` data into `PreviewDataParser`.
* (internal) Expose `_editable` data via `StoryMetaData::getPreviewData()`.
* (feature) Add `ComponentPreviewData` helper to easily render component meta and preview data.
* (improvement) Add support for setting minimum and maximum count of selected `ChoiceField` options.
* (bug) Add missing `symfony/lock` dependency.
* (improvement) Sort components alphabetically when syncing/validating.


3.2.2
=====

* (improvement) Add helper `ReleaseVersion::createFromPreviewFlag()`.
* (feature) Add `ComponentDataVisitorInterface` to also be able to visit components.


3.2.1
=====

*   (bug) Fix wrong namespace import of `ValidationFailedException` being used.


3.2.0
=====

*   (feature) Add support for `TableField`.


3.1.0
=====

* (feature) Add new command `storyblok:definitions:validate` to validate whether the components can be normalized.


3.0.3
=====

* (bug) Normalize enums in `tags` parameter in `ComponentManager::getComponentKeysForTags()`.
* (improvement) Properly log message about invalid component keys.


3.0.2
=====

* (improvement) Revert to previous rate limit wait time.


3.0.1
=====

* (improvement) Increase retry wait time for management API rate limiting.


3.0.0
=====

* (improvement) Ignore unknown bloks in `BloksField`.
* (feature) Add `ComponentFilter` for fields to use for simpler component filtering.
* (bc) Remove `ComponentsWithTags`, as it is replaced with `ComponentFilter`.
* (bc) Remove ability to filter by component groups.
* (improvement) Add internal `LocaleHelper` to unify locale detection.
* (feature) Add `StoryMetaData::getTranslatedDocumentsMapping()` to fetch the required data to map hreflangs.
* (deprecation) Deprecate `AbstractField::enablePreview()` in favor of `AbstractField::useAsAdminDisplayName()`.
* (improvement) Improve error reporting of choices values.
* (improvement) Use retryable HTTP clients to avoid rate limit issues. 


3.0.0-beta.5
============

* (bug) Add missing type in assert.


3.0.0-beta.4
============

* (improvement) Ignore unknown components.
* (improvement) Ignore never saved stories.


3.0.0-beta.3
============

* (feature) Add generic `RichTextTransformer`.
* (bug) Add `LinkMarksRichTextTransformer` and replace custom implementation, to cover more cases.


3.0.0-beta.2
============

* (improvement) Add a service that can bulk-transform id/uuids to full slugs.
* (bc) Only pass the `id` in `StoryLinkData` and `RichTextStoryLinkData` to improve performance of fetching Storyblok data.


3.0.0-beta.1
============

* (improvement) Allow returning enums in `AbstractComponent::getTags()`.
* (bug) Resolve inline `*LinkData` from within a `RichTextField` to their correct destination.


3.0.0-beta.0
============

* (improvement) Show space info when syncing definitions.
* (feature) Add dry-run mode for component sync.
* (bc) Enable dry run mode by default.
* (bug) Fix `full_slug` link field, by fetching it fresh from the API. 
* (feature) Add possibility to load info about the current space. 

 
2.6.2
=====

* (improvement) Add new `RichTextStyling` options.


2.6.1
=====

* (improvement) Also pass `uid` in `ComponentData`.


2.6.0
=====

* (bug) Fix invalid type definition.
* (feature) Transform data of embedded blocks in RTE fields.


2.5.2
=====

* (improvement) Allow value-objects to be returned from `CompositeField::transformData()`.


2.5.1
=====

* (bug) Fix empty check in `RichTextField`.


2.5.0
=====

* (feature) Add console command `storyblok:components:overview`.


2.4.2
=====

* (bug) Fix data validation in `StaticChoices`.


2.4.1
=====

* (bug) Fix calculation of total number of pages of Storyblok API result.


2.4.0
=====

* (feature) Add automatic pagination support in the content API.
* (feature) Add automatic retry for the storyblok API.
* (bug) Fix validation for empty `BloksField`s.


2.3.0
=====

* (feature) Extract image dimensions from Storyblok URLs into `AssetData` and `AssetLinkData`.


2.2.0
=====

* (feature) Add `FolderData` + `ManagementApi::fetchFoldersInPath()`.


2.1.1
=====

* (improvement) Use `StoryInterface` instead of `Story` as parameter type in methods.


2.1.0
=====

* (improvement) Always sort Stories by their internal `position` field.
* (feature) Expose internal `position` via `StoryMetaData::getPosition()`.


2.0.1
=====

* (improvement) Improve exception message for better tracing/debugging when hydration of a `Story` fails due to invalid data.


2.0.0
=====

* (improvement) Add `StoryInterface`. 
* (bc) Use `fullSlug` in `StoryLinkData`. 
* (bc) Add better support for multiple story references via `StoryReferenceList`.


1.5.0
=====

* (feature) Add management API method, to fetch the section title maps.


1.4.6
=====

* (bug) Send correct key in order to set RegExp validation for Fields.


1.4.5
=====

* (improvement) Try to use `cv` in the API client and remove the local rate limiter.


1.4.4
=====

* (improvement) Add full slug as label to top-level components' validation path.


1.4.3
=====

* (improvement) Revert adjustments from 1.4.2 to keep the codebase simpler.


1.4.2
=====

* (improvement) Pass the component definition in `ComponentData`.


1.4.1
=====

* (improvement) Add getter for story slug segments.


1.4.0
=====

* (bug) Fix RateLimiter configuration for Storyblok's Content API to hopefully not exceed their rate limit.
* (improvement) Prevent automatic API redirect by sorting the query parameters pre-emptively.
* (feature) Add support for fetching different `ReleaseVerion`s in `ContentApi::fetchStories()` and `::fetchAllStories()`.
* (bug) Fix handling of `BooleanField` with `allowMissingData` set to `true`.


1.3.0
=====

* (feature) Add support for fetching a Story directly via their Uuid from the Storyblok Content API. 
* (feature) Add `StoryReferenceData`. 
* (bc) The `StoryChoices` no longer return the Uuid(s) of the referenced Stories. Instead, it returns the `StoryReferenceData` object(s).
* (feature) Add support for specifying a data mode key for the `StoryChoices` instance, which will be passed down to the corresponding `*StoryNormalizer`, which can conditionally return different data based on the mode key.


1.2.1
=====

* (bug) Fix invalid handling of `AbstractGroupingElement` fields.
* (bug) Don't crash when `CompositeField` field data is not present (for `allowMissingData` cases).


1.2.0
=====

* (bug) Fix invalid handling of nested fields.
* (feature) Add `CompositeField` to allow logical grouping of multiple fields.


1.1.1
=====

* (bug) Fix invalid handling of multi-select `ChoiceField`.



1.1.0
=====

* (feature) Add preview info for `ComponentData`.



1.0.0
=====

*   (feature) Initial Release
