<?php declare(strict_types=1);

namespace Torr\Storyblok\Assets\Url;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @final
 */
readonly class AssetProxyUrlGenerator
{
	private const string HASH_PARAMETER = "_hash";

	/**
	 */
	public function __construct (
		private UrlGeneratorInterface $urlGenerator,
		private StoryblokAssetUrlParser $assetUrlParser,
		#[Autowire(param: "kernel.secret")]
		#[\SensitiveParameter]
		private string $secret,
	) {}

	/**
	 * Rewrites a Storyblok asset URL to a proxied one
	 */
	public function rewriteAssetUrl (string $storyblokUrl) : string
	{
		$parsedAssetUrl = $this->assetUrlParser->parse($storyblokUrl);

		// if it's not a Storyblok asset URL, just return
		if (null === $parsedAssetUrl)
		{
			return $storyblokUrl;
		}

		$url = $this->urlGenerator->generate("storyblok.asset-proxy", [
			"spaceId" => $parsedAssetUrl->spaceId,
			"path" => $parsedAssetUrl->path,
		], UrlGeneratorInterface::ABSOLUTE_URL);

		return \sprintf(
			"%s?%s",
			$url,
			http_build_query([
				self::HASH_PARAMETER => $this->computeHash($url),
			]),
		);
	}

	/**
	 */
	public function verifyProxyUrlRequest (Request $request) : bool
	{
		$hash = $request->query->get(self::HASH_PARAMETER);

		if (!\is_string($hash) || "" === $hash)
		{
			return false;
		}

		// other query parameters are ignored, only the URL without query is signed
		return hash_equals(
			$this->computeHash($request->getUriForPath($request->getPathInfo())),
			strtr(rtrim($hash, "="), ["/" => "_", "+" => "-"]),
		);
	}

	/**
	 * Computes the hash in the same format as Symfony's `UriSigner`, so that previously generated URLs stay valid.
	 *
	 * The `UriSigner` isn't used directly, as it requires an expiration for signing (since Symfony 8.2).
	 * The proxy URLs must not expire though, as they are part of (cached) content.
	 */
	private function computeHash (string $url) : string
	{
		return strtr(
			rtrim(base64_encode(hash_hmac("sha256", $url, $this->secret, true)), "="),
			["/" => "_", "+" => "-"],
		);
	}
}
