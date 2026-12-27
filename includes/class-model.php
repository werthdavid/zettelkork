<?php
namespace Korkwand;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the post type `korkwand_pin`, the taxonomy `korkwand_board` and post/term meta.
 */
final class Model {

	public static function register(): void {
		register_post_type(
			'korkwand_pin',
			array(
				'labels'          => array(
					'name'          => __( 'Notes', 'zettelkork' ),
					'singular_name' => __( 'Note', 'zettelkork' ),
					'menu_name'     => __( 'Korkwand', 'zettelkork' ),
					'all_items'     => __( 'All Notes', 'zettelkork' ),
					'add_new_item'  => __( 'Add New Note', 'zettelkork' ),
					'edit_item'     => __( 'Edit Note', 'zettelkork' ),
					'search_items'  => __( 'Search Notes', 'zettelkork' ),
					'not_found'     => __( 'No notes found.', 'zettelkork' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'supports'        => array( 'title', 'author', 'thumbnail' ),
				'capability_type' => array( 'korkwand_pin', 'korkwand_pins' ),
				// Notes are created only in the front end; in the back end they can be reviewed, edited and deleted.
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
				'menu_icon'       => 'dashicons-sticky',
			)
		);

		register_taxonomy(
			'korkwand_board',
			'korkwand_pin',
			array(
				'labels'            => array(
					'name'                       => __( 'Boards', 'zettelkork' ),
					'singular_name'              => __( 'Board', 'zettelkork' ),
					'menu_name'                  => __( 'Boards', 'zettelkork' ),
					'all_items'                  => __( 'All Boards', 'zettelkork' ),
					'edit_item'                  => __( 'Edit Board', 'zettelkork' ),
					'view_item'                  => __( 'View Board', 'zettelkork' ),
					'update_item'                => __( 'Update Board', 'zettelkork' ),
					'add_new_item'               => __( 'Add New Board', 'zettelkork' ),
					'new_item_name'              => __( 'New Board Name', 'zettelkork' ),
					'search_items'               => __( 'Search Boards', 'zettelkork' ),
					'popular_items'              => __( 'Popular Boards', 'zettelkork' ),
					'separate_items_with_commas' => __( 'Separate boards with commas', 'zettelkork' ),
					'add_or_remove_items'        => __( 'Add or remove boards', 'zettelkork' ),
					'choose_from_most_used'      => __( 'Choose from the most used boards', 'zettelkork' ),
					'not_found'                  => __( 'No boards found.', 'zettelkork' ),
					'no_terms'                   => __( 'No boards', 'zettelkork' ),
					'items_list'                 => __( 'Boards list', 'zettelkork' ),
					'items_list_navigation'      => __( 'Boards list navigation', 'zettelkork' ),
					'back_to_items'              => __( '&larr; Go to Boards', 'zettelkork' ),
					'item_updated'               => __( 'Board updated.', 'zettelkork' ),
					'item_added'                 => __( 'Board added.', 'zettelkork' ),
					'item_deleted'               => __( 'Board deleted.', 'zettelkork' ),
				),
				'hierarchical'      => false,
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => false,
				'capabilities'      => array(
					'manage_terms' => 'manage_options',
					'edit_terms'   => 'manage_options',
					'delete_terms' => 'manage_options',
					'assign_terms' => 'manage_options',
				),
			)
		);

		$post_meta = array(
			'_korkwand_type'     => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_key',
			),
			'_korkwand_x'        => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'_korkwand_y'        => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'_korkwand_rotation' => array(
				'type'              => 'integer',
				'sanitize_callback' => array( self::class, 'sanitize_rotation' ),
			),
			'_korkwand_sticky'   => array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
			),
		);
		foreach ( $post_meta as $key => $args ) {
			register_post_meta(
				'korkwand_pin',
				$key,
				$args + array(
					'single'       => true,
					'show_in_rest' => false,
				)
			);
		}

		$term_meta = array(
			'korkwand_lifetime_days' => 'integer',
			'korkwand_height'        => 'integer',
			'korkwand_max_pins'      => 'integer',
			'korkwand_notify'        => 'boolean',
			'korkwand_page_id'       => 'integer',
			'korkwand_auto_page_id'  => 'integer',
		);
		foreach ( $term_meta as $key => $type ) {
			register_term_meta(
				'korkwand_board',
				$key,
				array(
					'type'         => $type,
					'single'       => true,
					'show_in_rest' => false,
				)
			);
		}
	}

	/**
	 * Rotation: integer, clamped to -6..6.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function sanitize_rotation( $value ): int {
		return max( -6, min( 6, (int) $value ) );
	}
}
