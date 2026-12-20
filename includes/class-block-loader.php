<?php
/**
 * Registers enabled Gutenberg blocks from block.json.
 *
 * @package BlockForge
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BlockForge_Block_Loader
 */
class BlockForge_Block_Loader {

	/**
	 * Add the BlockForge category.
	 *
	 * @param array<int, array<string, mixed>> $categories Categories.
	 * @param mixed                            $editor     Editor context.
	 * @return array<int, array<string, mixed>>
	 */
	public function register_category( array $categories, mixed $editor ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		array_unshift(
			$categories,
			array(
				'slug'  => 'wiedenroth-technologies-blockforge',
				'title' => __( 'BlockForge', 'wiedenroth-technologies-blockforge' ),
				'icon'  => 'block-default',
			)
		);

		return $categories;
	}

	/**
	 * Register scripts and enabled block types.
	 */
	public function register_blocks(): void {
		$asset_path = BLOCKFORGE_PLUGIN_DIR . 'build/index.asset.php';
		if ( ! is_readable( $asset_path ) ) {
			return;
		}

		$asset = include $asset_path;
		if ( ! is_array( $asset ) ) {
			return;
		}

		wp_register_script(
			'wt-blockforge-editor',
			BLOCKFORGE_PLUGIN_URL . 'build/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( 'wt-blockforge-editor', 'wiedenroth-technologies-blockforge', BLOCKFORGE_PLUGIN_DIR . 'languages' );

		wp_localize_script(
			'wt-blockforge-editor',
			'wtbfEditor',
			array(
				'enabled'         => array_values(
					array_keys(
						array_filter( BlockForge_Options::enabled_blocks() )
					)
				),
				'sentrygateForms' => class_exists( 'SentryGate_Form_Challenge' ) && SentryGate_Form_Challenge::is_enabled(),
				'navMenus'        => self::editor_nav_menu_options(),
			)
		);

		$style_path = BLOCKFORGE_PLUGIN_DIR . 'build/style-index.css';
		$use_skin   = (bool) apply_filters( 'blockforge_enqueue_default_styles', true );
		if ( $use_skin && is_readable( $style_path ) ) {
			wp_register_style(
				'wt-blockforge-style',
				BLOCKFORGE_PLUGIN_URL . 'build/style-index.css',
				array(),
				(string) filemtime( $style_path )
			);
		}

		$editor_style = BLOCKFORGE_PLUGIN_DIR . 'build/index.css';
		if ( is_readable( $editor_style ) ) {
			wp_register_style(
				'wt-blockforge-editor-style',
				BLOCKFORGE_PLUGIN_URL . 'build/index.css',
				array(),
				(string) filemtime( $editor_style )
			);
		}

		foreach ( $this->block_directories() as $slug => $dirs ) {
			if ( ! BlockForge_Options::is_block_enabled( $slug ) ) {
				continue;
			}

			foreach ( $dirs as $dir ) {
				$args = array();
				if ( 'cta-banner' === $slug && str_ends_with( $dir, 'cta-banner' ) ) {
					$args['render_callback'] = array( $this, 'render_cta_banner' );
				}
				if ( 'hero-banner' === $slug && str_ends_with( $dir, 'hero-banner' ) ) {
					$args['render_callback'] = array( $this, 'render_hero_banner' );
				}
				if ( 'team-member' === $slug && str_ends_with( $dir, 'team-member' ) ) {
					$args['render_callback'] = array( $this, 'render_team_member' );
				}
				if ( 'downloads-list' === $slug && str_ends_with( $dir, 'downloads-list' ) ) {
					$args['render_callback'] = array( $this, 'render_downloads_list' );
				}
				if ( 'nav-cards' === $slug && str_ends_with( $dir, 'nav-cards' ) ) {
					$args['render_callback'] = array( $this, 'render_nav_cards' );
				}
				if ( 'page-nav' === $slug && str_ends_with( $dir, 'page-nav' ) ) {
					$args['render_callback'] = array( $this, 'render_page_nav' );
				}
				if ( 'link-cards' === $slug && str_ends_with( $dir, 'link-cards' ) ) {
					$args['render_callback'] = array( $this, 'render_link_cards' );
				}
				if ( 'file-cards' === $slug && str_ends_with( $dir, 'file-cards' ) ) {
					$args['render_callback'] = array( $this, 'render_file_cards' );
				}
				if ( 'latest-posts' === $slug && str_ends_with( $dir, 'latest-posts' ) ) {
					$args['render_callback'] = array( 'BlockForge_Latest_Posts', 'render' );
				}
				if ( 'form' === $slug && str_ends_with( $dir, 'form-field' ) ) {
					$args['render_callback'] = array( 'BlockForge_Form', 'render_field' );
				}
				if ( 'form' === $slug && str_ends_with( $dir, 'form-group' ) ) {
					$args['render_callback'] = array( 'BlockForge_Form', 'render_group' );
				}
				if ( 'form' === $slug && str_ends_with( $dir, 'form' ) && ! str_ends_with( $dir, 'form-field' ) && ! str_ends_with( $dir, 'form-group' ) ) {
					$args['render_callback'] = array( 'BlockForge_Form', 'render_form' );
				}
				register_block_type( BLOCKFORGE_PLUGIN_DIR . $dir, $args );
			}
		}
	}

	/**
	 * Slug => source directories with block.json.
	 *
	 * @return array<string, array<int, string>>
	 */
	private function block_directories(): array {
		return array(
			'cta-banner'     => array( 'src/cta-banner' ),
			'hero-banner'    => array( 'src/hero-banner', 'src/hero-slide' ),
			'team-member'    => array( 'src/team-member' ),
			'accordion'      => array( 'src/accordion', 'src/accordion-item' ),
			'downloads-list' => array( 'src/downloads-list', 'src/download-item' ),
			'nav-cards'      => array( 'src/nav-cards' ),
			'page-nav'       => array( 'src/page-nav' ),
			'link-cards'     => array( 'src/link-cards', 'src/link-card' ),
			'file-cards'     => array( 'src/file-cards', 'src/file-card' ),
			'latest-posts'   => array( 'src/latest-posts' ),
			'stats'          => array( 'src/stats', 'src/stat-item' ),
			'form'           => array( 'src/form', 'src/form-group', 'src/form-field' ),
		);
	}

	/**
	 * Frontend assets only when a BlockForge block is present.
	 */
	public function enqueue_front_assets(): void {
		if ( is_admin() || ! $this->content_has_blockforge_block() ) {
			return;
		}

		wp_enqueue_style( 'dashicons' );
		if ( wp_style_is( 'wt-blockforge-style', 'registered' ) ) {
			wp_enqueue_style( 'wt-blockforge-style' );
		}
	}

	/**
	 * Whether the main query content includes a wt/* block.
	 */
	private function content_has_blockforge_block(): bool {
		if ( ! is_singular() ) {
			// Archives / home may still render latest-posts via templates.
			return true;
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		return str_contains( (string) $post->post_content, '<!-- wp:wt/' );
	}

	/**
	 * Add accessibility role on the frontend without changing saved markup.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function add_cta_role( string $content, array $block ): string {
		$variant = isset( $block['attrs']['variant'] ) ? (string) $block['attrs']['variant'] : 'info';
		$role    = 'warning' === $variant ? 'alert' : 'status';

		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}

		$processor = new \WP_HTML_Tag_Processor( $content );
		if ( $processor->next_tag( array( 'class_name' => 'wtbf-cta' ) ) ) {
			$processor->set_attribute( 'role', $role );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Apply navy/glass surface class from attributes on static blocks.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function apply_surface_class( string $content, array $block ): string {
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$class = $this->surface_class( $attrs );

		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}

		$processor = new \WP_HTML_Tag_Processor( $content );
		if ( $processor->next_tag() ) {
			$processor->add_class( $class );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Attach Interactivity API directives to the accordion wrapper.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function enhance_accordion( string $content, array $block ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( '' === $content || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}

		$processor = new \WP_HTML_Tag_Processor( $content );
		if ( ! $processor->next_tag( array( 'class_name' => 'wtbf-accordion' ) ) ) {
			return $content;
		}

		$processor->set_attribute( 'data-wp-interactive', 'wt/accordion' );
		$processor->set_attribute(
			'data-wp-context',
			wp_json_encode(
				array(
					'accordionItems' => array(),
				)
			)
		);

		return $processor->get_updated_html();
	}

	/**
	 * Attach Interactivity API directives to accordion items. Saved markup stays the same.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 */
	public function enhance_accordion_item( string $content, array $block ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( '' === $content || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}

		$probe = new \WP_HTML_Tag_Processor( $content );
		$id    = '';
		if ( $probe->next_tag( array( 'class_name' => 'wtbf-accordion__trigger' ) ) ) {
			$controls = $probe->get_attribute( 'aria-controls' );
			$id       = is_string( $controls ) ? $controls : '';
		}
		if ( '' === $id ) {
			$id = wp_unique_id( 'wtbf-panel-' );
		}

		$processor = new \WP_HTML_Tag_Processor( $content );
		if ( ! $processor->next_tag( array( 'class_name' => 'wtbf-accordion-item' ) ) ) {
			return $content;
		}

		$processor->set_attribute(
			'data-wp-context',
			wp_json_encode(
				array(
					'id'            => $id,
					'openByDefault' => false,
				)
			)
		);
		$processor->set_attribute( 'data-wp-init', 'callbacks.initAccordionItems' );

		if ( ! $processor->next_tag( array( 'class_name' => 'wtbf-accordion__trigger' ) ) ) {
			return $content;
		}

		$processor->set_attribute( 'data-wp-on--click', 'actions.toggle' );
		$processor->set_attribute( 'aria-expanded', 'true' );
		$processor->set_attribute( 'data-wp-bind--aria-expanded', 'state.isOpen' );

		if ( ! $processor->next_tag( array( 'class_name' => 'wtbf-accordion__panel' ) ) ) {
			return $content;
		}

		$processor->set_attribute( 'data-wp-bind--hidden', 'state.isHidden' );
		$processor->set_attribute( 'data-wp-on--beforematch', 'actions.handleBeforeMatch' );

		return $processor->get_updated_html();
	}

	/**
	 * Server render so the editor only stores fields, not inner HTML.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_cta_banner( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$variant = isset( $attributes['variant'] ) ? (string) $attributes['variant'] : 'info';
		if ( ! in_array( $variant, array( 'info', 'warning', 'success' ), true ) ) {
			$variant = 'info';
		}

		$kickers = array(
			'info'    => __( 'Notice', 'wiedenroth-technologies-blockforge' ),
			'warning' => __( 'Warning', 'wiedenroth-technologies-blockforge' ),
			'success' => __( 'Success', 'wiedenroth-technologies-blockforge' ),
		);

		$icon        = isset( $attributes['icon'] ) ? sanitize_html_class( (string) $attributes['icon'] ) : '';
		$kicker      = isset( $attributes['kicker'] ) ? trim( wp_strip_all_tags( (string) $attributes['kicker'] ) ) : '';
		$title       = isset( $attributes['title'] ) ? (string) $attributes['title'] : '';
		$text        = isset( $attributes['text'] ) ? (string) $attributes['text'] : '';
		$button_text = isset( $attributes['buttonText'] ) ? (string) $attributes['buttonText'] : '';
		$button_url  = isset( $attributes['buttonUrl'] ) ? (string) $attributes['buttonUrl'] : '';
		$show_button = ! empty( $attributes['showButton'] );
		$role        = 'warning' === $variant ? 'alert' : 'status';

		if ( '' === $kicker ) {
			$kicker = $kickers[ $variant ];
		}

		$wrap = get_block_wrapper_attributes(
			array(
				'class' => 'wtbf-cta wtbf-cta--' . $variant . ' ' . $this->surface_class( $attributes ),
				'role'  => $role,
			)
		);

		ob_start();
		?>
		<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php if ( '' !== $icon ) : ?>
				<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?> wtbf-cta__icon" aria-hidden="true"></span>
			<?php endif; ?>
			<div class="wtbf-cta__body">
				<?php if ( '' !== $kicker ) : ?>
					<p class="wtbf-cta__kicker"><?php echo esc_html( $kicker ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $title ) : ?>
					<h2 class="wtbf-cta__title"><?php echo wp_kses_post( $title ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $text ) : ?>
					<p class="wtbf-cta__text"><?php echo wp_kses_post( $text ); ?></p>
				<?php endif; ?>
				<?php if ( $show_button && '' !== $button_text && '' !== $button_url ) : ?>
					<a class="wtbf-cta__button" href="<?php echo esc_url( $button_url ); ?>"><?php echo wp_kses_post( $button_text ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Server render for the homepage hero banner (poster, full-bleed photo, or carousel).
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_hero_banner( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$slides = $this->hero_banner_slides( $attributes, $block );
		if ( array() === $slides ) {
			return '';
		}

		$label = isset( $attributes['label'] ) ? trim( wp_strip_all_tags( (string) $attributes['label'] ) ) : '';
		if ( '' === $label ) {
			$label = __( 'Highlight', 'wiedenroth-technologies-blockforge' );
		}

		$rendered = array();
		foreach ( $slides as $slide ) {
			if ( ! is_array( $slide ) ) {
				continue;
			}
			$has_image = ( isset( $slide['imageId'] ) && (int) $slide['imageId'] > 0 )
				|| ( isset( $slide['imageUrl'] ) && '' !== trim( (string) $slide['imageUrl'] ) );
			if ( ! $has_image ) {
				continue;
			}
			$rendered[] = $slide;
		}

		$count       = count( $rendered );
		$is_carousel = $count > 1;
		$has_full    = false;
		$slides_html = '';
		foreach ( $rendered as $index => $slide ) {
			$slides_html .= $this->hero_banner_slide_html( $slide, (int) $index, $is_carousel );
			if ( 'full' === ( $slide['layout'] ?? '' ) ) {
				$has_full = true;
			}
		}

		if ( '' === $slides_html ) {
			return '';
		}

		$classes = 'feature-banner';
		if ( ! $is_carousel ) {
			$classes .= ' feature-banner--single';
		}
		if ( $has_full ) {
			$classes .= ' feature-banner--bleed';
		}

		$wrap = get_block_wrapper_attributes(
			array(
				'class'      => $classes,
				'aria-label' => $label,
			)
		);

		ob_start();
		?>
		<section <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<div class="feature-banner-frame">
				<div class="feature-banner-slides">
					<?php echo wp_kses( $slides_html, BlockForge_Kses::slides_allowed_html() ); ?>
				</div>
				<?php if ( $is_carousel ) : ?>
					<div class="feature-banner-nav">
						<button type="button" class="feature-banner-btn" aria-label="<?php esc_attr_e( 'Previous banner', 'wiedenroth-technologies-blockforge' ); ?>">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
								<path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
						</button>
						<div class="feature-banner-dots">
							<?php for ( $i = 0; $i < $count; $i++ ) : ?>
								<button
									type="button"
									class="news-banner-dot<?php echo 0 === $i ? ' is-active' : ''; ?>"
									data-slide="<?php echo (int) $i; ?>"
									aria-label="<?php echo esc_attr( sprintf( /* translators: %d: slide number */ __( 'Show banner %d', 'wiedenroth-technologies-blockforge' ), $i + 1 ) ); ?>"
								></button>
							<?php endfor; ?>
						</div>
						<button type="button" class="feature-banner-btn" aria-label="<?php esc_attr_e( 'Next banner', 'wiedenroth-technologies-blockforge' ); ?>">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
								<path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
						</button>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
		$html = (string) ob_get_clean();

		if ( $is_carousel ) {
			$html = $this->enhance_hero_banner( $html, $count );
		}

		return $html;
	}

	/**
	 * Slides from inner blocks, the slides array, or a single legacy banner.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param mixed                 $block      Parsed block.
	 * @return array<int, array<string, mixed>>
	 */
	private function hero_banner_slides( array $attributes, $block = null ): array {
		$from_inner = array();
		if ( $block instanceof \WP_Block && $block->inner_blocks ) {
			foreach ( $block->inner_blocks as $inner ) {
				if ( ! $inner instanceof \WP_Block || 'wt/hero-slide' !== $inner->name ) {
					continue;
				}
				$from_inner[] = is_array( $inner->attributes ) ? $inner->attributes : array();
			}
		}
		if ( array() !== $from_inner ) {
			return $from_inner;
		}

		$raw = isset( $attributes['slides'] ) && is_array( $attributes['slides'] ) ? $attributes['slides'] : array();
		if ( array() !== $raw ) {
			$slides = array();
			foreach ( $raw as $slide ) {
				if ( ! is_array( $slide ) ) {
					continue;
				}
				$slides[] = $slide;
			}
			return $slides;
		}

		$image_id  = isset( $attributes['imageId'] ) ? (int) $attributes['imageId'] : 0;
		$image_url = isset( $attributes['imageUrl'] ) ? (string) $attributes['imageUrl'] : '';
		if ( ! $image_id && '' === $image_url ) {
			return array();
		}

		return array(
			array(
				'layout'      => isset( $attributes['layout'] ) ? (string) $attributes['layout'] : 'poster',
				'imageId'     => $image_id,
				'imageUrl'    => $image_url,
				'imageAlt'    => isset( $attributes['imageAlt'] ) ? (string) $attributes['imageAlt'] : '',
				'imageWidth'  => isset( $attributes['imageWidth'] ) ? (int) $attributes['imageWidth'] : 0,
				'imageHeight' => isset( $attributes['imageHeight'] ) ? (int) $attributes['imageHeight'] : 0,
				'url'         => isset( $attributes['url'] ) ? (string) $attributes['url'] : '',
			),
		);
	}

	/**
	 * Markup for one hero slide.
	 *
	 * @param array<string, mixed> $slide Slide attributes.
	 */
	private function hero_banner_slide_html( array $slide, int $index, bool $interactive ): string {
		$is_poster    = 'full' !== ( $slide['layout'] ?? 'poster' );
		$image_id     = isset( $slide['imageId'] ) ? (int) $slide['imageId'] : 0;
		$image_url    = isset( $slide['imageUrl'] ) ? (string) $slide['imageUrl'] : '';
		$image_alt    = isset( $slide['imageAlt'] ) ? (string) $slide['imageAlt'] : '';
		$image_width  = isset( $slide['imageWidth'] ) ? (int) $slide['imageWidth'] : 0;
		$image_height = isset( $slide['imageHeight'] ) ? (int) $slide['imageHeight'] : 0;
		$url          = isset( $slide['url'] ) ? trim( (string) $slide['url'] ) : '';

		if ( $image_id && '' === $image_alt ) {
			$image_alt = (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true );
		}

		$img_attrs = array(
			'class'    => 'feature-slide-image',
			'alt'      => $image_alt,
			'decoding' => 'async',
		);
		if ( 0 === $index ) {
			$img_attrs['loading']       = 'eager';
			$img_attrs['fetchpriority'] = 'high';
		} else {
			$img_attrs['loading'] = 'lazy';
		}
		if ( $image_width ) {
			$img_attrs['width'] = $image_width;
		}
		if ( $image_height ) {
			$img_attrs['height'] = $image_height;
		}

		$image_html = '';
		if ( $image_id ) {
			$image_html = wp_get_attachment_image( $image_id, 'full', false, $img_attrs );
		} elseif ( '' !== $image_url ) {
			$image_html = sprintf(
				'<img class="feature-slide-image" src="%1$s" alt="%2$s"%3$s%4$s loading="%5$s" decoding="async" />',
				esc_url( $image_url ),
				esc_attr( $image_alt ),
				$image_width ? ' width="' . $image_width . '"' : '',
				$image_height ? ' height="' . $image_height . '"' : '',
				0 === $index ? 'eager' : 'lazy'
			);
		}

		if ( '' === $image_html ) {
			return '';
		}

		$classes = 'feature-slide';
		if ( $is_poster ) {
			$classes .= ' feature-slide--poster';
		}
		if ( 0 === $index ) {
			$classes .= ' is-active';
		}

		$inner = $is_poster
			? '<span class="feature-slide-poster">' . $image_html . '</span>'
			: $image_html . $this->hero_banner_overlay_html( $slide );

		$tag = '' !== $url ? 'a' : 'div';
		$href = '' !== $url ? ' href="' . esc_url( $url ) . '"' : '';

		return sprintf(
			'<article class="%1$s"%2$s><%3$s class="feature-slide-link"%4$s>%5$s</%3$s></article>',
			esc_attr( $classes ),
			$interactive ? ' data-slide-index="' . $index . '"' : '',
			$tag,
			$href,
			$inner
		);
	}

	/**
	 * Overlay copy for a full-bleed photo slide.
	 *
	 * @param array<string, mixed> $slide Slide attributes.
	 */
	private function hero_banner_overlay_html( array $slide ): string {
		$tag    = isset( $slide['tag'] ) ? trim( wp_strip_all_tags( (string) $slide['tag'] ) ) : '';
		$kicker = isset( $slide['kicker'] ) ? trim( wp_strip_all_tags( (string) $slide['kicker'] ) ) : '';
		$title  = isset( $slide['title'] ) ? trim( wp_strip_all_tags( (string) $slide['title'] ) ) : '';
		$text   = isset( $slide['text'] ) ? trim( wp_strip_all_tags( (string) $slide['text'] ) ) : '';
		$cta    = isset( $slide['cta'] ) ? trim( wp_strip_all_tags( (string) $slide['cta'] ) ) : '';

		if ( '' === $tag && '' === $kicker && '' === $title && '' === $text && '' === $cta ) {
			return '';
		}

		ob_start();
		?>
		<div class="feature-slide-overlay"></div>
		<div class="feature-slide-content">
			<?php if ( '' !== $tag ) : ?>
				<span class="feature-slide-tag"><?php echo esc_html( $tag ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $kicker ) : ?>
				<p class="feature-slide-kicker"><?php echo esc_html( $kicker ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $title ) : ?>
				<h2 class="feature-slide-title"><?php echo esc_html( $title ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== $text ) : ?>
				<p class="feature-slide-text"><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $cta ) : ?>
				<span class="feature-slide-cta"><?php echo esc_html( $cta ); ?></span>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Attach Interactivity API directives to a multi-slide banner.
	 */
	private function enhance_hero_banner( string $content, int $count ): string {
		if ( '' === $content || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}

		$processor = new \WP_HTML_Tag_Processor( $content );
		if ( ! $processor->next_tag( array( 'class_name' => 'feature-banner' ) ) ) {
			return $content;
		}

		$processor->set_attribute( 'data-wp-interactive', 'wt/hero-banner' );
		$processor->set_attribute( 'data-wp-init', 'callbacks.autoplay' );
		$processor->set_attribute(
			'data-wp-context',
			wp_json_encode(
				array(
					'banner' => array(
						'index' => 0,
						'count' => $count,
					),
				)
			)
		);

		$processor = new \WP_HTML_Tag_Processor( $processor->get_updated_html() );
		$btn        = 0;
		while ( $processor->next_tag( array( 'class_name' => 'feature-banner-btn' ) ) ) {
			$processor->set_attribute( 'data-wp-on--click', 0 === $btn ? 'actions.prev' : 'actions.next' );
			++$btn;
		}

		$processor = new \WP_HTML_Tag_Processor( $processor->get_updated_html() );
		while ( $processor->next_tag( array( 'class_name' => 'news-banner-dot' ) ) ) {
			$processor->set_attribute( 'data-wp-on--click', 'actions.goTo' );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Server render for a single contact card.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_team_member( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$name        = isset( $attributes['name'] ) ? (string) $attributes['name'] : '';
		$role        = isset( $attributes['role'] ) ? (string) $attributes['role'] : '';
		$email       = isset( $attributes['email'] ) ? trim( (string) $attributes['email'] ) : '';
		$phone       = isset( $attributes['phone'] ) ? trim( (string) $attributes['phone'] ) : '';
		$profile_url = isset( $attributes['profileUrl'] ) ? (string) $attributes['profileUrl'] : '';
		$photo_size  = $this->team_photo_size( $attributes );
		$images      = $this->team_images( $attributes );

		$emails = array();
		if ( '' !== $email ) {
			$parts = preg_split( '/[\s,;]+/', $email, -1, PREG_SPLIT_NO_EMPTY );
			$parts = is_array( $parts ) ? $parts : array();
			foreach ( $parts as $part ) {
				$addr = preg_replace( '/^mailto:/i', '', (string) $part );
				if ( is_string( $addr ) && is_email( $addr ) ) {
					$emails[] = $addr;
				}
			}
		}

		$tel = '';
		if ( '' !== $phone ) {
			$digits = preg_replace( '/\s+/', '', $phone );
			$tel    = str_starts_with( $phone, 'tel:' ) ? $phone : 'tel:' . ( is_string( $digits ) ? $digits : $phone );
		}

		$phone_label = preg_replace( '/^tel:/', '', $phone );
		$wrap        = get_block_wrapper_attributes(
			array(
				'class' => 'wtbf-team ' . $this->surface_class( $attributes ),
				'style' => '--wtbf-team-photo-size:' . $photo_size . 'px',
			)
		);

		ob_start();
		?>
		<article <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<div class="wtbf-team__media">
				<?php if ( array() !== $images ) : ?>
					<?php foreach ( $images as $image ) : ?>
						<?php
						$image_id    = (int) ( $image['id'] ?? 0 );
						$image_url   = (string) ( $image['url'] ?? '' );
						$image_alt   = (string) ( $image['alt'] ?? '' );
						$photo_class = $image_id > 0 ? 'wtbf-team__photo wp-image-' . $image_id : 'wtbf-team__photo';
						?>
						<?php if ( '' !== $image_url ) : ?>
							<img
								class="<?php echo esc_attr( $photo_class ); ?>"
								src="<?php echo esc_url( $image_url ); ?>"
								alt="<?php echo esc_attr( $image_alt ); ?>"
								width="<?php echo (int) $photo_size; ?>"
								height="<?php echo (int) $photo_size; ?>"
								sizes="<?php echo esc_attr( $photo_size . 'px' ); ?>"
							/>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php else : ?>
					<span class="wtbf-team__media-empty" aria-hidden="true"></span>
				<?php endif; ?>
			</div>
			<h3 class="wtbf-team__name"><?php echo wp_kses_post( $name ); ?></h3>
			<p class="wtbf-team__role"><?php echo wp_kses_post( $role ); ?></p>
			<address class="wtbf-team__contact">
				<?php foreach ( $emails as $addr ) : ?>
					<a href="<?php echo esc_url( 'mailto:' . $addr, array( 'mailto' ) ); ?>"><?php echo esc_html( $addr ); ?></a>
				<?php endforeach; ?>
				<?php if ( '' !== $phone ) : ?>
					<a href="<?php echo esc_url( $tel, array( 'tel' ) ); ?>"><?php echo esc_html( is_string( $phone_label ) ? $phone_label : $phone ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $profile_url ) : ?>
					<a href="<?php echo esc_url( $profile_url ); ?>"><?php esc_html_e( 'Profile', 'wiedenroth-technologies-blockforge' ); ?></a>
				<?php endif; ?>
			</address>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Up to three photos for a team member (legacy single-image attrs still work).
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return array<int, array{id:int,url:string,alt:string}>
	 */
	private function team_images( array $attributes ): array {
		$out = array();

		$raw = isset( $attributes['images'] ) && is_array( $attributes['images'] ) ? $attributes['images'] : array();
		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) || count( $out ) >= 3 ) {
				continue;
			}

			$id  = isset( $item['id'] ) ? (int) $item['id'] : 0;
			$url = isset( $item['url'] ) ? (string) $item['url'] : '';
			$alt = isset( $item['alt'] ) ? (string) $item['alt'] : '';

			if ( $id > 0 ) {
				$src = wp_get_attachment_image_src( $id, 'large' );
				if ( is_array( $src ) ) {
					$url = (string) $src[0];
				}
				if ( '' === $alt ) {
					$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
				}
			}

			if ( '' === $url && $id < 1 ) {
				continue;
			}

			$out[] = array(
				'id'  => $id,
				'url' => $url,
				'alt' => $alt,
			);
		}

		if ( array() !== $out ) {
			return $out;
		}

		$id  = isset( $attributes['imageId'] ) ? (int) $attributes['imageId'] : 0;
		$url = isset( $attributes['imageUrl'] ) ? (string) $attributes['imageUrl'] : '';
		$alt = isset( $attributes['imageAlt'] ) ? (string) $attributes['imageAlt'] : '';

		if ( $id > 0 ) {
			$src = wp_get_attachment_image_src( $id, 'large' );
			if ( is_array( $src ) ) {
				$url = (string) $src[0];
			}
			if ( '' === $alt ) {
				$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			}
		}

		if ( '' === $url && $id < 1 ) {
			return array();
		}

		return array(
			array(
				'id'  => $id,
				'url' => $url,
				'alt' => $alt,
			),
		);
	}

	/**
	 * Server render for downloads so size and MIME stay current.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_downloads_list( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$items   = $this->download_list_items( $attributes, $block );
		$columns = isset( $attributes['columns'] ) ? (int) $attributes['columns'] : 1;
		$cols    = 2 === $columns ? ' wtbf-downloads--cols-2' : '';
		$wrap    = get_block_wrapper_attributes(
			array(
				'class' => 'wtbf-downloads ' . $this->surface_class( $attributes ) . $cols,
			)
		);

		ob_start();
		?>
		<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<ul class="wtbf-downloads__list">
				<?php foreach ( $items as $item ) : ?>
					<?php
					if ( ! is_array( $item ) ) {
						continue;
					}
					$id          = isset( $item['id'] ) ? (int) $item['id'] : 0;
					$label       = isset( $item['label'] ) ? trim( wp_strip_all_tags( (string) $item['label'] ) ) : '';
					$description = isset( $item['description'] ) ? trim( (string) $item['description'] ) : '';
					$url         = $id > 0 ? (string) wp_get_attachment_url( $id ) : '';
					if ( '' === $url && isset( $item['url'] ) ) {
						$url = (string) $item['url'];
					}
					if ( '' === $url ) {
						continue;
					}

					$file    = $id > 0 ? get_attached_file( $id ) : ( isset( $item['filename'] ) ? (string) $item['filename'] : '' );
					$mime    = $id > 0 ? (string) get_post_mime_type( $id ) : ( isset( $item['mime'] ) ? (string) $item['mime'] : '' );
					$type    = $this->type_label( $mime, is_string( $file ) ? $file : '' );
					$size    = $id > 0 ? $this->readable_size( $id ) : '';
					$default = $id > 0 ? get_the_title( $id ) : '';
					$text    = '' !== $label ? $label : (string) $default;
					$meta    = trim( $type . ( '' !== $size ? ', ' . $size : '' ) );
					?>
					<li class="wtbf-downloads__item">
						<div class="wtbf-downloads__copy">
							<p class="wtbf-downloads__label"><?php echo esc_html( $text ); ?></p>
							<?php if ( '' !== $description ) : ?>
								<p class="wtbf-downloads__description"><?php echo esc_html( $description ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $meta ) : ?>
								<p class="wtbf-downloads__meta"><?php echo esc_html( $meta ); ?></p>
							<?php endif; ?>
						</div>
						<a class="wtbf-downloads__button" href="<?php echo esc_url( $url ); ?>" download>
							<svg class="wtbf-downloads__icon" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
								<path fill="currentColor" d="M8 1.25a.75.75 0 0 1 .75.75v6.19l2.22-2.22a.75.75 0 1 1 1.06 1.06l-3.5 3.5a.75.75 0 0 1-1.06 0l-3.5-3.5a.75.75 0 0 1 1.06-1.06l2.22 2.22V2A.75.75 0 0 1 8 1.25ZM2.75 11a.75.75 0 0 1 .75.75V13h9v-1.25a.75.75 0 0 1 1.5 0V13.5A1.5 1.5 0 0 1 12.5 15h-9A1.5 1.5 0 0 1 2 13.5v-1.75a.75.75 0 0 1 .75-.75Z" />
							</svg>
							<?php esc_html_e( 'Download', 'wiedenroth-technologies-blockforge' ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Downloads from inner blocks, or the legacy items attribute.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return list<array<string, mixed>>
	 */
	private function download_list_items( array $attributes, mixed $block ): array {
		$items = array();
		if ( $block instanceof WP_Block ) {
			foreach ( $block->inner_blocks as $inner ) {
				if ( $inner instanceof WP_Block && 'wt/download-item' === $inner->name && is_array( $inner->attributes ) ) {
					$items[] = $inner->attributes;
				}
			}
		}
		if ( array() !== $items ) {
			return $items;
		}

		return isset( $attributes['items'] ) && is_array( $attributes['items'] ) ? $attributes['items'] : array();
	}


	/**
	 * Display size for the team photo (square, CSS crop).
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private function team_photo_size( array $attributes ): int {
		$size = isset( $attributes['photoSize'] ) ? (int) $attributes['photoSize'] : 70;
		if ( $size < 1 ) {
			$size = 70;
		}

		return min( 240, max( 40, $size ) );
	}

	/**
	 * Navy or footer-glass surface class.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private function surface_class( array $attributes ): string {
		return ( isset( $attributes['surface'] ) && 'glass' === $attributes['surface'] )
			? 'wtbf-surface--glass'
			: 'wtbf-surface--navy';
	}

	/**
	 * Menu choices for the nav-cards block editor (locations + menus).
	 *
	 * @return array<int, array{label:string,value:string}>
	 */
	public static function editor_nav_menu_options(): array {
		$options   = array(
			array(
				'label' => __( '— Select —', 'wiedenroth-technologies-blockforge' ),
				'value' => '',
			),
		);
		$locations = get_registered_nav_menus();
		if ( is_array( $locations ) ) {
			foreach ( $locations as $slug => $label ) {
				$slug = sanitize_key( (string) $slug );
				if ( '' === $slug ) {
					continue;
				}
				$options[] = array(
					'label' => sprintf(
						/* translators: 1: menu location label, 2: location slug */
						__( 'Location: %1$s (%2$s)', 'wiedenroth-technologies-blockforge' ),
						(string) $label,
						$slug
					),
					'value' => $slug,
				);
			}
		}

		$menus = wp_get_nav_menus();
		if ( is_array( $menus ) ) {
			foreach ( $menus as $menu ) {
				if ( ! $menu instanceof WP_Term ) {
					continue;
				}
				$options[] = array(
					'label' => sprintf(
						/* translators: %s: navigation menu name */
						__( 'Menu: %s', 'wiedenroth-technologies-blockforge' ),
						(string) $menu->name
					),
					'value' => 'menu_' . (int) $menu->term_id,
				);
			}
		}

		return $options;
	}

	/**
	 * Resolve a nav-cards location attribute to a menu term ID.
	 *
	 * Supports theme locations, menu_<id> values, and legacy location slugs
	 * (including membergate_* when still registered).
	 */
	private function resolve_nav_menu_id( string $location ): int {
		$location = sanitize_key( $location );
		if ( '' === $location ) {
			return 0;
		}

		if ( str_starts_with( $location, 'menu_' ) ) {
			$menu_id = absint( substr( $location, 5 ) );
			return $menu_id > 0 ? $menu_id : 0;
		}

		$locations = get_nav_menu_locations();
		if ( isset( $locations[ $location ] ) ) {
			return (int) $locations[ $location ];
		}

		return 0;
	}

	/**
	 * Cards from a registered menu location or a specific menu.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_nav_cards( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$location     = isset( $attributes['location'] ) ? sanitize_key( (string) $attributes['location'] ) : '';
		$columns      = isset( $attributes['columns'] ) ? (int) $attributes['columns'] : 3;
		$columns      = min( 4, max( 1, $columns ) );
		$skip_current = ! isset( $attributes['skipCurrent'] ) || (bool) $attributes['skipCurrent'];
		$menu_id = $this->resolve_nav_menu_id( $location );
		$items   = $menu_id > 0 ? wp_get_nav_menu_items( $menu_id ) : false;
		$items   = is_array( $items ) ? $items : array();
		if ( array() !== $items && function_exists( '_wp_menu_item_classes_by_context' ) ) {
			_wp_menu_item_classes_by_context( $items );
		}
		/**
		 * Filters nav menu items used by BlockForge nav cards (prefixed; do not call core hooks).
		 *
		 * @param array<int, WP_Post|mixed> $items   Menu items from wp_get_nav_menu_items().
		 * @param object                    $args    Menu context (menu term ID).
		 */
		$items = apply_filters(
			'wtbf_nav_menu_objects',
			$items,
			(object) array(
				'menu' => $menu_id,
			)
		);
		$items = is_array( $items ) ? $items : array();

		$current = $skip_current ? $this->nav_current_url() : '';
		$cards   = array();
		foreach ( $items as $item ) {
			if ( ! $item instanceof WP_Post ) {
				continue;
			}
			if ( (int) $item->menu_item_parent > 0 ) {
				continue;
			}
			$url = isset( $item->url ) ? (string) $item->url : '';
			if ( '' === $url || '#' === $url ) {
				continue;
			}
			if ( '' !== $current && $this->nav_urls_match( $url, $current ) ) {
				continue;
			}
			$label = isset( $item->title ) ? wp_strip_all_tags( (string) $item->title ) : '';
			if ( '' === $label ) {
				continue;
			}
			$icon    = $this->nav_icon_key( (array) $item->classes, $url );
			$cards[] = array(
				'url'   => $url,
				'label' => $label,
				'icon'  => $icon,
			);
		}

		if ( array() === $cards ) {
			return '';
		}

		$wrap = get_block_wrapper_attributes(
			array(
				'class' => 'wtbf-nav-cards',
				'style' => '--wtbf-cols:' . $columns,
			)
		);

		ob_start();
		?>
		<nav <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-label="<?php esc_attr_e( 'Sections', 'wiedenroth-technologies-blockforge' ); ?>">
			<ul class="wtbf-nav-cards__list">
				<?php foreach ( $cards as $card ) : ?>
					<li>
						<a class="wtbf-nav-cards__item" href="<?php echo esc_url( $card['url'] ); ?>">
							<span class="wtbf-nav-cards__icon" aria-hidden="true"><?php echo $this->nav_icon_svg( $card['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="wtbf-nav-cards__label"><?php echo esc_html( $card['label'] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Parent page plus its children as compact navigation.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_page_nav( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$hub_id = $this->page_nav_hub_id( $attributes, $block );
		if ( $hub_id < 1 ) {
			return '';
		}

		$hub = get_post( $hub_id );
		if ( ! $hub instanceof WP_Post || 'page' !== $hub->post_type || 'publish' !== $hub->post_status ) {
			return '';
		}

		$children = get_pages(
			array(
				'parent'      => $hub_id,
				'sort_column' => 'menu_order,post_title',
				'post_status' => 'publish',
			)
		);
		$children = is_array( $children ) ? $children : array();
		if ( array() === $children ) {
			return '';
		}

		$include_parent = ! array_key_exists( 'includeParent', $attributes ) || (bool) $attributes['includeParent'];
		$current_id     = $this->page_nav_current_id( $block );
		$items          = array();

		if ( $include_parent ) {
			$label = isset( $attributes['parentLabel'] ) ? trim( wp_strip_all_tags( (string) $attributes['parentLabel'] ) ) : '';
			if ( '' === $label ) {
				$label = $hub->post_title;
			}
			$items[] = array(
				'id'    => $hub_id,
				'url'   => (string) get_permalink( $hub ),
				'label' => $label,
			);
		}

		foreach ( $children as $child ) {
			if ( ! $child instanceof WP_Post ) {
				continue;
			}
			$items[] = array(
				'id'    => (int) $child->ID,
				'url'   => (string) get_permalink( $child ),
				'label' => $child->post_title,
			);
		}

		if ( array() === $items ) {
			return '';
		}

		$wrap = get_block_wrapper_attributes(
			array(
				'class' => 'wtbf-page-nav',
			)
		);

		ob_start();
		?>
		<nav <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-label="<?php echo esc_attr( $hub->post_title ); ?>">
			<ul class="wtbf-page-nav__list">
				<?php foreach ( $items as $item ) : ?>
					<?php
					$is_current = $current_id > 0 && (int) $item['id'] === $current_id;
					?>
					<li>
						<?php if ( $is_current ) : ?>
							<span class="wtbf-page-nav__item is-current" aria-current="page"><?php echo esc_html( $item['label'] ); ?></span>
						<?php else : ?>
							<a class="wtbf-page-nav__item" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Hub page for the section nav: explicit page, current page if it has children, otherwise its parent.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	private function page_nav_hub_id( array $attributes, mixed $block ): int {
		$mode = isset( $attributes['parentMode'] ) ? sanitize_key( (string) $attributes['parentMode'] ) : 'auto';
		if ( 'page' === $mode ) {
			return isset( $attributes['parentId'] ) ? max( 0, (int) $attributes['parentId'] ) : 0;
		}

		$current = $this->page_nav_current_id( $block );
		if ( $current < 1 ) {
			return 0;
		}

		$kids = get_pages(
			array(
				'parent'      => $current,
				'number'      => 1,
				'post_status' => 'publish',
			)
		);
		if ( is_array( $kids ) && array() !== $kids ) {
			return $current;
		}

		$parent = (int) get_post_field( 'post_parent', $current );

		return $parent > 0 ? $parent : $current;
	}

	/**
	 * @param mixed $block Block instance.
	 */
	private function page_nav_current_id( mixed $block ): int {
		$id = 0;
		if ( $block instanceof WP_Block ) {
			$id = (int) ( $block->context['postId'] ?? 0 );
		}
		if ( $id < 1 ) {
			$id = (int) get_the_ID();
		}
		if ( $id < 1 && isset( $_REQUEST['post_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$id = absint( wp_unslash( $_REQUEST['post_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		return $id;
	}

	/**
	 * Editable link cards (icon, headline, text, URL).
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_link_cards( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$columns    = isset( $attributes['columns'] ) ? (int) $attributes['columns'] : 3;
		$columns    = min( 4, max( 1, $columns ) );
		$show_icons = ! array_key_exists( 'showIcons', $attributes ) || (bool) $attributes['showIcons'];
		$cards      = array();

		if ( $block instanceof WP_Block ) {
			foreach ( $block->inner_blocks as $inner ) {
				if ( ! $inner instanceof WP_Block || 'wt/link-card' !== $inner->name || ! is_array( $inner->attributes ) ) {
					continue;
				}
				$headline = isset( $inner->attributes['headline'] ) ? trim( wp_strip_all_tags( (string) $inner->attributes['headline'] ) ) : '';
				$text     = isset( $inner->attributes['text'] ) ? trim( wp_strip_all_tags( (string) $inner->attributes['text'] ) ) : '';
				$url      = isset( $inner->attributes['url'] ) ? esc_url_raw( (string) $inner->attributes['url'] ) : '';
				$icon     = isset( $inner->attributes['icon'] ) ? sanitize_key( (string) $inner->attributes['icon'] ) : 'link';
				if ( '' === $headline && '' === $url ) {
					continue;
				}
				$cards[] = array(
					'icon'     => '' !== $icon ? $icon : 'link',
					'headline' => $headline,
					'text'     => $text,
					'url'      => is_string( $url ) ? $url : '',
				);
			}
		}

		if ( array() === $cards ) {
			return '';
		}

		$wrap = get_block_wrapper_attributes(
			array(
				'class' => 'wtbf-link-cards' . ( $show_icons ? '' : ' wtbf-link-cards--plain' ),
				'style' => '--wtbf-cols:' . $columns,
			)
		);

		ob_start();
		?>
		<nav <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-label="<?php esc_attr_e( 'Links', 'wiedenroth-technologies-blockforge' ); ?>">
			<ul class="wtbf-link-cards__list">
				<?php foreach ( $cards as $card ) : ?>
					<li>
						<?php if ( '' !== $card['url'] ) : ?>
							<a class="wtbf-link-card__item" href="<?php echo esc_url( $card['url'] ); ?>">
								<?php echo $this->link_card_inner( $card, $show_icons ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						<?php else : ?>
							<div class="wtbf-link-card__item">
								<?php echo $this->link_card_inner( $card, $show_icons ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Icon, title and text for one link card.
	 *
	 * @param array{icon:string,headline:string,text:string} $card       Card.
	 * @param bool                                          $show_icons Whether to render the icon.
	 */
	private function link_card_inner( array $card, bool $show_icons = true ): string {
		ob_start();
		?>
		<?php if ( $show_icons ) : ?>
		<span class="wtbf-link-card__icon" aria-hidden="true"><?php echo $this->nav_icon_svg( $card['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<?php endif; ?>
		<?php if ( '' !== $card['headline'] ) : ?>
			<span class="wtbf-link-card__title"><?php echo esc_html( $card['headline'] ); ?></span>
		<?php endif; ?>
		<?php if ( '' !== $card['text'] ) : ?>
			<span class="wtbf-link-card__text"><?php echo esc_html( $card['text'] ); ?></span>
		<?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * File cards with dialog preview.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_file_cards( array $attributes, string $content = '', $block = null ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$items   = $this->file_card_items( $attributes, $block );
		$columns = isset( $attributes['columns'] ) ? (int) $attributes['columns'] : 4;
		$columns = min( 4, max( 1, $columns ) );
		$preview = ! array_key_exists( 'preview', $attributes ) || (bool) $attributes['preview'];
		$cards   = array();

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$id  = isset( $item['id'] ) ? (int) $item['id'] : 0;
			$url = $id > 0 ? (string) wp_get_attachment_url( $id ) : '';
			if ( '' === $url && isset( $item['url'] ) ) {
				$url = (string) $item['url'];
			}
			$label = isset( $item['label'] ) ? trim( wp_strip_all_tags( (string) $item['label'] ) ) : '';
			if ( '' === $label && $id > 0 ) {
				$label = (string) get_the_title( $id );
			}
			$image_id  = isset( $item['imageId'] ) ? (int) $item['imageId'] : 0;
			$image_url = isset( $item['imageUrl'] ) ? (string) $item['imageUrl'] : '';
			$image     = '';
			if ( $image_id > 0 ) {
				$image = wp_get_attachment_image(
					$image_id,
					'medium',
					false,
					array(
						'alt'      => $label,
						'loading'  => 'lazy',
						'decoding' => 'async',
					)
				);
				$image = is_string( $image ) ? $image : '';
			}
			if ( '' === $image && '' !== $image_url ) {
				$image = sprintf(
					'<img src="%s" alt="%s" loading="lazy" decoding="async" />',
					esc_url( $image_url ),
					esc_attr( $label )
				);
			}
			$link = isset( $item['linkUrl'] ) ? esc_url_raw( trim( (string) $item['linkUrl'] ) ) : '';
			if ( $preview && '' === $url && '' === $link ) {
				continue;
			}
			if ( ! $preview && '' === $image ) {
				continue;
			}
			$file = $id > 0 ? get_attached_file( $id ) : ( isset( $item['filename'] ) ? (string) $item['filename'] : '' );
			$mime = $id > 0 ? (string) get_post_mime_type( $id ) : ( isset( $item['mime'] ) ? (string) $item['mime'] : '' );
			$type = $this->type_label( $mime, is_string( $file ) ? $file : '' );
			$size = $id > 0 ? $this->readable_size( $id ) : '';
			$meta = $preview ? trim( $type . ( '' !== $size ? ', ' . $size : '' ) ) : '';
			$cards[] = array(
				'url'     => $url,
				'label'   => $label,
				'image'   => $image,
				'meta'    => $meta,
				'link'    => $link,
				'new_tab' => ! empty( $item['linkNewTab'] ),
			);
		}

		if ( array() === $cards ) {
			return '';
		}

		$title_id = wp_unique_id( 'wtbf-files-title-' );
		$wrap     = get_block_wrapper_attributes(
			array(
				'class' => 'wtbf-files' . ( $preview ? '' : ' wtbf-files--covers' ),
				'style' => '--wtbf-cols:' . $columns,
			)
		);

		ob_start();
		?>
		<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<ul class="wtbf-files__list">
				<?php foreach ( $cards as $card ) : ?>
					<li class="wtbf-files__card">
						<?php if ( $preview && '' !== $card['link'] ) : ?>
							<a class="wtbf-files__cover-link"<?php echo $this->file_card_link_attrs( $card ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
								<span class="wtbf-files__cover">
									<?php if ( '' !== $card['image'] ) : ?>
										<?php echo $card['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<?php else : ?>
										<span class="wtbf-files__placeholder"><?php esc_html_e( 'PDF', 'wiedenroth-technologies-blockforge' ); ?></span>
									<?php endif; ?>
								</span>
							</a>
						<?php elseif ( $preview ) : ?>
							<a class="wtbf-files__cover-link wtbf-files__open" href="<?php echo esc_url( $card['url'] ); ?>" data-file-title="<?php echo esc_attr( $card['label'] ); ?>">
								<span class="wtbf-files__cover">
									<?php if ( '' !== $card['image'] ) : ?>
										<?php echo $card['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<?php else : ?>
										<span class="wtbf-files__placeholder"><?php esc_html_e( 'PDF', 'wiedenroth-technologies-blockforge' ); ?></span>
									<?php endif; ?>
								</span>
							</a>
						<?php elseif ( '' !== $card['link'] ) : ?>
							<a class="wtbf-files__cover-link"<?php echo $this->file_card_link_attrs( $card ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
								<span class="wtbf-files__cover">
									<?php echo $card['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
							</a>
						<?php else : ?>
							<span class="wtbf-files__cover">
								<?php echo $card['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
						<?php endif; ?>
						<div class="wtbf-files__body">
							<?php if ( ! $preview && '' !== $card['link'] ) : ?>
								<a class="wtbf-files__label"<?php echo $this->file_card_link_attrs( $card ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $card['label'] ); ?></a>
							<?php else : ?>
								<span class="wtbf-files__label"><?php echo esc_html( $card['label'] ); ?></span>
							<?php endif; ?>
							<?php if ( $preview && '' !== $card['meta'] ) : ?>
								<span class="wtbf-files__meta"><?php echo esc_html( $card['meta'] ); ?></span>
							<?php endif; ?>
							<?php if ( $preview ) : ?>
								<div class="wtbf-files__actions">
									<?php if ( '' !== $card['link'] ) : ?>
										<a class="wtbf-files__button"<?php echo $this->file_card_link_attrs( $card ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'Open', 'wiedenroth-technologies-blockforge' ); ?></a>
									<?php else : ?>
										<a class="wtbf-files__button wtbf-files__open" href="<?php echo esc_url( $card['url'] ); ?>" data-file-title="<?php echo esc_attr( $card['label'] ); ?>"><?php esc_html_e( 'Open', 'wiedenroth-technologies-blockforge' ); ?></a>
									<?php endif; ?>
									<?php if ( '' !== $card['url'] ) : ?>
										<a class="wtbf-files__button" href="<?php echo esc_url( $card['url'] ); ?>" download><?php esc_html_e( 'Download', 'wiedenroth-technologies-blockforge' ); ?></a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $preview ) : ?>
			<dialog class="wtbf-files__dialog" aria-labelledby="<?php echo esc_attr( $title_id ); ?>">
				<div class="wtbf-files__dialog-bar">
					<p class="wtbf-files__dialog-title" id="<?php echo esc_attr( $title_id ); ?>"></p>
					<a class="wtbf-files__dialog-link" href="#" download><?php esc_html_e( 'Download', 'wiedenroth-technologies-blockforge' ); ?></a>
					<button type="button" class="wtbf-files__close"><?php esc_html_e( 'Close', 'wiedenroth-technologies-blockforge' ); ?></button>
				</div>
				<iframe class="wtbf-files__frame" title="<?php esc_attr_e( 'File preview', 'wiedenroth-technologies-blockforge' ); ?>"></iframe>
			</dialog>
			<?php endif; ?>
		</div>
		<?php
		$html = (string) ob_get_clean();

		return $preview ? $this->enhance_file_cards( $html ) : $html;
	}

	/**
	 * Attributes (href, optional new tab) for a file card with a custom link.
	 *
	 * @param array<string, mixed> $card Card data.
	 */
	private function file_card_link_attrs( array $card ): string {
		$attrs = ' href="' . esc_url( (string) $card['link'] ) . '"';
		if ( ! empty( $card['new_tab'] ) ) {
			$attrs .= ' target="_blank" rel="noopener noreferrer"';
		}
		return $attrs;
	}

	/**
	 * Cards from inner blocks, or the legacy items attribute.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return list<array<string, mixed>>
	 */
	private function file_card_items( array $attributes, mixed $block ): array {
		$items = array();
		if ( $block instanceof WP_Block ) {
			foreach ( $block->inner_blocks as $inner ) {
				if ( $inner instanceof WP_Block && 'wt/file-card' === $inner->name && is_array( $inner->attributes ) ) {
					$items[] = $inner->attributes;
				}
			}
		}
		if ( array() !== $items ) {
			return $items;
		}

		return isset( $attributes['items'] ) && is_array( $attributes['items'] ) ? $attributes['items'] : array();
	}

	/**
	 * Interactivity directives for the file-card dialog.
	 */
	private function enhance_file_cards( string $content ): string {
		if ( '' === $content || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}

		$processor = new \WP_HTML_Tag_Processor( $content );
		if ( ! $processor->next_tag( array( 'class_name' => 'wtbf-files' ) ) ) {
			return $content;
		}
		$processor->set_attribute( 'data-wp-interactive', 'wt/file-cards' );
		$processor->set_attribute(
			'data-wp-context',
			wp_json_encode(
				array(
					'openUrl'   => '',
					'openTitle' => '',
				)
			)
		);

		$processor = new \WP_HTML_Tag_Processor( $processor->get_updated_html() );
		while ( $processor->next_tag( array( 'class_name' => 'wtbf-files__open' ) ) ) {
			$processor->set_attribute( 'data-wp-on--click', 'actions.open' );
		}

		$processor = new \WP_HTML_Tag_Processor( $processor->get_updated_html() );
		if ( $processor->next_tag( array( 'class_name' => 'wtbf-files__dialog' ) ) ) {
			$processor->set_attribute( 'data-wp-watch', 'callbacks.syncDialog' );
			$processor->set_attribute( 'data-wp-on--close', 'actions.close' );
			$processor->set_attribute( 'data-wp-on--click', 'actions.backdrop' );
		}

		$processor = new \WP_HTML_Tag_Processor( $processor->get_updated_html() );
		if ( $processor->next_tag( array( 'class_name' => 'wtbf-files__dialog-title' ) ) ) {
			$processor->set_attribute( 'data-wp-text', 'state.previewTitle' );
		}

		$processor = new \WP_HTML_Tag_Processor( $processor->get_updated_html() );
		if ( $processor->next_tag( array( 'class_name' => 'wtbf-files__dialog-link' ) ) ) {
			$processor->set_attribute( 'data-wp-bind--href', 'state.previewUrl' );
		}

		$processor = new \WP_HTML_Tag_Processor( $processor->get_updated_html() );
		if ( $processor->next_tag( array( 'class_name' => 'wtbf-files__close' ) ) ) {
			$processor->set_attribute( 'data-wp-on--click', 'actions.close' );
		}

		$processor = new \WP_HTML_Tag_Processor( $processor->get_updated_html() );
		if ( $processor->next_tag( array( 'class_name' => 'wtbf-files__frame' ) ) ) {
			$processor->set_attribute( 'data-wp-bind--src', 'state.previewUrl' );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Canonical URL of the current request.
	 */
	private function nav_current_url(): string {
		if ( is_singular() ) {
			$link = get_permalink();
			return is_string( $link ) ? $link : '';
		}
		// Optional membership-plugin account route when present on the same site.
		if ( get_query_var( 'membergate_account' ) && class_exists( 'MemberGate_Options' ) && method_exists( 'MemberGate_Options', 'account_url' ) ) {
			return (string) MemberGate_Options::account_url();
		}

		return '';
	}

	/**
	 * Whether two URLs point to the same path.
	 */
	private function nav_urls_match( string $a, string $b ): bool {
		$pa = wp_parse_url( $a, PHP_URL_PATH );
		$pb = wp_parse_url( $b, PHP_URL_PATH );
		$pa = is_string( $pa ) ? untrailingslashit( $pa ) : '';
		$pb = is_string( $pb ) ? untrailingslashit( $pb ) : '';

		return '' !== $pa && $pa === $pb;
	}

	/**
	 * Icon slug from menu CSS classes or URL.
	 *
	 * @param array<int, mixed> $classes Menu item classes.
	 */
	private function nav_icon_key( array $classes, string $url ): string {
		foreach ( $classes as $class ) {
			if ( ! is_string( $class ) || ! str_starts_with( $class, 'wtbf-icon-' ) ) {
				continue;
			}
			$key = substr( $class, 10 );
			if ( '' !== $key ) {
				return $key;
			}
		}

		$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( str_contains( $path, 'news' ) || str_contains( $path, 'aktuelles' ) || str_contains( $path, 'blog' ) ) {
			return 'news';
		}
		if ( str_contains( $path, 'mail' ) || str_contains( $path, 'newsletter' ) ) {
			return 'mail';
		}
		if ( str_contains( $path, 'magazine' ) || str_contains( $path, 'magazin' ) || str_contains( $path, 'book' ) ) {
			return 'book';
		}
		if ( str_contains( $path, 'file' ) || str_contains( $path, 'download' ) || str_contains( $path, 'protokoll' ) ) {
			return 'file';
		}
		if ( str_contains( $path, 'media' ) || str_contains( $path, 'mediathek' ) || str_contains( $path, 'gallery' ) ) {
			return 'archive';
		}
		if ( str_contains( $path, 'discount' ) || str_contains( $path, 'offer' ) ) {
			return 'tag';
		}
		if ( str_contains( $path, 'account' ) || str_contains( $path, 'profile' ) || str_contains( $path, 'konto' ) ) {
			return 'user';
		}
		if ( str_contains( $path, 'comment' ) || str_contains( $path, 'kommentar' ) ) {
			return 'chat';
		}
		if ( preg_match( '#/(home|start)/?$#', $path ) ) {
			return 'home';
		}

		return 'link';
	}

	/**
	 * Inline icon for a nav card.
	 */
	private function nav_icon_svg( string $key ): string {
		$icons = array(
			'news'    => '<path d="M4 5h12v14H4zM16 8h4v11h-4M7 9h6M7 13h6M7 17h4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'mail'    => '<path d="M4 7h16v10H4zM4 7l8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'book'    => '<path d="M5 5h6a3 3 0 0 1 3 3v11H8a3 3 0 0 0-3 3V5zM14 8h5v11h-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'file'    => '<path d="M7 3h7l5 5v13H7zM14 3v5h5M9 13h6M9 17h4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'archive' => '<path d="M4 6h16v4H4zM6 10v8h12v-8M9 14h6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'tag'     => '<path d="M4 12 12 4h7v7l-8 8-7-7zM16 8h.01" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'user'    => '<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM5 20a7 7 0 0 1 14 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'chat'    => '<path d="M5 6h14v10H9l-4 3V6z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'home'    => '<path d="m3 11 9-8 9 8M6 10v10h12V10" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
			'link'    => '<path d="M9 12h6M8 8H7a4 4 0 0 0 0 8h1M16 8h1a4 4 0 0 1 0 8h-1" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
		);
		$path = $icons[ $key ] ?? $icons['link'];

		return '<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
	}

	/**
	 * Human-readable type from MIME / extension.
	 *
	 * @param string $mime MIME type.
	 * @param string $file Absolute file path.
	 */
	private function type_label( string $mime, string $file ): string {
		$map = array(
			'application/pdf'                                                         => 'PDF',
			'application/msword'                                                      => 'DOC',
			'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'DOCX',
			'application/vnd.ms-excel'                                                => 'XLS',
			'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'       => 'XLSX',
			'application/zip'                                                         => 'ZIP',
			'application/x-zip-compressed'                                            => 'ZIP',
			'text/plain'                                                              => 'TXT',
			'image/jpeg'                                                              => 'JPG',
			'image/png'                                                               => 'PNG',
		);

		if ( isset( $map[ $mime ] ) ) {
			return $map[ $mime ];
		}

		$ext = $file ? strtoupper( (string) pathinfo( $file, PATHINFO_EXTENSION ) ) : '';
		return '' !== $ext ? $ext : __( 'File', 'wiedenroth-technologies-blockforge' );
	}

	/**
	 * Attachment size, e.g. "2,3 MB".
	 *
	 * @param int $id Attachment ID.
	 */
	private function readable_size( int $id ): string {
		$path = get_attached_file( $id );
		if ( ! is_string( $path ) || ! is_readable( $path ) ) {
			return '';
		}

		$bytes = filesize( $path );
		if ( ! is_int( $bytes ) || $bytes < 0 ) {
			return '';
		}

		$units  = array( 'B', 'KB', 'MB', 'GB' );
		$power  = $bytes > 0 ? (int) floor( log( $bytes, 1024 ) ) : 0;
		$power  = min( $power, count( $units ) - 1 );
		$value  = $bytes / ( 1024 ** $power );
		$locale = function_exists( 'number_format_i18n' ) ? number_format_i18n( $value, $power > 0 ? 1 : 0 ) : (string) round( $value, 1 );

		return $locale . ' ' . $units[ $power ];
	}
}
