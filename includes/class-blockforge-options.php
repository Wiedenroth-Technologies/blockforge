<?php
/**
 * Settings helpers for BlockForge.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Options
 */
class BlockForge_Options {

	/**
	 * Block slugs in product order.
	 *
	 * @return array<int, string>
	 */
	public static function block_slugs(): array {
		return array( 'cta-banner', 'hero-banner', 'team-member', 'accordion', 'downloads-list', 'nav-cards', 'page-nav', 'link-cards', 'file-cards', 'latest-posts', 'stats', 'form' );
	}

	/**
	 * Slugs from companion plugins, kept out of the BlockForge package.
	 *
	 * @return array<int, string>
	 */
	public static function extra_block_slugs(): array {
		$slugs = apply_filters( 'blockforge_extra_block_slugs', array() );
		if ( ! is_array( $slugs ) ) {
			return array();
		}

		$own = self::block_slugs();
		$out = array();
		foreach ( $slugs as $slug ) {
			$slug = sanitize_key( (string) $slug );
			if ( '' === $slug || in_array( $slug, $own, true ) || in_array( $slug, $out, true ) ) {
				continue;
			}
			$out[] = $slug;
		}

		return $out;
	}

	/**
	 * Catalog used by admin UI and loader.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function catalog(): array {
		return array(
			'cta-banner'     => array(
				'name'        => 'wt/cta-banner',
				'icon'        => 'megaphone',
				'title'       => __( 'Notice banner', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Prominently highlight important notices, deadlines, or calls to action.', 'wiedenroth-technologies-blockforge' ),
			),
			'hero-banner'    => array(
				'name'        => 'wt/hero-banner',
				'icon'        => 'format-image',
				'title'       => __( 'Hero banner', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Full-width photo banner or announcement with a poster over a gradient.', 'wiedenroth-technologies-blockforge' ),
			),
			'team-member'    => array(
				'name'        => 'wt/team-member',
				'icon'        => 'id',
				'title'       => __( 'Contact person', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Show a person with up to three photos, their role, and contact details.', 'wiedenroth-technologies-blockforge' ),
			),
			'accordion'      => array(
				'name'        => 'wt/accordion',
				'icon'        => 'editor-justify',
				'title'       => __( 'Accordion', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Expandable content, such as frequently asked questions.', 'wiedenroth-technologies-blockforge' ),
			),
			'downloads-list' => array(
				'name'        => 'wt/downloads-list',
				'icon'        => 'download',
				'title'       => __( 'Downloads', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Downloadable files with the type and size in the text. Each file is a separate block that can be sorted.', 'wiedenroth-technologies-blockforge' ),
			),
			'nav-cards'      => array(
				'name'        => 'wt/nav-cards',
				'icon'        => 'grid-view',
				'title'       => __( 'Menu cards', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Links from a WordPress menu displayed as cards with icons. The menu remains editable under Appearance → Menus.', 'wiedenroth-technologies-blockforge' ),
			),
			'page-nav'       => array(
				'name'        => 'wt/page-nav',
				'icon'        => 'menu',
				'title'       => __( 'Page navigation', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Main page and child pages as compact navigation, such as regional meetings.', 'wiedenroth-technologies-blockforge' ),
			),
			'link-cards'     => array(
				'name'        => 'wt/link-cards',
				'icon'        => 'screenoptions',
				'title'       => __( 'Link cards', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Cards with an icon, heading, text, and link. The number of columns can be set in the block.', 'wiedenroth-technologies-blockforge' ),
			),
			'file-cards'     => array(
				'name'        => 'wt/file-cards',
				'icon'        => 'format-gallery',
				'title'       => __( 'File cards', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Files displayed as cards with a cover, open link, and download. Each file is a separate block.', 'wiedenroth-technologies-blockforge' ),
			),
			'latest-posts'   => array(
				'name'        => 'wt/latest-posts',
				'icon'        => 'list-view',
				'title'       => __( 'Latest posts', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Latest posts as Classic cards, Light cards, compact items, or articles.', 'wiedenroth-technologies-blockforge' ),
			),
			'stats'          => array(
				'name'        => 'wt/stats',
				'icon'        => 'chart-bar',
				'title'       => __( 'Statistics', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Clearly display key figures, such as member counts.', 'wiedenroth-technologies-blockforge' ),
			),
			'form'           => array(
				'name'        => 'wt/form',
				'icon'        => 'email-alt',
				'title'       => __( 'Form', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Build forms with custom fields. Messages are sent by email.', 'wiedenroth-technologies-blockforge' ),
			),
		);
	}

	/**
	 * Default enabled map – all blocks on.
	 *
	 * @return array<string, bool>
	 */
	public static function default_enabled_blocks(): array {
		$defaults = array();
		foreach ( self::block_slugs() as $slug ) {
			$defaults[ $slug ] = true;
		}
		foreach ( self::extra_block_slugs() as $slug ) {
			$defaults[ $slug ] = true;
		}
		return $defaults;
	}

	/**
	 * Seed options on activation.
	 */
	public static function seed_defaults(): void {
		if ( false === get_option( BLOCKFORGE_OPTION_BLOCKS, false ) ) {
			add_option( BLOCKFORGE_OPTION_BLOCKS, self::default_enabled_blocks() );
		}
		if ( false === get_option( BLOCKFORGE_OPTION_HIDDEN_CORE, false ) ) {
			add_option( BLOCKFORGE_OPTION_HIDDEN_CORE, array() );
		}
		if ( false === get_option( BLOCKFORGE_OPTION_IMAGES, false ) ) {
			add_option( BLOCKFORGE_OPTION_IMAGES, self::default_image_settings() );
		}
		if ( false === get_option( BLOCKFORGE_OPTION_CONTENT, false ) ) {
			add_option( BLOCKFORGE_OPTION_CONTENT, self::default_content_settings() );
		}
		if ( class_exists( 'BlockForge_Comments' ) ) {
			BlockForge_Comments::seed_defaults();
		}
	}

	/**
	 * Sitewide content-quality defaults.
	 *
	 * @return array{file_links:bool,external_links:bool,alt_warnings:bool,schema:bool,validity:bool,tables:bool,pages_fold:bool}
	 */
	public static function default_content_settings(): array {
		return array(
			'file_links'     => true,
			'external_links' => true,
			'alt_warnings'   => true,
			'schema'         => true,
			'validity'       => true,
			'tables'         => true,
			'pages_fold'     => true,
		);
	}

	/**
	 * Labels for the Inhalte tab.
	 *
	 * @return array<string, array{label:string,toggle:string,help:string}>
	 */
	public static function content_feature_meta(): array {
		return array(
			'file_links'     => array(
				'label'  => __( 'File links', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Show type and size in link text', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'PDF, Word, and other file links include a visible label such as “PDF, 2.3 MB” everywhere, not only in the downloads list.', 'wiedenroth-technologies-blockforge' ),
			),
			'external_links' => array(
				'label'  => __( 'External links', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Announce destination and new tab', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'Links to other websites and links that open in a new tab include a notice for people who cannot see the link. No new windows are forced.', 'wiedenroth-technologies-blockforge' ),
			),
			'alt_warnings'   => array(
				'label'  => __( 'Alt text', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Warn about missing image alt text in the editor', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'Images without alt text are flagged in the sidebar. You can leave it blank for decorative images.', 'wiedenroth-technologies-blockforge' ),
			),
			'schema'         => array(
				'label'  => __( 'Structured data', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Add structured data for organizations, FAQs, and people', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'Search engines receive machine-readable information about the website, accordion questions, and contacts. No additional SEO plugin is required.', 'wiedenroth-technologies-blockforge' ),
			),
			'validity'       => array(
				'label'  => __( 'Review date and validity', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Show review and expiration dates', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'In the editor, pages can have a review date and an expiration date. Both appear at the end of the content, and expired pages are marked.', 'wiedenroth-technologies-blockforge' ),
			),
			'tables'         => array(
				'label'  => __( 'Tables', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Allow horizontal scrolling on mobile', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'WordPress tables are placed in a horizontally scrollable container so columns remain accessible on narrow screens.', 'wiedenroth-technologies-blockforge' ),
			),
		);
	}

	/**
	 * Labels for editorial admin features on the Inhalte tab.
	 *
	 * @return array<string, array{label:string,toggle:string,help:string}>
	 */
	public static function editorial_feature_meta(): array {
		return array(
			'pages_fold' => array(
				'label'  => __( 'Page list', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Collapse child pages in the table', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'The standard WordPress table remains under Pages. Collapsed child pages do not count toward pagination, so each page shows the number of visible rows set under Screen Options. Expanding or collapsing reloads the list. Searches and other sorting use the standard flat list.', 'wiedenroth-technologies-blockforge' ),
			),
		);
	}

	/**
	 * Content settings merged with defaults.
	 *
	 * @return array{file_links:bool,external_links:bool,alt_warnings:bool,schema:bool,validity:bool,tables:bool,pages_fold:bool}
	 */
	public static function content_settings(): array {
		$stored = get_option( BLOCKFORGE_OPTION_CONTENT, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$merged = wp_parse_args( $stored, self::default_content_settings() );

		foreach ( array_keys( self::default_content_settings() ) as $key ) {
			$merged[ $key ] = ! empty( $merged[ $key ] );
		}

		return $merged;
	}

	/**
	 * Whether a content feature is on.
	 *
	 * @param string $key Feature key.
	 */
	public static function content_enabled( string $key ): bool {
		$settings = self::content_settings();
		return ! empty( $settings[ $key ] );
	}

	/**
	 * Sanitize content settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array{file_links:bool,external_links:bool,alt_warnings:bool,schema:bool,validity:bool,tables:bool,pages_fold:bool}
	 */
	public static function sanitize_content_settings( mixed $input ): array {
		if ( ! BlockForge_Admin::can_save() ) {
			return self::content_settings();
		}

		$data = is_array( $input ) ? $input : array();
		$out  = array();

		foreach ( array_keys( self::default_content_settings() ) as $key ) {
			$out[ $key ] = ! empty( $data[ $key ] );
		}

		return $out;
	}

	/**
	 * Image optimizer defaults (Next.js-like quality and max edge).
	 *
	 * @return array{enabled:bool,modern_formats:bool,quality:int,max_dimension:int}
	 */
	public static function default_image_settings(): array {
		return array(
			'enabled'        => true,
			'modern_formats' => true,
			'quality'        => 75,
			'max_dimension'  => 2560,
		);
	}

	/**
	 * Image optimizer settings merged with defaults.
	 *
	 * @return array{enabled:bool,modern_formats:bool,quality:int,max_dimension:int}
	 */
	public static function image_settings(): array {
		$stored = get_option( BLOCKFORGE_OPTION_IMAGES, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$merged = wp_parse_args( $stored, self::default_image_settings() );

		$merged['enabled']        = (bool) $merged['enabled'];
		$merged['modern_formats'] = (bool) $merged['modern_formats'];
		$merged['quality']        = max( 1, min( 100, (int) $merged['quality'] ) );
		$merged['max_dimension']  = max( 640, min( 4096, (int) $merged['max_dimension'] ) );

		return $merged;
	}

	/**
	 * Sanitize image optimizer settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array{enabled:bool,modern_formats:bool,quality:int,max_dimension:int}
	 */
	public static function sanitize_image_settings( mixed $input ): array {
		if ( ! BlockForge_Admin::can_save() ) {
			return self::image_settings();
		}

		$data     = is_array( $input ) ? $input : array();
		$defaults = self::default_image_settings();

		return array(
			'enabled'        => ! empty( $data['enabled'] ),
			'modern_formats' => ! empty( $data['modern_formats'] ),
			'quality'        => max( 1, min( 100, isset( $data['quality'] ) ? (int) $data['quality'] : $defaults['quality'] ) ),
			'max_dimension'  => max( 640, min( 4096, isset( $data['max_dimension'] ) ? (int) $data['max_dimension'] : $defaults['max_dimension'] ) ),
		);
	}

	/**
	 * Gutenberg embed variations (inserter items under Einbettungen).
	 *
	 * @return array<string, array{title:string,description:string}>
	 */
	public static function embed_variations(): array {
		$embed = static function ( string $provider, string $description ): array {
			return array(
				'title'       => sprintf(
					/* translators: %s: provider name, e.g. YouTube */
					__( '%s embed', 'wiedenroth-technologies-blockforge' ),
					$provider
				),
				'description' => $description,
			);
		};

		return array(
			'amazon-kindle' => $embed( 'Amazon Kindle', __( 'Embed Amazon Kindle content.', 'wiedenroth-technologies-blockforge' ) ),
			'animoto'       => $embed( 'Animoto', __( 'Embed an Animoto video.', 'wiedenroth-technologies-blockforge' ) ),
			'bluesky'       => $embed( 'Bluesky', __( 'Embed a Bluesky post.', 'wiedenroth-technologies-blockforge' ) ),
			'cloudup'       => $embed( 'Cloudup', __( 'Embed Cloudup content.', 'wiedenroth-technologies-blockforge' ) ),
			'collegehumor'  => $embed( 'CollegeHumor', __( 'Embed CollegeHumor content.', 'wiedenroth-technologies-blockforge' ) ),
			'crowdsignal'   => $embed( 'Crowdsignal', __( 'Embed Crowdsignal content.', 'wiedenroth-technologies-blockforge' ) ),
			'dailymotion'   => $embed( 'Dailymotion', __( 'Embed a Dailymotion video.', 'wiedenroth-technologies-blockforge' ) ),
			'facebook'      => $embed( 'Facebook', __( 'Embed a Facebook post.', 'wiedenroth-technologies-blockforge' ) ),
			'flickr'        => $embed( 'Flickr', __( 'Embed Flickr content.', 'wiedenroth-technologies-blockforge' ) ),
			'imgur'         => $embed( 'Imgur', __( 'Embed Imgur content.', 'wiedenroth-technologies-blockforge' ) ),
			'instagram'     => $embed( 'Instagram', __( 'Embed an Instagram post.', 'wiedenroth-technologies-blockforge' ) ),
			'issuu'         => $embed( 'Issuu', __( 'Embed Issuu content.', 'wiedenroth-technologies-blockforge' ) ),
			'kickstarter'   => $embed( 'Kickstarter', __( 'Embed Kickstarter content.', 'wiedenroth-technologies-blockforge' ) ),
			'mixcloud'      => $embed( 'Mixcloud', __( 'Embed Mixcloud content.', 'wiedenroth-technologies-blockforge' ) ),
			'pinterest'     => $embed( 'Pinterest', __( 'Embed Pinterest pins, boards, and profiles.', 'wiedenroth-technologies-blockforge' ) ),
			'pocket-casts'  => $embed( 'Pocket Casts', __( 'Embed a Pocket Casts player.', 'wiedenroth-technologies-blockforge' ) ),
			'reddit'        => $embed( 'Reddit', __( 'Embed a Reddit thread.', 'wiedenroth-technologies-blockforge' ) ),
			'reverbnation'  => $embed( 'ReverbNation', __( 'Embed ReverbNation content.', 'wiedenroth-technologies-blockforge' ) ),
			'scribd'        => $embed( 'Scribd', __( 'Embed Scribd content.', 'wiedenroth-technologies-blockforge' ) ),
			'smugmug'       => $embed( 'SmugMug', __( 'Embed SmugMug content.', 'wiedenroth-technologies-blockforge' ) ),
			'soundcloud'    => $embed( 'SoundCloud', __( 'Embed SoundCloud content.', 'wiedenroth-technologies-blockforge' ) ),
			'speaker-deck'  => $embed( 'Speaker Deck', __( 'Embed Speaker Deck content.', 'wiedenroth-technologies-blockforge' ) ),
			'spotify'       => $embed( 'Spotify', __( 'Embed Spotify content.', 'wiedenroth-technologies-blockforge' ) ),
			'ted'           => $embed( 'TED', __( 'Embed a TED video.', 'wiedenroth-technologies-blockforge' ) ),
			'tiktok'        => $embed( 'TikTok', __( 'Embed a TikTok video.', 'wiedenroth-technologies-blockforge' ) ),
			'tumblr'        => $embed( 'Tumblr', __( 'Embed a Tumblr post.', 'wiedenroth-technologies-blockforge' ) ),
			'twitter'       => $embed( 'X', __( 'Embed a post from X.', 'wiedenroth-technologies-blockforge' ) ),
			'videopress'    => $embed( 'VideoPress', __( 'Embed a VideoPress video.', 'wiedenroth-technologies-blockforge' ) ),
			'vimeo'         => $embed( 'Vimeo', __( 'Embed a Vimeo video.', 'wiedenroth-technologies-blockforge' ) ),
			'wolfram-cloud' => $embed( 'Wolfram', __( 'Embed Wolfram Notebook content.', 'wiedenroth-technologies-blockforge' ) ),
			'wordpress'     => $embed( 'WordPress', __( 'Embed a WordPress post.', 'wiedenroth-technologies-blockforge' ) ),
			'wordpress-tv'  => $embed( 'WordPress.tv', __( 'Embed a WordPress.tv video.', 'wiedenroth-technologies-blockforge' ) ),
			'youtube'       => $embed( 'YouTube', __( 'Embed a YouTube video.', 'wiedenroth-technologies-blockforge' ) ),
		);
	}

	/**
	 * Option key for a Gutenberg block variation in the inserter.
	 *
	 * @param string $block Block name, e.g. core/group.
	 * @param string $slug  Variation name, e.g. group-row.
	 */
	public static function variation_option_key( string $block, string $slug ): string {
		return $block . ':' . $slug;
	}

	/**
	 * Option key for a Gutenberg embed variation.
	 *
	 * @param string $slug Variation name, e.g. youtube.
	 */
	public static function embed_variation_option_key( string $slug ): string {
		return self::variation_option_key( 'core/embed', $slug );
	}

	/**
	 * Parents that appear in the inserter only as variations.
	 *
	 * @return array<int, string>
	 */
	public static function variation_only_parents(): array {
		return array( 'core/query-title', 'core/categories', 'core/post-terms' );
	}

	/**
	 * Inserter variations that Gutenberg shows as separate items.
	 *
	 * @return array<string, array<string, array{title:string,description:string,category?:string}>>
	 */
	public static function inserter_variations(): array {
		$embeds = array();
		foreach ( self::embed_variations() as $slug => $meta ) {
			$embeds[ $slug ] = array(
				'title'       => $meta['title'],
				'description' => $meta['description'],
				'category'    => 'embed',
			);
		}

		$post_terms = array();
		if ( function_exists( 'block_core_post_terms_build_variations' ) ) {
			foreach ( block_core_post_terms_build_variations() as $variation ) {
				if ( empty( $variation['name'] ) || ! is_string( $variation['name'] ) ) {
					continue;
				}
				$post_terms[ $variation['name'] ] = array(
					'title'       => (string) ( $variation['title'] ?? $variation['name'] ),
					'description' => (string) ( $variation['description'] ?? '' ),
					'category'    => 'theme',
				);
			}
		}
		if ( array() === $post_terms ) {
			$post_terms = array(
				'category' => array(
					'title'       => __( 'Categories', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show the post’s assigned categories.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
				'post_tag' => array(
					'title'       => __( 'Tags', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show the post’s assigned tags.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
			);
		}

		return array(
			'core/group'       => array(
				'group-row'   => array(
					'title'       => __( 'Row', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Arrange blocks next to each other.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'design',
				),
				'group-stack' => array(
					'title'       => __( 'Stack', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Arrange blocks vertically.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'design',
				),
				'group-grid'  => array(
					'title'       => __( 'Grid', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Arrange blocks in a grid.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'design',
				),
			),
			'core/post-date'   => array(
				'post-date'          => array(
					'title'       => __( 'Publication date', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show the publication date of the post.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
				'post-date-modified' => array(
					'title'       => __( 'Modified date', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show the last modified date.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
			),
			'core/query-title' => array(
				'archive-title'   => array(
					'title'       => __( 'Archive title', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show the title of the current archive.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
				'search-title'    => array(
					'title'       => __( 'Search results title', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show the title of the search results.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
				'post-type-label' => array(
					'title'       => __( 'Content type label', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show the content type name.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
			),
			'core/categories'  => array(
				'terms'      => array(
					'title'       => __( 'Term list', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show a list of terms from a taxonomy.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'widgets',
				),
				'categories' => array(
					'title'       => __( 'Category list', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Show a list of all categories.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'widgets',
				),
			),
			'core/post-terms'  => $post_terms,
			'core/embed'       => $embeds,
		);
	}

	/**
	 * Block names that have styles in the active theme.json.
	 *
	 * @return array<int, string>
	 */
	public static function theme_styled_block_names(): array {
		if ( ! class_exists( 'WP_Theme_JSON_Resolver' ) ) {
			return array();
		}

		$raw    = WP_Theme_JSON_Resolver::get_theme_data()->get_raw_data();
		$blocks = $raw['styles']['blocks'] ?? array();
		if ( ! is_array( $blocks ) ) {
			return array();
		}

		return array_values( array_filter( array_keys( $blocks ), 'is_string' ) );
	}

	/**
	 * Default hidden list: everything the theme does not style.
	 * Without theme.json block styles, only embed providers are hidden.
	 *
	 * @return array<int, string>
	 */
	public static function default_hidden_core_blocks(): array {
		$catalog = self::core_catalog();
		if ( array() === $catalog ) {
			return array();
		}

		$styled = self::theme_styled_block_names();
		$hidden = array();

		foreach ( array_keys( $catalog ) as $name ) {
			$colon = strpos( $name, ':' );
			if ( false !== $colon ) {
				$parent = substr( $name, 0, $colon );
				if ( 'core/embed' === $parent ) {
					$hidden[] = $name;
					continue;
				}
				if ( array() !== $styled && ! in_array( $parent, $styled, true ) ) {
					$hidden[] = $name;
				}
				continue;
			}

			if ( array() !== $styled && ! in_array( $name, $styled, true ) ) {
				$hidden[] = $name;
			}
		}

		return array_values(
			array_filter(
				array_unique( $hidden ),
				static fn( string $name ): bool => ! self::must_remain_registered( $name )
			)
		);
	}

	/**
	 * Apply theme-aware defaults and newly listed blocks once.
	 */
	public static function maybe_upgrade_hidden_core(): void {
		$catalog = self::core_catalog();
		if ( array() === $catalog ) {
			return;
		}

		$rev = (int) get_option( 'wtbf_core_catalog_rev', 0 );

		if ( $rev < 2 ) {
			$defaults = self::default_hidden_core_blocks();
			$stored   = get_option( BLOCKFORGE_OPTION_HIDDEN_CORE, false );

			if ( ! is_array( $stored ) || array() === $stored ) {
				update_option( BLOCKFORGE_OPTION_HIDDEN_CORE, $defaults );
			} else {
				$stored = array_values( array_filter( $stored, 'is_string' ) );
				update_option(
					BLOCKFORGE_OPTION_HIDDEN_CORE,
					array_values( array_unique( array_merge( $stored, $defaults ) ) )
				);
			}

			$rev = 2;
			update_option( 'wtbf_core_catalog_rev', 2 );
		}

		if ( $rev < 3 ) {
			$stored   = self::stored_hidden_core_blocks();
			$defaults = self::default_hidden_core_blocks();

			foreach ( array_keys( $catalog ) as $name ) {
				if ( ! str_contains( $name, ':' ) || str_starts_with( $name, 'core/embed:' ) ) {
					continue;
				}
				if ( in_array( $name, $stored, true ) ) {
					continue;
				}
				if ( in_array( $name, $defaults, true ) ) {
					$stored[] = $name;
				}
			}

			update_option( BLOCKFORGE_OPTION_HIDDEN_CORE, array_values( array_unique( $stored ) ) );
			update_option( 'wtbf_core_catalog_rev', 3 );
			$rev = 3;
		}

		if ( $rev < 4 ) {
			$stored = self::stored_hidden_core_blocks();
			$stored = array_values(
				array_filter(
					$stored,
					static fn( string $name ): bool => ! self::must_remain_registered( $name )
				)
			);
			update_option( BLOCKFORGE_OPTION_HIDDEN_CORE, $stored );
			update_option( 'wtbf_core_catalog_rev', 4 );
		}
	}

	/**
	 * Blocks the site editor needs. Unregistering them turns templates into "unsupported content".
	 *
	 * @return array<int, string>
	 */
	public static function protected_editor_blocks(): array {
		return array(
			'core/block',
			'core/freeform',
			'core/html',
			'core/missing',
			'core/pattern',
			'core/post-content',
			'core/template',
			'core/template-part',
		);
	}

	/**
	 * Theme and template blocks stay registered even if they are marked hidden.
	 */
	public static function must_remain_registered( string $name ): bool {
		if ( in_array( $name, self::protected_editor_blocks(), true ) ) {
			return true;
		}

		if ( ! class_exists( 'WP_Block_Type_Registry' ) ) {
			return false;
		}

		$type = WP_Block_Type_Registry::get_instance()->get_registered( $name );
		if ( ! $type ) {
			return false;
		}

		return 'theme' === (string) $type->category;
	}

	/**
	 * Standard WordPress blocks that can be hidden in the editor.
	 * Child blocks (e.g. column) are omitted and follow their parent.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function core_catalog(): array {
		if ( ! class_exists( 'WP_Block_Type_Registry' ) ) {
			return array();
		}

		$registry = WP_Block_Type_Registry::get_instance();
		$out      = array();
		$order    = array_flip( array_keys( self::core_category_labels() ) );

		foreach ( $registry->get_all_registered() as $name => $type ) {
			if ( ! str_starts_with( $name, 'core/' ) ) {
				continue;
			}

			if ( ! empty( $type->parent ) ) {
				continue;
			}

			$supports = is_array( $type->supports ) ? $type->supports : array();
			if ( array_key_exists( 'inserter', $supports ) && false === $supports['inserter'] ) {
				continue;
			}

			$out[ $name ] = array(
				'title'       => $type->title ? (string) $type->title : $name,
				'description' => $type->description ? (string) $type->description : '',
				'category'    => $type->category ? (string) $type->category : 'text',
			);
		}

		foreach ( self::inserter_variations() as $block => $vars ) {
			if ( ! isset( $out[ $block ] ) ) {
				continue;
			}

			$parent_cat = $out[ $block ]['category'];
			foreach ( $vars as $slug => $meta ) {
				$out[ self::variation_option_key( $block, $slug ) ] = array(
					'title'       => $meta['title'],
					'description' => $meta['description'],
					'category'    => $meta['category'] ?? $parent_cat,
				);
			}

			if ( in_array( $block, self::variation_only_parents(), true ) ) {
				unset( $out[ $block ] );
			}
		}

		uasort(
			$out,
			static function ( array $a, array $b ) use ( $order ): int {
				$a_pos = $order[ $a['category'] ] ?? 99;
				$b_pos = $order[ $b['category'] ] ?? 99;
				if ( $a_pos !== $b_pos ) {
					return $a_pos <=> $b_pos;
				}
				return strcasecmp( $a['title'], $b['title'] );
			}
		);

		return $out;
	}

	/**
	 * Core accordion replacements hidden while BlockForge accordion is on.
	 *
	 * @return array<int, string>
	 */
	public static function replaced_core_accordion_blocks(): array {
		return array(
			'core/details',
			'core/accordion',
		);
	}

	/**
	 * Core file block, hidden while BlockForge downloads is on.
	 *
	 * @return array<int, string>
	 */
	public static function replaced_core_file_blocks(): array {
		return array(
			'core/file',
		);
	}

	/**
	 * Core blocks replaced by enabled BlockForge blocks.
	 *
	 * @return array<int, string>
	 */
	public static function replaced_core_blocks(): array {
		$replaced = array();

		if ( self::is_block_enabled( 'accordion' ) ) {
			$replaced = array_merge( $replaced, self::replaced_core_accordion_blocks() );
		}

		if ( self::is_block_enabled( 'downloads-list' ) ) {
			$replaced = array_merge( $replaced, self::replaced_core_file_blocks() );
		}

		return array_values( array_unique( $replaced ) );
	}

	/**
	 * Catalog for the admin form (ersetzte Core-Blöcke ausblenden, solange unseres aktiv ist).
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function core_catalog_for_admin(): array {
		$catalog = self::core_catalog();
		foreach ( self::replaced_core_blocks() as $name ) {
			unset( $catalog[ $name ] );
		}
		foreach ( array_keys( $catalog ) as $name ) {
			if ( self::must_remain_registered( $name ) ) {
				unset( $catalog[ $name ] );
			}
		}

		return $catalog;
	}

	/**
	 * Category labels for the admin list.
	 *
	 * @return array<string, string>
	 */
	public static function core_category_labels(): array {
		return array(
			'text'      => __( 'Text', 'wiedenroth-technologies-blockforge' ),
			'media'     => __( 'Media', 'wiedenroth-technologies-blockforge' ),
			'design'    => __( 'Design', 'wiedenroth-technologies-blockforge' ),
			'widgets'   => __( 'Widgets', 'wiedenroth-technologies-blockforge' ),
			'theme'     => __( 'Theme', 'wiedenroth-technologies-blockforge' ),
			'reusable'  => __( 'Templates', 'wiedenroth-technologies-blockforge' ),
			'embed'     => __( 'Embeds', 'wiedenroth-technologies-blockforge' ),
		);
	}

	/**
	 * Stored hidden core block names (without auto rules).
	 *
	 * @return array<int, string>
	 */
	public static function stored_hidden_core_blocks(): array {
		$stored = get_option( BLOCKFORGE_OPTION_HIDDEN_CORE, array() );
		if ( ! is_array( $stored ) ) {
			return array();
		}

		return array_values( array_filter( $stored, 'is_string' ) );
	}

	/**
	 * Core blocks that must stay hidden, including replacements when ours are on.
	 *
	 * @return array<int, string>
	 */
	public static function hidden_core_blocks(): array {
		$hidden = self::stored_hidden_core_blocks();
		$hidden = array_merge( $hidden, self::replaced_core_blocks() );

		return array_values( array_unique( $hidden ) );
	}

	/**
	 * All block names to unregister, including children of hidden parents.
	 *
	 * @return array<int, string>
	 */
	public static function core_blocks_to_unregister(): array {
		$hidden = self::hidden_core_blocks();
		if ( array() === $hidden || ! class_exists( 'WP_Block_Type_Registry' ) ) {
			return array_values(
				array_filter(
					$hidden,
					static fn( string $name ): bool => ! str_contains( $name, ':' ) && ! self::must_remain_registered( $name )
				)
			);
		}

		$remove = array();
		foreach ( $hidden as $name ) {
			if ( str_contains( $name, ':' ) ) {
				continue;
			}
			$remove[] = $name;
		}

		foreach ( self::inserter_variations() as $block => $vars ) {
			$any_visible = false;
			foreach ( array_keys( $vars ) as $slug ) {
				if ( ! in_array( self::variation_option_key( $block, $slug ), $hidden, true ) ) {
					$any_visible = true;
					break;
				}
			}

			if ( $any_visible ) {
				$remove = array_values( array_diff( $remove, array( $block ) ) );
				continue;
			}

			if ( in_array( $block, self::variation_only_parents(), true ) ) {
				$remove[] = $block;
			}
		}

		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
			$parents = $type->parent;
			if ( ! $parents ) {
				continue;
			}

			$parents = is_array( $parents ) ? $parents : array( $parents );
			foreach ( $parents as $parent ) {
				if ( in_array( $parent, $remove, true ) ) {
					$remove[] = $name;
					break;
				}
			}
		}

		$remove = array_values(
			array_filter(
				array_unique( $remove ),
				static fn( string $name ): bool => ! self::must_remain_registered( $name )
			)
		);

		return $remove;
	}

	/**
	 * Hidden variation slugs grouped by block name.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function variations_to_unregister(): array {
		$hidden = self::hidden_core_blocks();
		$out    = array();

		foreach ( self::inserter_variations() as $block => $vars ) {
			foreach ( array_keys( $vars ) as $slug ) {
				if ( in_array( self::variation_option_key( $block, $slug ), $hidden, true ) ) {
					$out[ $block ][] = $slug;
				}
			}
		}

		return $out;
	}

	/**
	 * Allowed variation slugs grouped by block name.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function variations_allowed(): array {
		$hidden = self::hidden_core_blocks();
		$out    = array();

		foreach ( self::inserter_variations() as $block => $vars ) {
			$allowed = array();
			foreach ( array_keys( $vars ) as $slug ) {
				if ( ! in_array( self::variation_option_key( $block, $slug ), $hidden, true ) ) {
					$allowed[] = $slug;
				}
			}
			if ( 'core/group' === $block && ! in_array( 'core/group', $hidden, true ) ) {
				array_unshift( $allowed, 'group' );
			}
			$out[ $block ] = $allowed;
		}

		return $out;
	}

	/**
	 * Embed variation slugs to remove from the inserter.
	 *
	 * @return array<int, string>
	 */
	public static function embed_variations_to_unregister(): array {
		return self::variations_to_unregister()['core/embed'] ?? array();
	}

	/**
	 * Embed variation slugs that may remain in the inserter.
	 *
	 * @return array<int, string>
	 */
	public static function embed_variations_allowed(): array {
		return self::variations_allowed()['core/embed'] ?? array();
	}

	/**
	 * Whether a standard block is visible in the inserter.
	 *
	 * @param string $name Block name, e.g. core/paragraph.
	 */
	public static function is_core_block_visible( string $name ): bool {
		return ! in_array( $name, self::hidden_core_blocks(), true );
	}

	/**
	 * Enabled block map merged with defaults.
	 *
	 * @return array<string, bool>
	 */
	public static function enabled_blocks(): array {
		$stored = get_option( BLOCKFORGE_OPTION_BLOCKS, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return wp_parse_args( $stored, self::default_enabled_blocks() );
	}

	/**
	 * Whether a product block is enabled.
	 *
	 * @param string $slug Block slug.
	 */
	public static function is_block_enabled( string $slug ): bool {
		$enabled = self::enabled_blocks();
		return ! empty( $enabled[ $slug ] );
	}

	/**
	 * Hide Core-Akkordeon (Details + Accordion) whenever BlockForge accordion is active.
	 */
	public static function hide_core_details(): bool {
		return self::is_block_enabled( 'accordion' );
	}

	/**
	 * Hide Core-Datei whenever BlockForge downloads is active.
	 */
	public static function hide_core_file(): bool {
		return self::is_block_enabled( 'downloads-list' );
	}

	/**
	 * Sanitize the enabled-blocks option.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, bool>
	 */
	public static function sanitize_enabled_blocks( mixed $input ): array {
		if ( ! BlockForge_Admin::can_save() ) {
			return self::enabled_blocks();
		}

		$data = is_array( $input ) ? $input : array();
		$out  = array();

		foreach ( self::block_slugs() as $slug ) {
			$out[ $slug ] = ! empty( $data[ $slug ] );
		}

		foreach ( self::extra_block_slugs() as $slug ) {
			$out[ $slug ] = ! empty( $data[ $slug ] );
		}

		return $out;
	}

	/**
	 * Sanitize hidden core blocks. Form sends visible flags.
	 *
	 * @param mixed $input Raw input.
	 * @return array<int, string>
	 */
	public static function sanitize_hidden_core_blocks( mixed $input ): array {
		if ( ! BlockForge_Admin::can_save() ) {
			return self::stored_hidden_core_blocks();
		}

		$catalog = self::core_catalog_for_admin();
		if ( array() === $catalog ) {
			return self::stored_hidden_core_blocks();
		}

		$data   = is_array( $input ) ? $input : array();
		$hidden = array();

		foreach ( array_keys( $catalog ) as $name ) {
			if ( empty( $data[ $name ] ) ) {
				$hidden[] = $name;
			}
		}

		return $hidden;
	}
}
