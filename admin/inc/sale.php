<?php
defined('ABSPATH') || die();

/**
 * Seasonal sale promo for Super WooCommerce Product Filter.
 */
if (!class_exists('SWPF_Sale')) {

    class SWPF_Sale {

        const PRO_URL = 'https://1.envato.market/eK5yrQ';
        const POST_TYPE = 'swpf-product-filter';

        private $sale = false;

        public function __construct() {
            // admin_menu runs before admin_init, so each hook checks the sale itself.
            add_action('admin_menu', array($this, 'menu_badge'), 999);
            add_action('admin_init', array($this, 'init'));
        }

        /**
         * The sale running today, or false. Month-day windows, so they repeat yearly.
         */
        public static function active_sale() {
            $sales = apply_filters('swpf_sale_campaigns', array(
                array(
                    'id' => 'blackfriday',
                    'start' => '11-20',
                    'end' => '12-02',
                    'label' => __('Black Friday', 'super-product-filter'),
                    'button' => __('Get the Black Friday deal', 'super-product-filter'),
                    'discount' => 40,
                ),
                array(
                    'id' => 'newyear',
                    'start' => '12-15',
                    'end' => '01-05',
                    'label' => __('Holiday Sale', 'super-product-filter'),
                    'button' => __('Get the holiday deal', 'super-product-filter'),
                    'discount' => 40,
                ),
            ));

            $today = current_time('m-d');

            foreach ($sales as $sale) {
                if (empty($sale['start']) || empty($sale['end'])) {
                    continue;
                }

                // An end before the start means the window crosses New Year.
                if ($sale['end'] < $sale['start']) {
                    $running = ($today >= $sale['start'] || $today <= $sale['end']);
                } else {
                    $running = ($today >= $sale['start'] && $today <= $sale['end']);
                }

                if ($running) {
                    $year = (int) current_time('Y');
                    if ($sale['end'] < $sale['start'] && $today <= $sale['end']) {
                        $year--;
                    }
                    $sale['key'] = sanitize_key($sale['id'] . '-' . $year);
                    $sale['discount'] = absint($sale['discount']);

                    return $sale;
                }
            }

            return false;
        }

        private function sale() {
            if (false === $this->sale) {
                $this->sale = current_user_can('manage_options') ? self::active_sale() : null;
            }

            return $this->sale;
        }

        /* "40% OFF" */
        private function off() {
            /* translators: %d: discount percentage */
            return sprintf(__('%d%% OFF', 'super-product-filter'), $this->sale['discount']);
        }

        private function is_hidden() {
            return in_array($this->sale['key'], (array) get_option('swpf_hidden_sales', array()), true);
        }

        public function init() {
            if (!$this->sale()) {
                return;
            }

            if (isset($_GET['swpf-hide-sale'], $_GET['_wpnonce']) && wp_verify_nonce(sanitize_key($_GET['_wpnonce']), 'swpf-hide-sale')) {
                $hidden = (array) get_option('swpf_hidden_sales', array());
                $hidden[] = $this->sale['key'];
                update_option('swpf_hidden_sales', array_values(array_unique($hidden)), false);
                wp_safe_redirect(remove_query_arg(array('swpf-hide-sale', '_wpnonce')));
                exit;
            }

            add_action('admin_enqueue_scripts', array($this, 'enqueue'));
            add_action('admin_notices', array($this, 'card'));
            add_action('swpf_after_upgrade_button', array($this, 'footer_tag'));
            add_filter('plugin_action_links_' . SWPF_BASENAME, array($this, 'action_link'));
        }

        public function enqueue() {
            wp_enqueue_style('swpf-sale', SWPF_URL . 'admin/css/sale.css', array(), SWPF_VERSION);
        }

        public function menu_badge() {
            global $submenu;
            $parent = 'edit.php?post_type=' . self::POST_TYPE;

            if (!$this->sale() || empty($submenu[$parent])) {
                return;
            }

            foreach ($submenu[$parent] as $i => $item) {
                if (self::PRO_URL === $item[2]) {
                    $submenu[$parent][$i][0] .= ' <span class="swpf-sale-badge">' . esc_html__('Sale', 'super-product-filter') . '</span>';
                }
            }
        }

        public function action_link($links) {
            $links['swpf-sale-deal'] = sprintf('<a class="swpf-sale-link" href="%s" target="_blank" rel="noopener">%s</a>', esc_url(self::PRO_URL), esc_html($this->sale['label'] . ' – ' . $this->off()));

            return $links;
        }

        public function footer_tag() {
            printf('<span class="swpf-sale-tag swpf-sale-%s">%s · %s</span>', esc_attr($this->sale['id']), esc_html($this->sale['label']), esc_html($this->off()));
        }

        /**
         * On the filters list: the deal drawn as a filtered shop, one result found.
         */
        public function card() {
            $screen = get_current_screen();
            if (!$screen || 'edit-' . self::POST_TYPE !== $screen->id || $this->is_hidden()) {
                return;
            }

            $sale = $this->sale;
            $perks = array(
                __('ACF and custom meta field filters', 'super-product-filter'),
                __('Step-by-step filtering', 'super-product-filter'),
                __('Readable filter URLs', 'super-product-filter'),
                __('Attach filters to the shop archive', 'super-product-filter'),
            );
            $hide_url = wp_nonce_url(add_query_arg('swpf-hide-sale', 1), 'swpf-hide-sale');
            ?>
            <div class="notice swpf-sale-card swpf-sale-<?php echo esc_attr($sale['id']); ?>" style="--swpf-off:<?php echo (int) $sale['discount']; ?>">
                <div class="swpf-sale-strip">
                    <span class="swpf-sale-strip-label"><span class="dashicons dashicons-tag" aria-hidden="true"></span><?php echo esc_html($sale['label']); ?></span>
                    <span class="swpf-sale-strip-off"><?php
                        /* translators: %s: discount, e.g. 40% OFF */
                        printf(esc_html__('Pro %s', 'super-product-filter'), esc_html($this->off()));
                    ?></span>
                    <a class="swpf-sale-hide" href="<?php echo esc_url($hide_url); ?>" aria-label="<?php esc_attr_e('Hide until the next sale', 'super-product-filter'); ?>" title="<?php esc_attr_e('Hide until the next sale', 'super-product-filter'); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></a>
                </div>

                <div class="swpf-sale-body">
                    <div class="swpf-sale-filters" aria-hidden="true">
                        <span class="swpf-sale-heading"><?php esc_html_e('Filter by', 'super-product-filter'); ?></span>

                        <div class="swpf-sale-chips">
                            <span class="swpf-sale-chip"><?php echo esc_html($sale['label']); ?> <span class="dashicons dashicons-no-alt"></span></span>
                            <span class="swpf-sale-chip"><?php esc_html_e('On sale', 'super-product-filter'); ?> <span class="dashicons dashicons-no-alt"></span></span>
                        </div>

                        <span class="swpf-sale-group"><?php esc_html_e('Price', 'super-product-filter'); ?></span>
                        <div class="swpf-sale-range"><span class="swpf-sale-range-fill"></span><span class="swpf-sale-range-knob is-min"></span><span class="swpf-sale-range-knob is-max"></span></div>
                        <div class="swpf-sale-range-labels"><span><?php esc_html_e('Sale price', 'super-product-filter'); ?></span><span><?php esc_html_e('Regular price', 'super-product-filter'); ?></span></div>

                        <span class="swpf-sale-group"><?php esc_html_e('Status', 'super-product-filter'); ?></span>
                        <span class="swpf-sale-check"><span class="swpf-sale-box"></span><?php esc_html_e('On sale', 'super-product-filter'); ?></span>
                        <span class="swpf-sale-check"><span class="swpf-sale-box"></span><?php esc_html_e('Pro features', 'super-product-filter'); ?></span>
                    </div>

                    <div class="swpf-sale-results">
                        <div class="swpf-sale-results-bar">
                            <span><?php esc_html_e('Showing the single result', 'super-product-filter'); ?></span>
                            <span class="swpf-sale-sort" aria-hidden="true"><?php esc_html_e('Sort by discount', 'super-product-filter'); ?><span class="dashicons dashicons-arrow-down-alt2"></span></span>
                        </div>

                        <div class="swpf-sale-product">
                            <div class="swpf-sale-thumb" aria-hidden="true">
                                <span class="swpf-sale-onsale"><?php esc_html_e('Sale!', 'super-product-filter'); ?></span>
                                <span class="dashicons dashicons-filter"></span>
                            </div>

                            <div class="swpf-sale-info">
                                <h3><?php esc_html_e('Super WooCommerce Product Filter', 'super-product-filter'); ?></h3>
                                <p class="swpf-sale-price"><del><?php esc_html_e('Regular price', 'super-product-filter'); ?></del> <ins><?php echo esc_html($this->off()); ?></ins></p>
                                <ul>
                                    <?php foreach ($perks as $perk) { ?>
                                        <li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php echo esc_html($perk); ?></li>
                                    <?php } ?>
                                </ul>
                                <a class="swpf-sale-cta" href="<?php echo esc_url(self::PRO_URL); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-cart" aria-hidden="true"></span><?php echo esc_html($sale['button']); ?></a>
                                <span class="swpf-sale-note"><?php esc_html_e('The premium version of this plugin. Special price for a limited time.', 'super-product-filter'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        }

    }

    new SWPF_Sale();
}
