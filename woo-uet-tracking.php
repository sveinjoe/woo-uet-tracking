<?php
/**
 * Plugin Name: WooCommerce UET Tracking
 * Description: Add Bing UET base code, Add to Cart and Purchase tracking for WooCommerce.
 * Version: 1.0.0
 * Author: sveinjoe<sveinjoe@gmail.com>
 */

if (!defined('ABSPATH')) exit;

/**
 * =========================
 * 1️⃣ 后台设置
 * =========================
 */
add_action('admin_menu', function () {
    add_options_page(
        'Woo UET Tracking',
        'Woo UET Tracking',
        'manage_options',
        'woo-uet-tracking',
        'woo_uet_settings_page'
    );
});

add_action('admin_init', function () {
    register_setting('woo_uet_settings', 'woo_uet_options');

    add_settings_section('woo_uet_main', 'UET Settings', null, 'woo-uet-tracking');

    add_settings_field('uet_id', 'UET Tag ID', 'woo_uet_field_uet_id', 'woo-uet-tracking', 'woo_uet_main');
    add_settings_field('price_mode', 'Price Mode', 'woo_uet_field_price_mode', 'woo-uet-tracking', 'woo_uet_main');
    add_settings_field('fixed_value', 'Fixed Revenue Value', 'woo_uet_field_fixed_value', 'woo-uet-tracking', 'woo_uet_main');
    add_settings_field('fixed_currency', 'Fixed Currency', 'woo_uet_field_fixed_currency', 'woo-uet-tracking', 'woo_uet_main');
});

/* ===== 字段 ===== */

function woo_uet_field_uet_id() {
    $opt = get_option('woo_uet_options');
    ?>
    <input type="text" name="woo_uet_options[uet_id]" value="<?php echo esc_attr($opt['uet_id'] ?? ''); ?>" />
    <?php
}

function woo_uet_field_price_mode() {
    $opt = get_option('woo_uet_options');
    ?>
    <select name="woo_uet_options[price_mode]">
        <option value="auto" <?php selected($opt['price_mode'] ?? '', 'auto'); ?>>Auto (WooCommerce)</option>
        <option value="fixed" <?php selected($opt['price_mode'] ?? '', 'fixed'); ?>>Fixed Value</option>
    </select>
    <?php
}

function woo_uet_field_fixed_value() {
    $opt = get_option('woo_uet_options');
    ?>
    <input type="number" step="0.01" name="woo_uet_options[fixed_value]" value="<?php echo esc_attr($opt['fixed_value'] ?? ''); ?>" />
    <?php
}

function woo_uet_field_fixed_currency() {
    $opt = get_option('woo_uet_options');
    ?>
    <input type="text" name="woo_uet_options[fixed_currency]" value="<?php echo esc_attr($opt['fixed_currency'] ?? 'USD'); ?>" />
    <?php
}

function woo_uet_settings_page() {
    ?>
    <div class="wrap">
        <h1>WooCommerce UET Tracking</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('woo_uet_settings');
            do_settings_sections('woo-uet-tracking');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

/**
 * =========================
 * 2️⃣ UET Base Code → <head>
 * =========================
 */
add_action('wp_head', function () {
    $opt = get_option('woo_uet_options');
    if (empty($opt['uet_id'])) return;
    ?>
    <script>
    (function(w,d,t,r,u){
        var f,n,i;
        w[u]=w[u]||[];
        f=function(){
            var o={ti:"<?php echo esc_js($opt['uet_id']); ?>",enableAutoSpaTracking:true};
            o.q=w[u];w[u]=new UET(o);w[u].push("pageLoad");
        };
        n=d.createElement(t);n.src=r;n.async=1;
        n.onload=n.onreadystatechange=function(){
            var s=this.readyState;
            s&&s!=="loaded"&&s!=="complete"||(f(),n.onload=n.onreadystatechange=null)
        };
        i=d.getElementsByTagName(t)[0];
        i.parentNode.insertBefore(n,i)
    })(window,document,"script","//bat.bing.com/bat.js","uetq");
    </script>
    <?php
});

/**
 * =========================
 * 3️⃣ Add to Cart 事件
 * =========================
 */
add_action('wp_footer', function () {

    if (!is_product()) return;

    $opt = get_option('woo_uet_options');
    $currency = get_woocommerce_currency();
    ?>
    <script>
    jQuery(function ($) {

        $('body').on('added_to_cart', function () {

            var value = 0;
            var currency = '<?php echo esc_js($currency); ?>';

            <?php if (($opt['price_mode'] ?? '') === 'fixed') : ?>
                value = <?php echo esc_js($opt['fixed_value'] ?? 0); ?>;
                currency = '<?php echo esc_js($opt['fixed_currency'] ?? 'USD'); ?>';
            <?php else : ?>
                var priceEl = $('.woocommerce-variation-price .amount, .summary .price .amount').first();
                if (priceEl.length) {
                    value = parseFloat(priceEl.text().replace(/[^0-9.]/g, ''));
                }
            <?php endif; ?>

            if (!value) return;

            window.uetq = window.uetq || [];
            window.uetq.push('event', 'add_to_cart', {
                revenue_value: value,
                currency: currency
            });
        });

    });
    </script>
    <?php
});

/**
 * =========================
 * 4️⃣ Purchase 事件（防重复）
 * =========================
 */
add_action('woocommerce_thankyou', function ($order_id) {

    if (!$order_id) return;

    $order = wc_get_order($order_id);
    if (!$order) return;

    if ($order->get_meta('_uet_tracked')) return;

    $order->update_meta_data('_uet_tracked', 'yes');
    $order->save();

    $opt = get_option('woo_uet_options');

    $value = ($opt['price_mode'] ?? '') === 'fixed'
        ? ($opt['fixed_value'] ?? 0)
        : $order->get_total();

    $currency = ($opt['price_mode'] ?? '') === 'fixed'
        ? ($opt['fixed_currency'] ?? 'USD')
        : $order->get_currency();
    ?>
    <script>
    window.uetq = window.uetq || [];
    window.uetq.push('event', 'purchase', {
        revenue_value: <?php echo esc_js($value); ?>,
        currency: '<?php echo esc_js($currency); ?>'
    });
    </script>
    <?php
});
