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
				'title'       => __( 'Hinweisbanner', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Wichtige Meldungen, Fristen oder Aufrufe deutlich hervorheben.', 'wiedenroth-technologies-blockforge' ),
			),
			'hero-banner'    => array(
				'name'        => 'wt/hero-banner',
				'icon'        => 'format-image',
				'title'       => __( 'Startbanner', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Vollflächiges Fotobanner oder Ankündigung mit Poster im Verlauf.', 'wiedenroth-technologies-blockforge' ),
			),
			'team-member'    => array(
				'name'        => 'wt/team-member',
				'icon'        => 'id',
				'title'       => __( 'Ansprechpartner', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Eine Person mit bis zu drei Fotos, Aufgabe und Kontaktdaten zeigen.', 'wiedenroth-technologies-blockforge' ),
			),
			'accordion'      => array(
				'name'        => 'wt/accordion',
				'icon'        => 'editor-justify',
				'title'       => __( 'Akkordeon', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Inhalte zum Aufklappen, zum Beispiel häufige Fragen.', 'wiedenroth-technologies-blockforge' ),
			),
			'downloads-list' => array(
				'name'        => 'wt/downloads-list',
				'icon'        => 'download',
				'title'       => __( 'Downloads', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Dateien zum Herunterladen, mit Typ und Größe im Text. Jede Datei ist ein eigener Block und lässt sich sortieren.', 'wiedenroth-technologies-blockforge' ),
			),
			'nav-cards'      => array(
				'name'        => 'wt/nav-cards',
				'icon'        => 'grid-view',
				'title'       => __( 'Menükarten', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Links aus einem WordPress-Menü als Karten mit Icons. Das Menü bleibt unter Design → Menüs editierbar.', 'wiedenroth-technologies-blockforge' ),
			),
			'page-nav'       => array(
				'name'        => 'wt/page-nav',
				'icon'        => 'menu',
				'title'       => __( 'Seiten-Navigation', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Hauptseite und Unterseiten als kompakte Navigation, zum Beispiel Regionaltreffen.', 'wiedenroth-technologies-blockforge' ),
			),
			'link-cards'     => array(
				'name'        => 'wt/link-cards',
				'icon'        => 'screenoptions',
				'title'       => __( 'Link Cards', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Karten mit Icon, Überschrift, Text und Link. Spaltenzahl im Block einstellbar.', 'wiedenroth-technologies-blockforge' ),
			),
			'file-cards'     => array(
				'name'        => 'wt/file-cards',
				'icon'        => 'format-gallery',
				'title'       => __( 'Dateikarten', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Dateien als Karten mit Cover, Öffnen und Download. Jede Datei ist ein eigener Block.', 'wiedenroth-technologies-blockforge' ),
			),
			'latest-posts'   => array(
				'name'        => 'wt/latest-posts',
				'icon'        => 'list-view',
				'title'       => __( 'Letzte Beiträge', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Neueste Beiträge als Karte Classic, Karte Light, kompakt oder Artikel.', 'wiedenroth-technologies-blockforge' ),
			),
			'stats'          => array(
				'name'        => 'wt/stats',
				'icon'        => 'chart-bar',
				'title'       => __( 'Kennzahlen', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Wichtige Zahlen übersichtlich darstellen, zum Beispiel Mitgliederzahlen.', 'wiedenroth-technologies-blockforge' ),
			),
			'form'           => array(
				'name'        => 'wt/form',
				'icon'        => 'email-alt',
				'title'       => __( 'Formular', 'wiedenroth-technologies-blockforge' ),
				'description' => __( 'Formulare mit eigenen Feldern bauen. Nachrichten gehen per E-Mail raus.', 'wiedenroth-technologies-blockforge' ),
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
				'label'  => __( 'Dateilinks', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Typ und Größe im Linktext zeigen', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'PDF-, Word- und andere Dateilinks erhalten überall einen sichtbaren Zusatz wie „PDF, 2,3 MB“ – nicht nur in der Downloads-Liste.', 'wiedenroth-technologies-blockforge' ),
			),
			'external_links' => array(
				'label'  => __( 'Externe Links', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Ziel und neuen Tab ansagen', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'Links auf andere Websites und Links mit „neuer Tab“ bekommen einen Hinweis für alle, die den Link nicht sehen können. Es werden keine neuen Fenster erzwungen.', 'wiedenroth-technologies-blockforge' ),
			),
			'alt_warnings'   => array(
				'label'  => __( 'Alternativtexte', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Im Editor auf leere Bildtexte hinweisen', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'Bilder ohne Alternativtext werden in der Seitenleiste gemeldet. Leer lassen bleibt erlaubt, wenn ein Bild nur Schmuck ist.', 'wiedenroth-technologies-blockforge' ),
			),
			'schema'         => array(
				'label'  => __( 'Strukturdaten', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Organisation, FAQ und Personen auszeichnen', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'Suchmaschinen erhalten maschinenlesbare Angaben zur Website, zu Akkordeon-Fragen und zu Ansprechpartnern. Kein zusätzliches SEO-Plugin nötig.', 'wiedenroth-technologies-blockforge' ),
			),
			'validity'       => array(
				'label'  => __( 'Stand und Gültigkeit', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Prüfdatum und „gültig bis“ anzeigen', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'Im Editor können Seiten ein Prüfdatum und ein Ablaufdatum bekommen. Beides erscheint am Ende des Inhalts; abgelaufene Seiten werden gekennzeichnet.', 'wiedenroth-technologies-blockforge' ),
			),
			'tables'         => array(
				'label'  => __( 'Tabellen', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Auf dem Handy seitlich scrollbar machen', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'WordPress-Tabellen werden in einen verschiebbaren Rahmen gelegt, damit Spalten auf schmalen Screens erreichbar bleiben.', 'wiedenroth-technologies-blockforge' ),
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
				'label'  => __( 'Seitenliste', 'wiedenroth-technologies-blockforge' ),
				'toggle' => __( 'Unterseiten in der Tabelle einklappen', 'wiedenroth-technologies-blockforge' ),
				'help'   => __( 'Unter Seiten bleibt die WordPress-Tabelle. Eingeklappte Unterseiten zählen nicht für die Blätterung — eine Seite zeigt so viele sichtbare Zeilen wie unter „Ansicht anpassen“. Auf- und Zuklappen lädt die Liste neu. Bei einer Suche oder anderer Sortierung bleibt die normale flache Liste.', 'wiedenroth-technologies-blockforge' ),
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
					__( '%s-Einbettung', 'wiedenroth-technologies-blockforge' ),
					$provider
				),
				'description' => $description,
			);
		};

		return array(
			'amazon-kindle' => $embed( 'Amazon Kindle', __( 'Amazon-Kindle-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'animoto'       => $embed( 'Animoto', __( 'Ein Animoto-Video einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'bluesky'       => $embed( 'Bluesky', __( 'Einen Bluesky-Beitrag einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'cloudup'       => $embed( 'Cloudup', __( 'Cloudup-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'collegehumor'  => $embed( 'CollegeHumor', __( 'CollegeHumor-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'crowdsignal'   => $embed( 'Crowdsignal', __( 'Crowdsignal-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'dailymotion'   => $embed( 'Dailymotion', __( 'Ein Dailymotion-Video einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'facebook'      => $embed( 'Facebook', __( 'Einen Facebook-Beitrag einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'flickr'        => $embed( 'Flickr', __( 'Flickr-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'imgur'         => $embed( 'Imgur', __( 'Imgur-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'instagram'     => $embed( 'Instagram', __( 'Einen Instagram-Beitrag einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'issuu'         => $embed( 'Issuu', __( 'Issuu-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'kickstarter'   => $embed( 'Kickstarter', __( 'Kickstarter-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'mixcloud'      => $embed( 'Mixcloud', __( 'Mixcloud-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'pinterest'     => $embed( 'Pinterest', __( 'Pinterest-Pins, -Boards und -Profile einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'pocket-casts'  => $embed( 'Pocket Casts', __( 'Einen Pocket-Casts-Player einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'reddit'        => $embed( 'Reddit', __( 'Einen Reddit-Thread einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'reverbnation'  => $embed( 'ReverbNation', __( 'ReverbNation-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'scribd'        => $embed( 'Scribd', __( 'Scribd-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'smugmug'       => $embed( 'SmugMug', __( 'SmugMug-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'soundcloud'    => $embed( 'SoundCloud', __( 'SoundCloud-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'speaker-deck'  => $embed( 'Speaker Deck', __( 'Speaker-Deck-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'spotify'       => $embed( 'Spotify', __( 'Spotify-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'ted'           => $embed( 'TED', __( 'Ein TED-Video einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'tiktok'        => $embed( 'TikTok', __( 'Ein TikTok-Video einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'tumblr'        => $embed( 'Tumblr', __( 'Einen Tumblr-Beitrag einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'twitter'       => $embed( 'X', __( 'Einen Beitrag von X einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'videopress'    => $embed( 'VideoPress', __( 'Ein VideoPress-Video einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'vimeo'         => $embed( 'Vimeo', __( 'Ein Vimeo-Video einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'wolfram-cloud' => $embed( 'Wolfram', __( 'Wolfram-Notebook-Inhalte einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'wordpress'     => $embed( 'WordPress', __( 'Einen WordPress-Beitrag einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'wordpress-tv'  => $embed( 'WordPress.tv', __( 'Ein WordPress.tv-Video einbetten.', 'wiedenroth-technologies-blockforge' ) ),
			'youtube'       => $embed( 'YouTube', __( 'Ein YouTube-Video einbetten.', 'wiedenroth-technologies-blockforge' ) ),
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
					'title'       => __( 'Kategorien', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Zugewiesene Kategorien des Beitrags anzeigen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
				'post_tag' => array(
					'title'       => __( 'Schlagwörter', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Zugewiesene Schlagwörter des Beitrags anzeigen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
			);
		}

		return array(
			'core/group'       => array(
				'group-row'   => array(
					'title'       => __( 'Zeile', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Blöcke nebeneinander anordnen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'design',
				),
				'group-stack' => array(
					'title'       => __( 'Stapel', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Blöcke untereinander anordnen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'design',
				),
				'group-grid'  => array(
					'title'       => __( 'Raster', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Blöcke in einem Raster anordnen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'design',
				),
			),
			'core/post-date'   => array(
				'post-date'          => array(
					'title'       => __( 'Veröffentlichungsdatum', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Das Veröffentlichungsdatum des Beitrags anzeigen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
				'post-date-modified' => array(
					'title'       => __( 'Änderungsdatum', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Das Datum der letzten Änderung anzeigen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
			),
			'core/query-title' => array(
				'archive-title'   => array(
					'title'       => __( 'Archivtitel', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Den Titel des aktuellen Archivs anzeigen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
				'search-title'    => array(
					'title'       => __( 'Titel der Suchergebnisse', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Den Titel der Suchergebnisse anzeigen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
				'post-type-label' => array(
					'title'       => __( 'Inhaltstyp-Beschriftung', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Die Bezeichnung des Inhaltstyps anzeigen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'theme',
				),
			),
			'core/categories'  => array(
				'terms'      => array(
					'title'       => __( 'Begriffsliste', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Eine Liste von Begriffen einer Taxonomie anzeigen.', 'wiedenroth-technologies-blockforge' ),
					'category'    => 'widgets',
				),
				'categories' => array(
					'title'       => __( 'Kategorien-Liste', 'wiedenroth-technologies-blockforge' ),
					'description' => __( 'Eine Liste aller Kategorien anzeigen.', 'wiedenroth-technologies-blockforge' ),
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
			'media'     => __( 'Medien', 'wiedenroth-technologies-blockforge' ),
			'design'    => __( 'Gestaltung', 'wiedenroth-technologies-blockforge' ),
			'widgets'   => __( 'Widgets', 'wiedenroth-technologies-blockforge' ),
			'theme'     => __( 'Theme', 'wiedenroth-technologies-blockforge' ),
			'reusable'  => __( 'Vorlagen', 'wiedenroth-technologies-blockforge' ),
			'embed'     => __( 'Einbettungen', 'wiedenroth-technologies-blockforge' ),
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
