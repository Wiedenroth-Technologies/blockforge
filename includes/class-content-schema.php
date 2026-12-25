<?php
/**
 * JSON-LD for organization, FAQ accordions, and team members.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Content_Schema
 */
class BlockForge_Content_Schema {

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'wp_footer', array( $this, 'print_graph' ), 20 );
	}

	/**
	 * Print a single JSON-LD graph when there is something to say.
	 */
	public function print_graph(): void {
		if ( is_admin() || wp_doing_ajax() || is_feed() ) {
			return;
		}

		if ( ! BlockForge_Options::content_enabled( 'schema' ) ) {
			return;
		}

		$graph = array( $this->organization() );

		if ( is_singular() ) {
			$post = get_post();
			// Never expose FAQ answers or Person PII from password-protected posts.
			if ( $post instanceof WP_Post && ! post_password_required( $post ) ) {
				$blocks = parse_blocks( (string) $post->post_content );
				$faq    = $this->faq_page( $post, $blocks );
				if ( array() !== $faq ) {
					$graph[] = $faq;
				}

				foreach ( $this->people( $blocks ) as $person ) {
					$graph[] = $person;
				}
			}
		}

		// Plugins Team: wp_json_encode() without JSON_UNESCAPED_* flags.
		$json = wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			)
		);

		if ( ! is_string( $json ) || '' === $json ) {
			return;
		}

		// JSON-LD must remain valid JSON (esc_html would break quotes). wp_json_encode() already escapes.
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD from wp_json_encode().
	}

	/**
	 * Site organization node.
	 *
	 * @return array<string, mixed>
	 */
	private function organization(): array {
		$node = array(
			'@type' => 'Organization',
			'@id'   => home_url( '/#organization' ),
			'name'  => wp_strip_all_tags( get_bloginfo( 'name' ) ),
			'url'   => home_url( '/' ),
		);

		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( $logo_id > 0 ) {
			$url = wp_get_attachment_image_url( $logo_id, 'full' );
			if ( is_string( $url ) && '' !== $url ) {
				$node['logo'] = $url;
			}
		}

		return $node;
	}

	/**
	 * FAQPage from BlockForge accordion items.
	 *
	 * @param WP_Post              $post   Current post.
	 * @param array<int, mixed>    $blocks Parsed blocks.
	 * @return array<string, mixed>
	 */
	private function faq_page( WP_Post $post, array $blocks ): array {
		$questions = $this->collect_faq( $blocks );
		if ( array() === $questions ) {
			return array();
		}

		$entities = array();
		foreach ( $questions as $item ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $item['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $item['a'],
				),
			);
		}

		return array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink( $post ) . '#faq',
			'url'        => get_permalink( $post ),
			'name'       => wp_strip_all_tags( get_the_title( $post ) ),
			'isPartOf'   => array( '@id' => home_url( '/#organization' ) ),
			'mainEntity' => $entities,
		);
	}

	/**
	 * @param array<int, mixed> $blocks Parsed blocks.
	 * @return array<int, array{q:string,a:string}>
	 */
	private function collect_faq( array $blocks ): array {
		$out = array();

		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$name   = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
			$inner  = isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
			$attrs  = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

			if ( 'wt/accordion-item' === $name ) {
				$question = trim( wp_strip_all_tags( (string) ( $attrs['title'] ?? '' ) ) );
				$answer   = '';
				foreach ( $inner as $child ) {
					if ( is_array( $child ) ) {
						$answer .= render_block( $child );
					}
				}
				$answer = trim( wp_strip_all_tags( $answer ) );
				if ( '' !== $question && '' !== $answer ) {
					$out[] = array(
						'q' => $question,
						'a' => $answer,
					);
				}
			}

			if ( array() !== $inner ) {
				$out = array_merge( $out, $this->collect_faq( $inner ) );
			}
		}

		return $out;
	}

	/**
	 * Person nodes from team-member blocks.
	 *
	 * @param array<int, mixed> $blocks Parsed blocks.
	 * @return array<int, array<string, mixed>>
	 */
	private function people( array $blocks ): array {
		$out = array();

		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$name  = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
			$inner = isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
			$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

			if ( 'wt/team-member' === $name ) {
				$person = $this->person_from_attrs( $attrs );
				if ( array() !== $person ) {
					$out[] = $person;
				}
			}

			if ( array() !== $inner ) {
				$out = array_merge( $out, $this->people( $inner ) );
			}
		}

		return $out;
	}

	/**
	 * @param array<string, mixed> $attrs Block attributes.
	 * @return array<string, mixed>
	 */
	private function person_from_attrs( array $attrs ): array {
		$name = trim( wp_strip_all_tags( (string) ( $attrs['name'] ?? '' ) ) );
		if ( '' === $name ) {
			return array();
		}

		$node = array(
			'@type'       => 'Person',
			'name'        => $name,
			'worksFor'    => array( '@id' => home_url( '/#organization' ) ),
		);

		$role = trim( wp_strip_all_tags( (string) ( $attrs['role'] ?? '' ) ) );
		if ( '' !== $role ) {
			$node['jobTitle'] = $role;
		}

		$emails = array();
		$raw    = trim( (string) ( $attrs['email'] ?? '' ) );
		if ( '' !== $raw ) {
			$parts = preg_split( '/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY );
			$parts = is_array( $parts ) ? $parts : array();
			foreach ( $parts as $part ) {
				$addr = sanitize_email( preg_replace( '/^mailto:/i', '', (string) $part ) ?: '' );
				if ( is_email( $addr ) ) {
					$emails[] = $addr;
				}
			}
		}
		if ( array() !== $emails ) {
			$node['email'] = 1 === count( $emails ) ? $emails[0] : $emails;
		}

		$phone = trim( wp_strip_all_tags( (string) ( $attrs['phone'] ?? '' ) ) );
		if ( '' !== $phone ) {
			$node['telephone'] = $phone;
		}

		$image_urls = array();
		$raw_images = isset( $attrs['images'] ) && is_array( $attrs['images'] ) ? $attrs['images'] : array();
		foreach ( $raw_images as $item ) {
			if ( ! is_array( $item ) || count( $image_urls ) >= 3 ) {
				continue;
			}
			$url = esc_url_raw( (string) ( $item['url'] ?? '' ) );
			if ( '' !== $url ) {
				$image_urls[] = $url;
			}
		}
		if ( array() === $image_urls ) {
			$legacy = esc_url_raw( (string) ( $attrs['imageUrl'] ?? '' ) );
			if ( '' !== $legacy ) {
				$image_urls[] = $legacy;
			}
		}
		if ( array() !== $image_urls ) {
			$node['image'] = 1 === count( $image_urls ) ? $image_urls[0] : $image_urls;
		}

		$profile = esc_url_raw( (string) ( $attrs['profileUrl'] ?? '' ) );
		if ( '' !== $profile ) {
			$node['url'] = $profile;
		}

		return $node;
	}
}
