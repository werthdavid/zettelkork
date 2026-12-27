<?php
/**
 * Server-side rendering of the zettelkork/latest block.
 *
 * @var array<string, mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

// Latest::render() already returns fully escaped markup.
$zettelkork_latest = \Zettelkork\Latest::render(
	array(
		'board'     => (string) ( $attributes['board'] ?? '' ),
		'count'     => (int) ( $attributes['count'] ?? 5 ),
		'show_date' => (bool) ( $attributes['showDate'] ?? true ),
	)
);
if ( '' === $zettelkork_latest ) {
	return; // e.g. unknown board for a non-admin: no empty wrapper.
}
echo '<div ' . get_block_wrapper_attributes() . '>' . $zettelkork_latest . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
