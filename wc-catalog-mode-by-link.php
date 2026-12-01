<?php
/**
 * Plugin Name: Lailson Catalog Mode by Link
 * Plugin URI: https://github.com/devlailson/woocommerce-catalog-mode-by-link
 * Description: Enables WooCommerce catalog mode via a URL parameter by hiding prices, disabling purchases, and optionally blocking single product pages. Includes a WhatsApp quote button and an admin settings panel.
 * Version: 1.2.1
 * Author: Lailson Oliveira
 * Author URI: https://lailson.dev
 * Text Domain: lailson-catalog-mode-by-link
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 11.3
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) exit;

final class WC_Catalog_Mode_By_Link {

    const OPT_KEY = 'wc_catalog_mode_by_link_opts';
    const MENU_SLUG = 'wc-catalog-mode-by-link';

    public function __construct() {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);

        add_action('plugins_loaded', [$this, 'bootstrap']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

        add_action('before_woocommerce_init', [$this, 'declare_woocommerce_compatibility']);
    }

    /**
     * Declare compatibility with WooCommerce features used by this plugin.
     */
    public function declare_woocommerce_compatibility() {
        if (!class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
            return;
        }

        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_orders_table', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }

    /** =========================
     *  Bootstrap front-end
     *  ========================= */
    public function bootstrap() {
        if (!class_exists('WooCommerce')) return;

        add_action('wp', [$this, 'maybe_enable_catalog_mode']);
        add_filter('woocommerce_get_price_html', [$this, 'hide_price_html'], 100, 2);
        add_filter('woocommerce_variable_price_html', [$this, 'hide_price_html'], 100, 2);

        add_action('woocommerce_after_shop_loop_item', [$this, 'render_whatsapp_button_loop'], 20);
        add_action('woocommerce_single_product_summary', [$this, 'render_whatsapp_button_single'], 35);
    }

    /** =========================
     *  Options helpers
     *  ========================= */
    public function get_defaults(): array {
        return [
            'query_key'       => 'catalog',
            'query_value'     => '1',
            'phone'           => '55', // Country code + number (digits only)
            'btn_text'        => __('Request a quote on WhatsApp', 'lailson-catalog-mode-by-link'),
            'message'         => __('Hello! I would like a quote for this product: {PRODUCT} - {URL}', 'lailson-catalog-mode-by-link'),
            'redirect'        => home_url('/'), // cart/checkout redirect
            'block_single'    => '1', // block single product pages in catalog mode
            'single_redirect' => home_url('/'), // single product redirect in catalog mode
        ];
    }

    public function get_opts(): array {
        $saved = get_option(self::OPT_KEY, []);
        if (!is_array($saved)) $saved = [];
        return wp_parse_args($saved, $this->get_defaults());
    }

    public function is_catalog_mode(): bool {
        $o = $this->get_opts();
        $k = (string)($o['query_key'] ?? 'catalog');
        $v = (string)($o['query_value'] ?? '1');

        if ($k === '') return false;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only catalog mode toggle.
        return isset($_GET[$k]) && (string)$_GET[$k] === $v;
    }

    /** =========================
     *  Assets
     *  ========================= */
    public function enqueue_assets() {
        if (!$this->is_catalog_mode()) return;

        $css = plugin_dir_url(__FILE__) . 'assets/style.css';
        wp_enqueue_style('wc-catalog-mode-by-link', $css, [], '1.2.1');
    }

    /** =========================
     *  Front-end behavior
     *  ========================= */
    public function maybe_enable_catalog_mode() {
        if (!$this->is_catalog_mode()) return;

        // Remove purchase buttons
        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);

        $opts = $this->get_opts();

        // Redirects
        $redir = !empty($opts['redirect']) ? esc_url_raw($opts['redirect']) : home_url('/');
        $block_single = !empty($opts['block_single']) && (string)$opts['block_single'] === '1';
        $single_redir = !empty($opts['single_redirect']) ? esc_url_raw($opts['single_redirect']) : $redir;

        add_action('template_redirect', function () use ($redir, $block_single, $single_redir) {

            // Block cart/checkout
            if (function_exists('is_cart') && is_cart()) {
                wp_safe_redirect($redir);
                exit;
            }
            if (function_exists('is_checkout') && is_checkout()) {
                wp_safe_redirect($redir);
                exit;
            }

            // Block single product pages
            if ($block_single && function_exists('is_product') && is_product()) {
                wp_safe_redirect($single_redir);
                exit;
            }
        }, 20);
    }

    /** Hide prices */
    public function hide_price_html($price_html, $product) {
        if ($this->is_catalog_mode()) return '';
        return $price_html;
    }

    /** WhatsApp link */
    private function build_whatsapp_link($product): string {
        $o = $this->get_opts();

        $phone = preg_replace('/\D+/', '', (string)($o['phone'] ?? ''));
        if ($phone === '') $phone = '55';

        $name = (is_object($product) && method_exists($product, 'get_name')) ? $product->get_name() : '';
        $url  = (is_object($product) && method_exists($product, 'get_id')) ? get_permalink($product->get_id()) : home_url('/');

        $tpl = (string)($o['message'] ?? '');
        if ($tpl === '') $tpl = $this->get_defaults()['message'];

        $msg = str_replace(['{PRODUCT}', '{URL}'], [$name, $url], $tpl);
        $msg = rawurlencode($msg);

        return "https://wa.me/{$phone}?text={$msg}";
    }

    /** WhatsApp button on shop/category loop */
    public function render_whatsapp_button_loop() {
        if (!$this->is_catalog_mode()) return;

        global $product;
        if (!$product) return;

        $o = $this->get_opts();
        $text = (string)($o['btn_text'] ?? $this->get_defaults()['btn_text']);
        $link = $this->build_whatsapp_link($product);

        echo '<a class="wc-cmbl-wa-btn" href="' . esc_url($link) . '" target="_blank" rel="noopener noreferrer">'
            . esc_html($text)
            . '</a>';
    }

    /** WhatsApp button on single product (only visible if single is not blocked) */
    public function render_whatsapp_button_single() {
        if (!$this->is_catalog_mode()) return;

        global $product;
        if (!$product) return;

        $o = $this->get_opts();
        $text = (string)($o['btn_text'] ?? $this->get_defaults()['btn_text']);
        $link = $this->build_whatsapp_link($product);

        echo '<div class="wc-cmbl-wa-wrap">'
            . '<a class="wc-cmbl-wa-btn" href="' . esc_url($link) . '" target="_blank" rel="noopener noreferrer">'
            . esc_html($text)
            . '</a></div>';
    }

    /** =========================
     *  Admin: menu + settings
     *  ========================= */
    public function admin_menu() {
        add_options_page(
            __('Lailson Catalog Mode by Link', 'lailson-catalog-mode-by-link'),
            __('Lailson Catalog', 'lailson-catalog-mode-by-link'),
            'manage_options',
            self::MENU_SLUG,
            [$this, 'render_settings_page']
        );
    }

    public function register_settings() {
        register_setting(self::OPT_KEY, self::OPT_KEY, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_opts'],
            'default'           => $this->get_defaults(),
        ]);

        add_settings_section(
            'wc_cmbl_section_main',
            __('Settings', 'lailson-catalog-mode-by-link'),
            function () {
                echo '<p>' . esc_html__('Enable catalog mode by sharing links with the URL parameter configured below (e.g., ?catalog=1).', 'lailson-catalog-mode-by-link') . '</p>';
                echo '<p><strong>' . esc_html__('Message variables:', 'lailson-catalog-mode-by-link') . '</strong> <code>{PRODUCT}</code> ' . esc_html__('and', 'lailson-catalog-mode-by-link') . ' <code>{URL}</code></p>';
            },
            self::MENU_SLUG
        );

        $fields = [
            'query_key'       => __('URL parameter (key)', 'lailson-catalog-mode-by-link'),
            'query_value'     => __('URL parameter (value)', 'lailson-catalog-mode-by-link'),
            'phone'           => __('WhatsApp phone (digits only)', 'lailson-catalog-mode-by-link'),
            'btn_text'        => __('Button text', 'lailson-catalog-mode-by-link'),
            'message'         => __('WhatsApp message', 'lailson-catalog-mode-by-link'),
            'redirect'        => __('Redirect cart/checkout to', 'lailson-catalog-mode-by-link'),
            'block_single'    => __('Block single product pages in catalog mode?', 'lailson-catalog-mode-by-link'),
            'single_redirect' => __('Redirect single product pages to', 'lailson-catalog-mode-by-link'),
        ];

        foreach ($fields as $key => $label) {
            add_settings_field(
                "wc_cmbl_{$key}",
                $label,
                [$this, 'render_field'],
                self::MENU_SLUG,
                'wc_cmbl_section_main',
                ['key' => $key]
            );
        }
    }

    public function sanitize_opts($input) {
        $d = $this->get_defaults();
        $out = [];

        $out['query_key'] = sanitize_key($input['query_key'] ?? $d['query_key']);
        if ($out['query_key'] === '') $out['query_key'] = $d['query_key'];

        $out['query_value'] = sanitize_text_field($input['query_value'] ?? $d['query_value']);
        if ($out['query_value'] === '') $out['query_value'] = $d['query_value'];

        $out['phone'] = preg_replace('/\D+/', '', (string)($input['phone'] ?? $d['phone']));
        if ($out['phone'] === '') $out['phone'] = $d['phone'];

        $out['btn_text'] = sanitize_text_field($input['btn_text'] ?? $d['btn_text']);
        if ($out['btn_text'] === '') $out['btn_text'] = $d['btn_text'];

        $out['message'] = wp_strip_all_tags((string)($input['message'] ?? $d['message']));
        if ($out['message'] === '') $out['message'] = $d['message'];

        $out['redirect'] = esc_url_raw($input['redirect'] ?? $d['redirect']);
        if ($out['redirect'] === '') $out['redirect'] = $d['redirect'];

        $out['block_single'] = !empty($input['block_single']) ? '1' : '0';

        $out['single_redirect'] = esc_url_raw($input['single_redirect'] ?? $d['single_redirect']);
        if ($out['single_redirect'] === '') $out['single_redirect'] = $d['single_redirect'];

        return $out;
    }

    public function render_field($args) {
        $k = $args['key'];
        $o = $this->get_opts();
        $v = isset($o[$k]) ? $o[$k] : '';

        $name = self::OPT_KEY . '[' . esc_attr($k) . ']';

        if ($k === 'block_single') {
            $checked = ((string)$v === '1') ? 'checked' : '';
            echo '<label><input type="checkbox" name="' . esc_attr($name) . '" value="1" ' . esc_attr($checked) . '> ' . esc_html__('Yes', 'lailson-catalog-mode-by-link') . '</label>';
            echo '<p class="description">' . esc_html__('If enabled, visitors in catalog mode will be redirected away from single product pages.', 'lailson-catalog-mode-by-link') . '</p>';
            return;
        }

        if ($k === 'message') {
            echo '<textarea class="large-text" rows="3" name="' . esc_attr($name) . '">' . esc_textarea($v) . '</textarea>';
            echo '<p class="description">' . esc_html__('Use {PRODUCT} and {URL}.', 'lailson-catalog-mode-by-link') . '</p>';
            return;
        }

        $placeholder = '';
        if ($k === 'query_key') $placeholder = 'catalog';
        elseif ($k === 'query_value') $placeholder = '1';
        elseif ($k === 'phone') $placeholder = '5567999999999';
        elseif ($k === 'redirect') $placeholder = home_url('/');
        elseif ($k === 'single_redirect') $placeholder = home_url('/');

        echo '<input type="text" class="regular-text" name="' . esc_attr($name) . '" value="' . esc_attr($v) . '" placeholder="' . esc_attr($placeholder) . '">';
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) return;

        $o = $this->get_opts();
        $demo_link = add_query_arg([$o['query_key'] => $o['query_value']], home_url('/shop/'));

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Lailson Catalog Mode by Link', 'lailson-catalog-mode-by-link') . '</h1>';
        echo '<p><strong>' . esc_html__('Example link:', 'lailson-catalog-mode-by-link') . '</strong> <code>' . esc_url($demo_link) . '</code></p>';

        echo '<form method="post" action="options.php">';
        settings_fields(self::OPT_KEY);
        do_settings_sections(self::MENU_SLUG);
        submit_button(esc_html__('Save Changes', 'lailson-catalog-mode-by-link'));
        echo '</form>';

        echo '</div>';
    }
}

new WC_Catalog_Mode_By_Link();
