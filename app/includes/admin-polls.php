<?php
/**
 * Polls list and export in the dashboard.
 *
 * @package PollsBlock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Add the Polls page to the Tools menu.
 */
function btwp_polls_add_admin_page() {
	add_management_page(
		__( 'Polls', 'polls-block' ),
		__( 'Polls', 'polls-block' ),
		'edit_others_posts',
		'btwp-polls',
		'btwp_polls_render_admin_page'
	);
}
add_action( 'admin_menu', 'btwp_polls_add_admin_page' );

/**
 * Find published and private posts with a poll, newest first.
 *
 * @param int $paged    Page number.
 * @param int $per_page Posts on a page.
 *
 * @return WP_Query
 */
function btwp_polls_query_posts( $paged, $per_page ) {
	return new WP_Query(
		array(
			'post_type'      => 'any',
			'post_status'    => array( 'publish', 'private' ),
			's'              => '<!-- wp:buntywp/polls-block ',
			'sentence'       => true,
			'search_columns' => array( 'post_content' ),
			'orderby'        => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'posts_per_page' => $per_page,
			'paged'          => $paged,
		)
	);
}

/**
 * Get the polls of a post with their results, if the current user can read the post.
 *
 * @param WP_Post $post Post with polls.
 *
 * @return array[] Polls with their question, status, end date and choices, as plain text.
 */
function btwp_polls_get_post_polls( $post ) {
	$polls  = array();
	$blocks = current_user_can( 'read_post', $post->ID ) ? parse_blocks( $post->post_content ) : array();

	while ( ! empty( $blocks ) ) {
		$block  = array_shift( $blocks );
		$blocks = array_merge( $block['innerBlocks'], $blocks );

		if ( 'buntywp/polls-block' !== $block['blockName'] ) {
			continue;
		}

		$attributes = $block['attrs'];
		$end_date   = $attributes['endDate'] ?? '';
		$saved      = get_post_meta( $post->ID, 'poll-' . md5( $attributes['blockId'] ?? '' ), true );
		$saved      = json_decode( wp_json_encode( $saved ), true );
		$choices    = array();

		foreach ( $attributes['options'] ?? array() as $key => $option ) {
			$choices[] = array(
				'text'  => $option['option'] ?? '',
				'votes' => absint( $saved['options'][ $key ]['votes'] ?? 0 ),
			);
		}

		$polls[] = array(
			'question' => html_entity_decode( wp_strip_all_tags( $attributes['question'] ?? '' ), ENT_QUOTES, 'UTF-8' ),
			'status'   => btwp_polls_is_poll_closed( $end_date ) ? __( 'Closed', 'polls-block' ) : __( 'Active', 'polls-block' ),
			'end_date' => $end_date,
			'choices'  => $choices,
		);
	}

	return $polls;
}

/**
 * Show the Polls page.
 */
function btwp_polls_render_admin_page() {
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the page to show.
	$query  = btwp_polls_query_posts( $paged, 20 );
	$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Polls', 'polls-block' ); ?></h1>
		<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=btwp_polls_export' ), 'btwp_polls_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'polls-block' ); ?></a>
		<hr class="wp-header-end">
		<table class="widefat striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Question', 'polls-block' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Post', 'polls-block' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'polls-block' ); ?></th>
					<th scope="col"><?php esc_html_e( 'End date', 'polls-block' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Votes', 'polls-block' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Total', 'polls-block' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $query->posts ) : ?>
					<tr><td colspan="6"><?php esc_html_e( 'No polls found.', 'polls-block' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $query->posts as $post ) : ?>
					<?php foreach ( btwp_polls_get_post_polls( $post ) as $poll ) : ?>
						<tr>
							<td><?php echo esc_html( $poll['question'] ); ?></td>
							<td><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></td>
							<td><?php echo esc_html( $poll['status'] ); ?></td>
							<td><?php echo esc_html( mysql2date( $format, $poll['end_date'] ) ); ?></td>
							<td>
								<?php foreach ( $poll['choices'] as $choice ) : ?>
									<div><?php echo esc_html( $choice['text'] . ': ' . number_format_i18n( $choice['votes'] ) ); ?></div>
								<?php endforeach; ?>
							</td>
							<td><?php echo esc_html( number_format_i18n( array_sum( wp_list_pluck( $poll['choices'], 'votes' ) ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div class="tablenav"><div class="tablenav-pages">
			<?php
			echo wp_kses_post(
				(string) paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%', admin_url( 'tools.php?page=btwp-polls' ) ),
						'format'  => '',
						'current' => $paged,
						'total'   => $query->max_num_pages,
					)
				)
			);
			?>
		</div></div>
	</div>
	<?php
}

/**
 * Download the results of all polls as a CSV file, with one row for each choice.
 */
function btwp_polls_export() {
	check_admin_referer( 'btwp_polls_export' );

	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to export polls.', 'polls-block' ), 403 );
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="polls-' . wp_date( 'Y-m-d' ) . '.csv"' );

	echo "\xEF\xBB\xBF"; // Lets Excel read the file as UTF-8.
	$file = fopen( 'php://output', 'w' );

	$rows = array(
		array(
			__( 'Question', 'polls-block' ),
			__( 'Post', 'polls-block' ),
			__( 'Address', 'polls-block' ),
			__( 'Status', 'polls-block' ),
			__( 'End date', 'polls-block' ),
			__( 'Choice', 'polls-block' ),
			__( 'Votes', 'polls-block' ),
		),
	);

	$paged = 1;

	do {
		$query = btwp_polls_query_posts( $paged, 100 );

		foreach ( $query->posts as $post ) {
			foreach ( btwp_polls_get_post_polls( $post ) as $poll ) {
				foreach ( $poll['choices'] as $choice ) {
					$rows[] = array(
						$poll['question'],
						html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
						get_permalink( $post ),
						$poll['status'],
						mysql2date( 'Y-m-d H:i', $poll['end_date'] ),
						$choice['text'],
						$choice['votes'],
					);
				}
			}
		}

		foreach ( $rows as $row ) {
			// A quote in front stops spreadsheets from running a cell as a formula.
			fputcsv( $file, preg_replace( '/^[=+\-@\t\r]/', "'$0", $row ), ',', '"', '' );
		}

		wp_cache_flush_runtime(); // Keeps memory low with many posts.
		$rows = array();
		++$paged;
	} while ( $paged <= $query->max_num_pages );

	exit;
}
add_action( 'admin_post_btwp_polls_export', 'btwp_polls_export' );
