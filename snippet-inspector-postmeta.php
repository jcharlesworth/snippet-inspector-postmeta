<?php
/**
 * Plugin Name: Snippet Postmeta Inspector (TEMPORARY / DIAGNOSTIC)
 * Description: Shows the exact raw bytes stored in wp_postmeta for a migrated html_snippet post's _shs_raw_content, straight from the database. Delete after use.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_menu', function () {
    add_management_page(
        'Inspect Snippet Postmeta',
        'Inspect Snippet Postmeta',
        'manage_options',
        'shs-inspect-postmeta',
        'shs_inspect_postmeta_page'
    );
} );

function shs_inspect_postmeta_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Not allowed.' );
    }

    global $wpdb;

    echo '<div class="wrap"><h1>Inspect Snippet Postmeta</h1>';

    $posts = get_posts( array(
        'post_type'   => 'html_snippet',
        'post_status' => 'any',
        'numberposts' => -1,
    ) );

    if ( empty( $posts ) ) {
        echo '<p>No html_snippet posts found.</p></div>';
        return;
    }

    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="shs-inspect-postmeta">';
    echo '<select name="pid">';
    foreach ( $posts as $p ) {
        $selected = ( isset( $_GET['pid'] ) && (int) $_GET['pid'] === $p->ID ) ? ' selected' : '';
        echo '<option value="' . (int) $p->ID . '"' . $selected . '>' . esc_html( $p->post_title ) . ' (#' . $p->ID . ')</option>';
    }
    echo '</select> ';
    echo '<button class="button">Inspect</button>';
    echo '</form>';

    if ( empty( $_GET['pid'] ) ) {
        echo '</div>';
        return;
    }

    $post_id = (int) $_GET['pid'];

    // Raw, direct query on wp_postmeta - bypasses get_post_meta()'s cache and any filters.
    $raw = $wpdb->get_var( $wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_shs_raw_content'",
        $post_id
    ) );

    if ( null === $raw ) {
        echo '<p>No _shs_raw_content meta found for post #' . $post_id . '.</p></div>';
        return;
    }

    $via_get_post_meta = get_post_meta( $post_id, '_shs_raw_content', true );

    echo '<h2>Raw $wpdb value (wp_postmeta)</h2>';
    echo '<p>Length: <strong>' . strlen( $raw ) . '</strong> bytes. Backslash count: <strong>' . substr_count( $raw, '\\' ) . '</strong>.</p>';
    echo '<textarea readonly style="width:100%; min-height:200px; font-family:monospace;">' . esc_textarea( $raw ) . '</textarea>';

    echo '<h2>Via get_post_meta()</h2>';
    echo '<p>Length: <strong>' . strlen( $via_get_post_meta ) . '</strong> bytes. Backslash count: <strong>' . substr_count( $via_get_post_meta, '\\' ) . '</strong>.</p>';
    if ( $via_get_post_meta === $raw ) {
        echo '<p>Identical to the raw $wpdb value.</p>';
    } else {
        echo '<p><strong>DIFFERS from the raw $wpdb value!</strong> Something is altering it between storage and retrieval (object cache, a meta filter, etc).</p>';
    }

    echo '</div>';
}