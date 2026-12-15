<?php
/**
 * Plugin Name: Port Douglas Wellness Core
 * Description: Practitioner listings on top of The Events Calendar organizers: category, town, booking link, tier, freshness labels, a weekly "still correct?" email, a directory shortcode and a "Report a change" form.
 * Version: 0.1.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * Author: Port Douglas Wellness
 * License: GPL-2.0-or-later
 * Text Domain: pdw
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PDW_ORGANIZER  = 'tribe_organizer';
const PDW_STALE_DAYS = 30; // Shown as "may have changed".
const PDW_HIDE_DAYS  = 60; // Left out of the directory.

/** Field definitions: meta key => label, type and choices. */
function pdw_fields() {
	return array(
		'pdw_category'       => array( 'label' => __( 'Category', 'pdw' ), 'type' => 'select', 'choices' => array( 'Yoga', 'Pilates', 'Meditation', 'Breathwork', 'Massage', 'Spa', 'Retreat', 'Tai chi', 'Movement', 'Natural therapies', 'Fitness', 'Other' ) ),
		'pdw_town'           => array( 'label' => __( 'Town', 'pdw' ), 'type' => 'select', 'choices' => array( 'Port Douglas', 'Craiglie', 'Mossman', 'Wonga Beach', 'Daintree', 'Cape Tribulation', 'Other' ) ),
		'pdw_booking_url'    => array( 'label' => __( 'Booking link', 'pdw' ), 'type' => 'url' ),
		'pdw_feed_url'       => array( 'label' => __( 'Calendar feed (iCal), for reference', 'pdw' ), 'type' => 'url' ),
		'pdw_tier'           => array( 'label' => __( 'Tier', 'pdw' ), 'type' => 'select', 'choices' => array( 'Basic', 'Featured', 'Partner' ) ),
		'pdw_last_confirmed' => array( 'label' => __( 'Last confirmed', 'pdw' ), 'type' => 'date' ),
	);
}

/* ------------------------------------------------------------------ */
/* Setup                                                               */
/* ------------------------------------------------------------------ */

add_action( 'admin_notices', function () {
	if ( ! post_type_exists( PDW_ORGANIZER ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Port Douglas Wellness Core needs The Events Calendar to be active.', 'pdw' ) . '</p></div>';
	}
} );

add_action( 'init', function () {
	foreach ( array_keys( pdw_fields() ) as $key ) {
		register_post_meta( PDW_ORGANIZER, $key, array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
	register_post_meta( PDW_ORGANIZER, 'pdw_confirm_token', array( 'type' => 'string', 'single' => true ) );
}, 20 );

/* ------------------------------------------------------------------ */
/* Admin: listing fields box and list columns                          */
/* ------------------------------------------------------------------ */

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'pdw-listing', __( 'Port Douglas Wellness listing', 'pdw' ), 'pdw_render_box', PDW_ORGANIZER, 'side', 'high' );
} );

function pdw_render_box( $post ) {
	wp_nonce_field( 'pdw_save_listing', 'pdw_listing_nonce' );
	foreach ( pdw_fields() as $key => $f ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $f['label'] ) . '</strong></label><br>';
		if ( 'select' === $f['type'] ) {
			echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" style="width:100%"><option value="">—</option>';
			foreach ( $f['choices'] as $choice ) {
				echo '<option value="' . esc_attr( $choice ) . '"' . selected( $value, $choice, false ) . '>' . esc_html( $choice ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input type="' . esc_attr( $f['type'] ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" style="width:100%">';
		}
		echo '</p>';
	}
	echo '<p class="description">' . esc_html__( 'The weekly check-in email goes to the organizer email above. Confirming sets "Last confirmed" to today.', 'pdw' ) . '</p>';
}

add_action( 'save_post_' . PDW_ORGANIZER, function ( $post_id ) {
	if ( ! isset( $_POST['pdw_listing_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pdw_listing_nonce'] ) ), 'pdw_save_listing' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( pdw_fields() as $key => $f ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$raw   = wp_unslash( $_POST[ $key ] );
		$value = 'url' === $f['type'] ? esc_url_raw( $raw ) : sanitize_text_field( $raw );
		if ( 'select' === $f['type'] && '' !== $value && ! in_array( $value, $f['choices'], true ) ) {
			continue;
		}
		if ( 'date' === $f['type'] && '' !== $value && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			continue;
		}
		update_post_meta( $post_id, $key, $value );
	}
} );

add_filter( 'manage_' . PDW_ORGANIZER . '_posts_columns', function ( $cols ) {
	$cols['pdw_tier']  = __( 'Tier', 'pdw' );
	$cols['pdw_fresh'] = __( 'Last confirmed', 'pdw' );
	return $cols;
} );
add_action( 'manage_' . PDW_ORGANIZER . '_posts_custom_column', function ( $col, $post_id ) {
	if ( 'pdw_tier' === $col ) {
		echo esc_html( get_post_meta( $post_id, 'pdw_tier', true ) ?: 'Basic' );
	} elseif ( 'pdw_fresh' === $col ) {
		echo esc_html( pdw_fresh_text( $post_id ) );
	}
}, 10, 2 );

/* ------------------------------------------------------------------ */
/* Freshness                                                           */
/* ------------------------------------------------------------------ */

/** Days since the listing was last confirmed, or null if never. */
function pdw_days_since_confirmed( $post_id ) {
	$date = get_post_meta( $post_id, 'pdw_last_confirmed', true );
	if ( ! $date ) {
		return null;
	}
	$then = date_create_immutable( $date, wp_timezone() );
	$now  = date_create_immutable( 'today', wp_timezone() );
	return $then ? (int) $then->diff( $now )->format( '%r%a' ) : null;
}

function pdw_fresh_text( $post_id ) {
	$days = pdw_days_since_confirmed( $post_id );
	if ( null === $days ) {
		return __( 'Not yet confirmed', 'pdw' );
	}
	if ( $days > PDW_STALE_DAYS ) {
		return __( 'May have changed. Check with the practitioner', 'pdw' );
	}
	if ( $days <= 1 ) {
		return __( 'Confirmed today', 'pdw' );
	}
	/* translators: %d: number of days */
	return sprintf( __( 'Confirmed %d days ago', 'pdw' ), $days );
}

function pdw_fresh_html( $post_id ) {
	$days  = pdw_days_since_confirmed( $post_id );
	$stale = null === $days || $days > PDW_STALE_DAYS;
	return '<span class="pdw-fresh' . ( $stale ? ' is-stale' : '' ) . '">' . esc_html( pdw_fresh_text( $post_id ) ) . '</span>';
}

/* ------------------------------------------------------------------ */
/* Front end: listing details on organizer pages                       */
/* ------------------------------------------------------------------ */

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( PDW_ORGANIZER ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$id      = get_the_ID();
	$cat     = get_post_meta( $id, 'pdw_category', true );
	$town    = get_post_meta( $id, 'pdw_town', true );
	$booking = get_post_meta( $id, 'pdw_booking_url', true );
	$tier    = get_post_meta( $id, 'pdw_tier', true );
	$out     = '<div class="pdw-listing-meta">';
	$out    .= '<p class="has-mute-color has-text-color">' . esc_html( implode( ' · ', array_filter( array( $cat, $town ) ) ) ) . '</p>';
	if ( in_array( $tier, array( 'Featured', 'Partner' ), true ) ) {
		$out .= '<p><span class="pdw-badge">' . esc_html__( 'Featured', 'pdw' ) . '</span></p>';
	}
	$out .= '<p>' . pdw_fresh_html( $id ) . '</p>';
	if ( $booking ) {
		$out .= '<div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" rel="noopener" href="' . esc_url( $booking ) . '">' . esc_html__( 'Book directly', 'pdw' ) . '</a></div></div>';
	}
	$out .= '</div>';
	return $out . $content . do_shortcode( '[pdw_report_change listing="' . (int) $id . '"]' );
} );

/* ------------------------------------------------------------------ */
/* [pdw_directory category="Yoga" town="Mossman"]                      */
/* ------------------------------------------------------------------ */

add_shortcode( 'pdw_directory', function ( $atts ) {
	$atts = shortcode_atts( array( 'category' => '', 'town' => '' ), $atts, 'pdw_directory' );
	// Allow ?cat= and ?town= in the address to filter too.
	$cat  = isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( $_GET['cat'] ) ) : $atts['category'];
	$town = isset( $_GET['town'] ) ? sanitize_text_field( wp_unslash( $_GET['town'] ) ) : $atts['town'];

	$meta = array();
	if ( $cat ) {
		$meta[] = array( 'key' => 'pdw_category', 'value' => $cat );
	}
	if ( $town ) {
		$meta[] = array( 'key' => 'pdw_town', 'value' => $town );
	}
	$posts = get_posts( array(
		'post_type'      => PDW_ORGANIZER,
		'post_status'    => 'publish',
		'posts_per_page' => 300,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'meta_query'     => $meta,
	) );

	// Hide listings unconfirmed for too long; put Featured and Partner first.
	$posts = array_filter( $posts, function ( $p ) {
		$d = pdw_days_since_confirmed( $p->ID );
		return null !== $d && $d <= PDW_HIDE_DAYS;
	} );
	usort( $posts, function ( $a, $b ) {
		$fa = in_array( get_post_meta( $a->ID, 'pdw_tier', true ), array( 'Featured', 'Partner' ), true );
		$fb = in_array( get_post_meta( $b->ID, 'pdw_tier', true ), array( 'Featured', 'Partner' ), true );
		return $fa === $fb ? strcasecmp( $a->post_title, $b->post_title ) : ( $fa ? -1 : 1 );
	} );

	$cats  = pdw_fields()['pdw_category']['choices'];
	$base  = remove_query_arg( array( 'cat', 'town' ) );
	$html  = '<nav class="pdw-filter" aria-label="' . esc_attr__( 'Filter by category', 'pdw' ) . '">';
	$html .= '<a class="pdw-chip' . ( $cat ? '' : ' is-active' ) . '" href="' . esc_url( $base ) . '">' . esc_html__( 'All', 'pdw' ) . '</a>';
	foreach ( $cats as $c ) {
		$html .= '<a class="pdw-chip' . ( $c === $cat ? ' is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'cat', $c, $base ) ) . '">' . esc_html( $c ) . '</a>';
	}
	$html .= '</nav>';

	if ( ! $posts ) {
		return $html . '<p class="pdw-empty">' . esc_html__( 'No listings match yet.', 'pdw' ) . '</p>';
	}
	$html .= '<div class="pdw-grid">';
	foreach ( $posts as $p ) {
		$tier     = get_post_meta( $p->ID, 'pdw_tier', true );
		$featured = in_array( $tier, array( 'Featured', 'Partner' ), true );
		$html    .= '<article class="pdw-card' . ( $featured ? ' is-highlight' : '' ) . '">';
		if ( $featured && has_post_thumbnail( $p ) ) {
			$html .= get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) );
		}
		$html .= '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>';
		$html .= '<p class="pdw-meta">' . esc_html( implode( ' · ', array_filter( array( get_post_meta( $p->ID, 'pdw_category', true ), get_post_meta( $p->ID, 'pdw_town', true ) ) ) ) ) . '</p>';
		if ( $featured ) {
			$html .= '<p>' . esc_html( wp_trim_words( wp_strip_all_tags( $p->post_content ), 28 ) ) . '</p>';
		}
		$html .= '<p>' . ( $featured ? '<span class="pdw-badge">' . esc_html__( 'Featured', 'pdw' ) . '</span> ' : '' ) . pdw_fresh_html( $p->ID ) . '</p>';
		$html .= '</article>';
	}
	return $html . '</div>';
} );

/* ------------------------------------------------------------------ */
/* [pdw_report_change listing="123"]                                   */
/* ------------------------------------------------------------------ */

add_shortcode( 'pdw_report_change', function ( $atts ) {
	$atts    = shortcode_atts( array( 'listing' => 0 ), $atts, 'pdw_report_change' );
	$listing = (int) $atts['listing'];
	$sent    = isset( $_GET['pdw_reported'] ) && (int) $_GET['pdw_reported'] === $listing;
	if ( $sent ) {
		return '<p class="pdw-ok">' . esc_html__( 'Thanks. We will check with the practitioner.', 'pdw' ) . '</p>';
	}
	$html  = '<details class="pdw-report"><summary>' . esc_html__( 'Report a change', 'pdw' ) . '</summary>';
	$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	$html .= '<input type="hidden" name="action" value="pdw_report_change">';
	$html .= '<input type="hidden" name="listing" value="' . esc_attr( $listing ) . '">';
	$html .= wp_nonce_field( 'pdw_report_' . $listing, '_pdwnonce', true, false );
	$html .= '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input name="pdw_hp" tabindex="-1" autocomplete="off"></label></p>';
	$html .= '<p><label for="pdw-what-' . esc_attr( $listing ) . '">' . esc_html__( 'What has changed?', 'pdw' ) . '</label><br><textarea id="pdw-what-' . esc_attr( $listing ) . '" name="what" rows="3" required style="width:100%"></textarea></p>';
	$html .= '<p><label for="pdw-email-' . esc_attr( $listing ) . '">' . esc_html__( 'Your email (optional)', 'pdw' ) . '</label><br><input type="email" id="pdw-email-' . esc_attr( $listing ) . '" name="email" style="width:100%"></p>';
	$html .= '<p><button type="submit" class="wp-element-button">' . esc_html__( 'Send', 'pdw' ) . '</button></p>';
	return $html . '</form></details>';
} );

function pdw_handle_report() {
	$listing = isset( $_POST['listing'] ) ? (int) $_POST['listing'] : 0;
	$nonce   = isset( $_POST['_pdwnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_pdwnonce'] ) ) : '';
	if ( ! $listing || ! wp_verify_nonce( $nonce, 'pdw_report_' . $listing ) || ! empty( $_POST['pdw_hp'] ) ) {
		wp_die( esc_html__( 'Sorry, that did not go through.', 'pdw' ), '', array( 'response' => 400 ) );
	}
	// One report per visitor per listing every 10 minutes.
	$ip_key = 'pdw_rc_' . md5( $listing . '|' . ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	if ( get_transient( $ip_key ) ) {
		wp_safe_redirect( add_query_arg( 'pdw_reported', $listing, get_permalink( $listing ) ) );
		exit;
	}
	set_transient( $ip_key, 1, 10 * MINUTE_IN_SECONDS );

	$what  = isset( $_POST['what'] ) ? sanitize_textarea_field( wp_unslash( $_POST['what'] ) ) : '';
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$title = get_the_title( $listing );
	$body  = sprintf( "A visitor reported a change for %s\n%s\n\nWhat changed:\n%s\n\nTheir email: %s\nEdit the listing: %s", $title, get_permalink( $listing ), $what, $email ?: 'not given', admin_url( 'post.php?post=' . $listing . '&action=edit' ) );
	wp_mail( get_option( 'admin_email' ), 'Listing change reported: ' . $title, $body );
	wp_safe_redirect( add_query_arg( 'pdw_reported', $listing, get_permalink( $listing ) ) );
	exit;
}
add_action( 'admin_post_nopriv_pdw_report_change', 'pdw_handle_report' );
add_action( 'admin_post_pdw_report_change', 'pdw_handle_report' );

/* ------------------------------------------------------------------ */
/* Weekly "still correct?" email, Mondays 7am site time                */
/* ------------------------------------------------------------------ */

register_activation_hook( __FILE__, function () {
	if ( ! wp_next_scheduled( 'pdw_weekly_checkin' ) ) {
		$next = new DateTimeImmutable( 'next monday 07:00', wp_timezone() );
		wp_schedule_event( $next->getTimestamp(), 'weekly', 'pdw_weekly_checkin' );
	}
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'pdw_weekly_checkin' );
} );

add_action( 'pdw_weekly_checkin', function () {
	$ids = get_posts( array( 'post_type' => PDW_ORGANIZER, 'post_status' => 'publish', 'posts_per_page' => 500, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		$to = sanitize_email( get_post_meta( $id, '_OrganizerEmail', true ) );
		if ( ! $to ) {
			continue;
		}
		$token = wp_generate_password( 32, false );
		update_post_meta( $id, 'pdw_confirm_token', $token );
		$yes    = add_query_arg( array( 'pdw_confirm' => $id, 't' => $token ), home_url( '/' ) );
		$events = function_exists( 'tribe_get_events' ) ? tribe_get_events( array(
			'organizer'      => $id,
			'start_date'     => 'now',
			'end_date'       => '+7 days',
			'posts_per_page' => 30,
		) ) : array();
		$lines = array();
		foreach ( $events as $e ) {
			$lines[] = '- ' . tribe_get_start_date( $e, false, 'D j M, g:ia' ) . '  ' . get_the_title( $e );
		}
		$week = $lines ? implode( "\n", $lines ) : '(nothing listed for the next 7 days)';
		$body = sprintf(
			"Hi,\n\nHere is what Port Douglas Wellness shows for %s over the next week:\n\n%s\n\nStill correct? One tap confirms it (no login needed):\n%s\n\nSomething changed? Just reply to this email with the changes, or forward your latest flyer or post.\n\nThanks,\nPort Douglas Wellness",
			get_the_title( $id ),
			$week,
			$yes
		);
		wp_mail( $to, 'Your classes this week: still correct?', $body, array( 'Reply-To: ' . get_option( 'admin_email' ) ) );
	}
} );

add_action( 'template_redirect', function () {
	if ( empty( $_GET['pdw_confirm'] ) || empty( $_GET['t'] ) ) {
		return;
	}
	$id    = (int) $_GET['pdw_confirm'];
	$token = sanitize_text_field( wp_unslash( $_GET['t'] ) );
	$saved = get_post_meta( $id, 'pdw_confirm_token', true );
	if ( PDW_ORGANIZER === get_post_type( $id ) && $saved && hash_equals( $saved, $token ) ) {
		update_post_meta( $id, 'pdw_last_confirmed', wp_date( 'Y-m-d' ) );
		wp_die(
			esc_html__( 'Thank you. Your listing is confirmed for this week.', 'pdw' ),
			esc_html__( 'Confirmed', 'pdw' ),
			array( 'response' => 200, 'link_url' => esc_url( get_permalink( $id ) ), 'link_text' => esc_html__( 'View your listing', 'pdw' ) )
		);
	}
	wp_die( esc_html__( 'This link has expired. Reply to the email instead and we will update your listing.', 'pdw' ), '', array( 'response' => 400 ) );
} );

/* ------------------------------------------------------------------ */
/* Styles for the pieces above (the theme provides colours and fonts)   */
/* ------------------------------------------------------------------ */

add_action( 'wp_enqueue_scripts', function () {
	$css = '.pdw-filter{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 24px}'
		. '.pdw-chip{border:1px solid var(--wp--preset--color--line,#b9b5ad);padding:8px 16px;text-decoration:none;min-height:44px;display:inline-flex;align-items:center}'
		. '.pdw-chip.is-active{background:var(--wp--preset--color--ink,#262626);color:var(--wp--preset--color--stone,#dcdad5)}'
		. '.pdw-grid{display:grid;gap:18px;grid-template-columns:repeat(auto-fill,minmax(min(100%,270px),1fr))}'
		. '.pdw-card{background:var(--wp--preset--color--paper,#f2f0ec);padding:22px}.pdw-card h3{margin:0 0 4px}.pdw-card h3 a{text-decoration:none}.pdw-card img{width:100%;height:auto;margin-bottom:12px}'
		. '.pdw-card.is-highlight{outline:1px solid var(--wp--preset--color--ink,#262626)}'
		. '.pdw-meta{color:var(--wp--preset--color--mute,#66625c);font-size:14px;margin:0}'
		. '.pdw-badge{border:1px solid var(--wp--preset--color--ink,#262626);font-size:13px;padding:0 8px;margin-right:6px}'
		. '.pdw-report{margin-top:32px;border-top:1px solid var(--wp--preset--color--line,#b9b5ad);padding-top:14px}.pdw-report summary{cursor:pointer}'
		. '.pdw-ok{background:var(--wp--preset--color--mist,#e6e4df);padding:14px 16px}';
	wp_register_style( 'pdw-core', false, array(), '0.1.0' );
	wp_enqueue_style( 'pdw-core' );
	wp_add_inline_style( 'pdw-core', $css );
} );
