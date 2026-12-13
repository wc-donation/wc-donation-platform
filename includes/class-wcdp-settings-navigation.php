<?php
/**
 * Shared settings navigation for Donation Platform for WooCommerce.
 *
 * Renders the vertical settings navigation used by the base plugin and by
 * add-ons such as Donation Platform for WooCommerce Pro.
 *
 * @package WC_Donation_Platform
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!class_exists('WCDP_Settings_Navigation')) {
	/**
	 * Registry and renderer for the Donations settings tabs.
	 */
	class WCDP_Settings_Navigation
	{
		const PAGE = 'wc-settings';
		const TAB = 'wc-donation-platform';
		const QUERY_ARG = 'section';

		/**
		 * Shared instance.
		 *
		 * @var WCDP_Settings_Navigation|null
		 */
		private static $instance = null;

		/**
		 * Registered tabs keyed by identifier.
		 *
		 * @var array<string, array{label: string, callback: callable|null, priority: int, order: int}>
		 */
		private $tabs = array();

		/**
		 * Insertion counter used to keep registration order stable.
		 *
		 * @var int
		 */
		private $order = 0;

		public function __construct()
		{
			add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
		}

		/**
		 * Return the shared navigation instance.
		 *
		 * @return WCDP_Settings_Navigation
		 */
		public static function instance(): self
		{
			if (null === self::$instance) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Reset the shared instance. Intended for tests.
		 *
		 * @return void
		 */
		public static function reset(): void
		{
			self::$instance = null;
		}

		/**
		 * Register a settings tab.
		 *
		 * @param string        $id       Tab identifier, used as the section query arg.
		 * @param string        $label    Tab label.
		 * @param callable|null $callback Settings provider returning a settings array.
		 * @param array         $args     Optional arguments, supports `priority`.
		 * @return void
		 */
		public function register_tab(string $id, string $label, ?callable $callback = null, array $args = array()): void
		{
			$id = sanitize_key($id);
			if ('' === $id) {
				return;
			}

			$this->tabs[$id] = array(
				'label' => $label,
				'callback' => $callback,
				'priority' => isset($args['priority']) ? (int) $args['priority'] : 10,
				'order' => $this->order++,
			);
		}

		/**
		 * Check whether a tab is registered.
		 *
		 * @param string $id Tab identifier.
		 * @return bool
		 */
		public function has_tab(string $id): bool
		{
			return isset($this->tabs[sanitize_key($id)]);
		}

		/**
		 * Return registered tabs in display order.
		 *
		 * @return array<string, array{label: string, callback: callable|null, priority: int, order: int}>
		 */
		public function get_tabs(): array
		{
			$tabs = $this->tabs;

			uasort(
				$tabs,
				static function (array $a, array $b): int {
					if ($a['priority'] === $b['priority']) {
						return $a['order'] <=> $b['order'];
					}

					return $a['priority'] <=> $b['priority'];
				}
			);

			return $tabs;
		}

		/**
		 * Return tabs as a section id => label map.
		 *
		 * @return array<string, string>
		 */
		public function get_sections(): array
		{
			$sections = array();
			foreach ($this->get_tabs() as $id => $tab) {
				$sections[$id] = $tab['label'];
			}

			return $sections;
		}

		/**
		 * Resolve the currently requested tab.
		 *
		 * @return string
		 */
		public function get_current_tab(): string
		{
			$requested = !empty($_GET[self::QUERY_ARG]) ? sanitize_key(wp_unslash($_GET[self::QUERY_ARG])) : '';
			if ('' !== $requested && isset($this->tabs[$requested])) {
				return $requested;
			}

			$ids = array_keys($this->get_tabs());
			return $ids ? (string) $ids[0] : '';
		}

		/**
		 * Return the settings provided by a tab.
		 *
		 * @param string $id Tab identifier.
		 * @return array
		 */
		public function get_tab_settings(string $id): array
		{
			$id = sanitize_key($id);
			if (!isset($this->tabs[$id]) || !is_callable($this->tabs[$id]['callback'])) {
				return array();
			}

			$settings = call_user_func($this->tabs[$id]['callback'], array());
			return is_array($settings) ? $settings : array();
		}

		/**
		 * Build the admin URL for a tab.
		 *
		 * @param string $id Tab identifier.
		 * @return string
		 */
		public function get_url(string $id): string
		{
			return add_query_arg(
				array(
					'page' => self::PAGE,
					'tab' => self::TAB,
					self::QUERY_ARG => sanitize_key($id),
				),
				admin_url('admin.php')
			);
		}

		/**
		 * Render the vertical navigation and open the content wrapper.
		 *
		 * @param string|null $current Current tab identifier.
		 * @return void
		 */
		public function render(?string $current = null): void
		{
			$tabs = $this->get_tabs();
			if (empty($tabs)) {
				return;
			}

			if (null === $current) {
				$current = $this->get_current_tab();
			}

			echo '<div class="wcdp-settings-layout">';
			echo '<nav class="wcdp-settings-navigation" aria-label="' . esc_attr__('Donation settings', 'wc-donation-platform') . '">';

			foreach ($tabs as $id => $tab) {
				$class = $current === $id ? ' is-active' : '';
				echo '<a class="wcdp-settings-navigation__link' . esc_attr($class) . '" href="' . esc_url($this->get_url($id)) . '">';
				echo esc_html($tab['label']);
				echo '</a>';
			}

			echo '</nav><div class="wcdp-settings-content">';
		}

		/**
		 * Close the content wrapper opened by render().
		 *
		 * @return void
		 */
		public function close(): void
		{
			if (empty($this->tabs)) {
				return;
			}

			echo '</div></div>';
		}

		/**
		 * Enqueue the shared admin stylesheet on the Donations settings screen.
		 *
		 * @param string $hook_suffix Current admin page hook suffix.
		 * @return void
		 */
		public function enqueue_assets(string $hook_suffix): void
		{
			if ('woocommerce_page_wc-settings' !== $hook_suffix) {
				return;
			}

			if (empty($_GET['tab']) || self::TAB !== sanitize_key(wp_unslash($_GET['tab']))) {
				return;
			}

			if (!defined('WCDP_DIR_URL') || !defined('WCDP_VERSION')) {
				return;
			}

			wp_enqueue_style(
				'wcdp-admin',
				WCDP_DIR_URL . 'assets/css/wcdp-admin.css',
				array(),
				WCDP_VERSION
			);
		}
	}
}
