<?php
namespace Zettelkork;

defined( 'ABSPATH' ) || exit;

/**
 * Rendering: shortcode [zettelkork], block zettelkork/board and HTML markup.
 *
 * Script strategy: `zettelkork-script` is an ES module (wp_register_script_module). The
 * `Zettelkork` configuration is output via a tiny classic handle `zettelkork-config`
 * (src=false + wp_add_inline_script) before the module; modules run
 * deferred, so `window.Zettelkork` is set when the module starts.
 */
final class Render {

	public static function register(): void {
		add_shortcode( 'zettelkork', array( self::class, 'shortcode' ) );
		add_action( 'init', array( self::class, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'maybe_enqueue_early' ) );
	}

	/** Register the stylesheet early (editor preview via block.json, front-end fallback). */
	public static function register_style(): void {
		if ( ! wp_style_is( 'zettelkork-style', 'registered' ) ) {
			wp_register_style( 'zettelkork-style', ZETTELKORK_URL . 'assets/css/zettelkork.css', array(), ZETTELKORK_VERSION );
		}
	}

	/**
	 * Classic themes: load the stylesheet in <head> when the post contains the shortcode or block.
	 * (avoids a flash of unstyled content). The late enqueue at render time remains as a fallback.
	 */
	public static function maybe_enqueue_early(): void {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( $post && ( has_shortcode( (string) $post->post_content, 'zettelkork' ) || has_block( 'zettelkork/board', $post ) ) ) {
			self::register_style();
			wp_enqueue_style( 'zettelkork-style' );
		}
	}

	public static function register_block(): void {
		self::register_style();
		wp_register_script(
			'zettelkork-block-editor',
			ZETTELKORK_URL . 'blocks/board/edit.js',
			array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			ZETTELKORK_VERSION,
			true
		);
		wp_set_script_translations( 'zettelkork-block-editor', 'zettelkork', ZETTELKORK_DIR . 'languages' );
		register_block_type( ZETTELKORK_DIR . 'blocks/board' );
	}

	/**
	 * @param array<string, string>|string $atts Shortcode attributes.
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'board' => '' ), (array) $atts, 'zettelkork' );
		return self::board( (string) $atts['board'] );
	}

	public static function board( string $slug ): string {
		$slug  = sanitize_title( $slug );
		$board = Boards::get( $slug );
		if ( ! $board ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="zettelkork-error">' . esc_html(
					sprintf(
						/* translators: %s: board slug */
						__( 'Board "%s" not found.', 'zettelkork' ),
						$slug
					)
				) . '</p>';
			}
			return '';
		}

		self::enqueue_assets();

		$viewer   = get_current_user_id();
		$settings = Boards::settings( $board );
		$height   = (int) $settings['height'];
		$can_post = $viewer > 0 && Permissions::can_post( $viewer );
		$id       = wp_unique_id( 'zettelkork-' );

		$out  = sprintf(
			'<div class="zettelkork" id="%s" lang="%s" data-board="%s" data-height="%d" data-can-post="%s">',
			esc_attr( $id ),
			esc_attr( get_bloginfo( 'language' ) ),
			esc_attr( $board->slug ),
			$height,
			$can_post ? '1' : '0'
		);
		if ( $can_post ) {
			$out .= '<div class="zettelkork-toolbar"><button type="button" class="zettelkork-add">' . esc_html__( '+ Add note', 'zettelkork' ) . '</button></div>';
		}
		$out .= '<div class="zettelkork-board"><div class="zettelkork-canvas" style="height:' . $height . 'px">';
		foreach ( Pins::visible( $board ) as $pin ) {
			$out .= self::pin( Pins::to_array( $pin, $viewer, $board ), $viewer > 0 );
		}
		$out .= '</div></div></div>';

		return $out;
	}

	/**
	 * @param array<string, mixed> $p Result of Pins::to_array().
	 */
	private static function pin( array $p, bool $logged_in ): string {
		$is_image = 'image' === $p['type'] && ! empty( $p['image'] );
		$classes  = 'zettelkork-pin zettelkork-pin--' . ( $is_image ? 'image' : 'postit' ) . ( $p['sticky'] ? ' zettelkork-pin--sticky' : '' );

		$out = sprintf(
			'<article %sclass="%s" data-id="%d" data-x="%d" data-y="%d" data-can-edit="%s" data-sticky="%s" style="--x:%dpx;--y:%dpx;--r:%ddeg">',
			'id="zettelkork-pin-' . (int) $p['id'] . '" ',
			esc_attr( $classes ),
			(int) $p['id'],
			(int) $p['x'],
			(int) $p['y'],
			$p['can_edit'] ? '1' : '0',
			$p['sticky'] ? '1' : '0',
			(int) $p['x'],
			(int) $p['y'],
			(int) $p['rotation']
		);

		if ( $is_image ) {
			$img  = $p['image'];
			$out .= '<figure class="zettelkork-figure"><a class="zettelkork-lightbox" href="' . esc_url( $img['full'] ) . '"><img src="' . esc_url( $img['thumb'] )
				. '" width="' . (int) $img['width'] . '" height="' . (int) $img['height']
				. '" loading="lazy" alt="' . esc_attr( $p['text'] ) . '"></a>';
			if ( '' !== $p['text'] ) {
				$out .= '<figcaption>' . esc_html( $p['text'] ) . '</figcaption>';
			}
			$out .= '</figure>';
		} else {
			$out .= '<h3>' . esc_html( $p['title'] ) . '</h3>';
			if ( '' !== $p['text'] ) {
				$out .= '<p>' . nl2br( esc_html( $p['text'] ) ) . '</p>';
			}
		}
		if ( $logged_in && isset( $p['author'] ) ) {
			$out .= '<span class="zettelkork-author">' . esc_html( $p['author'] ) . '</span>';
		}
		return $out . '</article>';
	}

	private static function enqueue_assets(): void {
		self::register_style();
		wp_enqueue_style( 'zettelkork-style' );

		if ( ! wp_script_is( 'zettelkork-config', 'registered' ) ) {
			wp_register_script( 'zettelkork-config', false, array(), ZETTELKORK_VERSION, true );
		}
		if ( ! wp_script_is( 'zettelkork-config', 'enqueued' ) ) {
			$config = array(
				'rest'     => esc_url_raw( rest_url( 'zettelkork/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'maxBytes' => Upload::max_bytes(),
				'maxLabel' => Upload::max_label(),
				'i18n'     => self::js_strings(),
			);
			wp_add_inline_script( 'zettelkork-config', 'window.Zettelkork = ' . wp_json_encode( $config ) . ';' );
			wp_enqueue_script( 'zettelkork-config' );
		}

		// Register sub-modules individually with a version and import them by module ID: the import map carries
		// ?ver=..., so browsers do not use stale sub-modules from the cache after updates.
		$deps = array();
		foreach ( array( 'i18n', 'api', 'geometry', 'hash', 'dialog', 'lightbox' ) as $name ) {
			wp_register_script_module( 'zettelkork-' . $name, ZETTELKORK_URL . 'assets/js/' . $name . '.js', array(), ZETTELKORK_VERSION );
			$deps[] = 'zettelkork-' . $name;
		}
		wp_register_script_module( 'zettelkork-script', ZETTELKORK_URL . 'assets/js/zettelkork.js', $deps, ZETTELKORK_VERSION );
		wp_enqueue_script_module( 'zettelkork-script' );
	}

	/**
	 * UI strings for the front-end JavaScript. Script modules cannot use wp_set_script_translations(),
	 * so the strings are translated here and passed via window.Zettelkork.i18n.
	 *
	 * @return array<string,string>
	 */
	private static function js_strings(): array {
		return array(
			'sessionExpired' => __( 'Session expired – please reload the page.', 'zettelkork' ),
			'networkError'   => __( 'Network error – please check your connection.', 'zettelkork' ),
			'unknownError'   => __( 'Unknown error.', 'zettelkork' ),
			'editNote'       => __( 'Edit note', 'zettelkork' ),
			'newNote'        => __( 'New note', 'zettelkork' ),
			'noteType'       => __( 'Note type', 'zettelkork' ),
			'postit'         => __( 'Post-it', 'zettelkork' ),
			'image'          => __( 'Image', 'zettelkork' ),
			'titleLabel'     => __( 'Title (required, max. 60 characters)', 'zettelkork' ),
			'textLabel'      => __( 'Text (optional, max. 300 characters)', 'zettelkork' ),
			/* translators: %s: maximum upload size in MB */
			'imageLabel'     => __( 'Image (JPEG, PNG or WebP, max. %s MB)', 'zettelkork' ),
			'captionLabel'   => __( 'Caption (optional, max. 100 characters)', 'zettelkork' ),
			'save'           => __( 'Save', 'zettelkork' ),
			'pin'            => __( 'Pin', 'zettelkork' ),
			'cancel'         => __( 'Cancel', 'zettelkork' ),
			'chooseImage'    => __( 'Please choose an image.', 'zettelkork' ),
			'imageTypeOnly'  => __( 'Only JPEG, PNG or WebP are allowed.', 'zettelkork' ),
			/* translators: %s: maximum upload size in MB */
			'imageTooLarge'  => __( 'The image is too large (maximum %s MB).', 'zettelkork' ),
			'enterTitle'     => __( 'Please enter a title.', 'zettelkork' ),
			'imageView'      => __( 'Image view', 'zettelkork' ),
			'close'          => __( 'Close', 'zettelkork' ),
			'openMenu'       => __( 'Open note menu', 'zettelkork' ),
			'noteGone'       => __( 'This note no longer exists.', 'zettelkork' ),
			'edit'           => __( 'Edit', 'zettelkork' ),
			'delete'         => __( 'Delete', 'zettelkork' ),
			'sticky'         => __( 'Sticky', 'zettelkork' ),
			'removeSticky'   => __( 'Remove sticky', 'zettelkork' ),
			'confirmDelete'  => __( 'Really delete this note?', 'zettelkork' ),
		);
	}
}
