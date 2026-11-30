<?php
/**
 * Bidirectional text in visible URLs.
 *
 * @package Ipsum
 * @since Ipsum 1.0
 */

if ( ! function_exists( 'ipsum_isolate_visible_urls' ) ) :
	/**
	 * Keeps the parts of a URL in reading order when the URL is the link text.
	 *
	 * @since Ipsum 1.0
	 *
	 * @param string $content Rendered post content.
	 * @return string Content with directional markup around plain URL labels.
	 */
	function ipsum_isolate_visible_urls( $content ) {
		if ( false === stripos( $content, '<a' ) ) {
			return $content;
		}

		$html         = new WP_HTML_Tag_Processor( $content );
		$replacements = array();

		while ( $html->next_tag( 'A' ) ) {
			if ( null === $html->get_attribute( 'href' ) || null !== $html->get_attribute( 'dir' ) ) {
				continue;
			}

			if ( ! $html->next_token() || '#text' !== $html->get_token_type() ) {
				continue;
			}

			$url = $html->get_modifiable_text();
			if ( ! preg_match( '~\A(?:https?://|www\.|(?:[\p{L}\p{N}-]+\.)+[\p{L}\p{N}-]+(?=/))[^\s<>]+\z~iu', $url ) ) {
				continue;
			}

			// The HTML API escapes inserted text. Expand each marker once the scan is complete.
			$marker = 'ipsum-url-' . wp_generate_uuid4();
			$html->set_modifiable_text( $marker );
			if ( ! $html->next_token() || ! $html->is_tag_closer() || 'A' !== $html->get_tag() ) {
				// Inline markup follows this text, so keep the author's formatting.
				$replacements[ $marker ] = htmlspecialchars( $url, ENT_NOQUOTES, 'UTF-8' );
				continue;
			}

			// A single LTR isolate still reverses two adjacent Persian path segments.
			$parts = preg_split( '~([:/?.#@&=;+\[\]]+)~', $url, -1, PREG_SPLIT_DELIM_CAPTURE );
			$label = '';
			foreach ( $parts as $part ) {
				$text   = esc_html( $part );
				$label .= preg_match( '/[^\x00-\x7f]/', $part ) ? '<bdi>' . $text . '</bdi>' : $text;
			}

			$replacements[ $marker ] = '<bdi dir="ltr">' . $label . '</bdi>';
		}

		return $replacements ? strtr( $html->get_updated_html(), $replacements ) : $content;
	}
endif;
add_filter( 'the_content', 'ipsum_isolate_visible_urls', 12 );
