<?php
/**
 * What a visit may add to the numbers: which visitors count, which site they came from and how long they stayed.
 *
 * @package NHRRob\PostInsights
 */

namespace NHRRob\PostInsights;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Visit Class
 *
 * Nothing here identifies a visitor. No cookie is set, and neither the IP
 * address nor the full address of the referring page is kept.
 */
class Visit {

	/**
	 * The longest stay counted for one page view, in seconds.
	 */
	const MAX_SECONDS = 1800;

	/**
	 * The names people put in `utm_source`, and the site each one means, so a
	 * tagged visit is counted in the same row as one with a referrer.
	 */
	const SOURCES = [
		'linkedin'  => 'linkedin.com',
		'facebook'  => 'facebook.com',
		'instagram' => 'instagram.com',
		'x'         => 'x.com',
		'twitter'   => 'x.com',
		'reddit'    => 'reddit.com',
	];

	/**
	 * Whether a user agent is a crawler, a preview fetcher or a script.
	 *
	 * @param string $agent User agent.
	 * @return bool
	 */
	public static function is_bot( $agent ) {
		$agent = (string) $agent;

		return '' === $agent || 1 === preg_match( '/bot\b|crawl|spider|slurp|preview|fetch|monitor|lighthouse|headless|curl|wget|python|http-client|facebookexternalhit|whatsapp/i', $agent );
	}

	/**
	 * The site a visitor came from, reduced to its host name.
	 *
	 * @param string $referrer Address of the referring page.
	 * @param string $own      This site's host name.
	 * @return string Empty for no referrer, this site itself or an address that is not a web page.
	 */
	public static function host( $referrer, $own ) {
		$parts = wp_parse_url( trim( (string) $referrer ) );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! isset( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), [ 'http', 'https' ], true ) ) {
			return '';
		}

		$host = (string) preg_replace( '/^www\./', '', strtolower( $parts['host'] ) );

		if ( preg_replace( '/^www\./', '', strtolower( (string) $own ) ) === $host || ! preg_match( '/^[a-z0-9.-]{1,191}$/', $host ) ) {
			return '';
		}

		return $host;
	}

	/**
	 * Where a visit came from: the `utm_source` of its address when it has a
	 * usable one, since an app often sends no referrer, else the referrer.
	 *
	 * @param string $source The address's `utm_source`, or empty.
	 * @param string $host   Referring host, or empty.
	 * @return string
	 */
	public static function source( $source, $host ) {
		$source = (string) preg_replace( '/^www\./', '', strtolower( trim( (string) $source ) ) );

		if ( isset( self::SOURCES[ $source ] ) ) {
			return self::SOURCES[ $source ];
		}

		return preg_match( '/^[a-z0-9][a-z0-9._-]{0,49}$/', $source ) ? $source : $host;
	}

	/**
	 * Seconds of a stay as they may be added: whole, not negative and capped.
	 *
	 * @param mixed $seconds Seconds reported by the browser.
	 * @return int
	 */
	public static function seconds( $seconds ) {
		return max( 0, min( self::MAX_SECONDS, (int) $seconds ) );
	}

	/**
	 * Whether views of a post are counted: a published, public post without a password.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function counts( $post_id ) {
		$post = get_post( $post_id );

		$counts = $post && 'publish' === $post->post_status && '' === $post->post_password && is_post_type_viewable( $post->post_type );

		/**
		 * Whether views of a post are counted.
		 *
		 * @param bool $counts  Whether they are.
		 * @param int  $post_id Post ID.
		 */
		return (bool) apply_filters( 'nhrrob_post_insights_counts', $counts, (int) $post_id );
	}
}
