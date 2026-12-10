<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function torna_select_flat_shortcode() {

    if ( ! is_user_logged_in() ) {
        wp_safe_redirect( site_url('/login') );
        exit;
    }

    $flat_ids = torna_get_user_flat_ids();

    if ( ! is_array($flat_ids) || count($flat_ids) <= 1 ) {
        wp_safe_redirect( site_url('/entry') );
        exit;
    }

    ob_start();
    ?>
    <div style="padding:20px">
        <h2>Select Your Flat</h2>

        <?php foreach ($flat_ids as $flat_id): ?>
            <?php
                $flat_number = torna_get_flat_number($flat_id);
            ?>
            <div style="margin-bottom:12px">
                <a href="<?php echo site_url('/app?flat_id=' . intval($flat_id)); ?>">
                    Flat <?php echo esc_html($flat_number); ?>
                </a>
            </div>
        <?php endforeach; ?>

    </div>
    <?php
    return ob_get_clean();
}

add_shortcode('torna_select_flat', 'torna_select_flat_shortcode');