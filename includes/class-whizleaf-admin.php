<?php
/**
 * The plugin's admin page, the "Make a Whizleaf leaflet" bulk action and the connect flow.
 *
 * @package Whizleaf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything the shop's admin sees.
 */
class Whizleaf_Admin {

	const PAGE       = 'whizleaf';
	const CAPABILITY = 'manage_woocommerce';
	const BULK       = 'whizleaf_leaflet';

	/**
	 * @var Whizleaf_Api
	 */
	private $api;

	/**
	 * @param Whizleaf_Api $api The link to Whizleaf.
	 */
	public function __construct( Whizleaf_Api $api ) {
		$this->api = $api;
	}

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'come_back' ) );
		add_action( 'admin_post_whizleaf_send_all', array( $this, 'send_all' ) );
		add_action( 'admin_post_whizleaf_disconnect', array( $this, 'disconnect' ) );
		add_filter( 'bulk_actions-edit-product', array( $this, 'bulk_action' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( $this, 'handle_bulk' ), 10, 3 );
		add_filter( 'allowed_redirect_hosts', array( $this, 'allow_whizleaf' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WHIZLEAF_FILE ), array( $this, 'settings_link' ) );
	}

	public function menu() {
		add_submenu_page( 'woocommerce', __( 'Whizleaf leaflets', 'whizleaf' ), __( 'Whizleaf leaflets', 'whizleaf' ), self::CAPABILITY, self::PAGE, array( $this, 'page' ) );
	}

	/**
	 * @param string[] $links Plugin list links.
	 * @return string[]
	 */
	public function settings_link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( $this->page_url() ) . '">' . esc_html__( 'Connect', 'whizleaf' ) . '</a>' );

		return $links;
	}

	/**
	 * Lets wp_safe_redirect() send the browser to Whizleaf.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public function allow_whizleaf( $hosts ) {
		$hosts[] = (string) wp_parse_url( $this->api->base_url(), PHP_URL_HOST );

		return $hosts;
	}

	/**
	 * Back from Whizleaf with a one-time code: check the state, swap the code for a token.
	 */
	public function come_back() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the random state checked below plays the nonce's part.
		if ( ! isset( $_GET['page'], $_GET['whizleaf_code'], $_GET['state'] ) || self::PAGE !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to connect this shop.', 'whizleaf' ) );
		}
		$code     = sanitize_text_field( wp_unslash( $_GET['whizleaf_code'] ) );
		$state    = sanitize_text_field( wp_unslash( $_GET['state'] ) );
		// phpcs:enable
		$expected = (string) get_transient( $this->state_key() );
		delete_transient( $this->state_key() );
		if ( '' === $expected || ! hash_equals( $expected, $state ) ) {
			$this->redirect_with( 'error', __( 'The link request expired. Please connect again.', 'whizleaf' ) );
		}
		$result = $this->api->exchange( $code );
		if ( is_wp_error( $result ) ) {
			$this->redirect_with( 'error', $result->get_error_message() );
		}
		$this->redirect_with( 'connected', '' );
	}

	public function page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Whizleaf leaflets', 'whizleaf' ) . '</h1>';
		$this->notice();
		echo '<p>' . esc_html__( 'Make a printable promotional leaflet, a share page and social images from your products. Prices, sale prices and photos come straight from your shop.', 'whizleaf' ) . '</p>';

		if ( ! $this->api->is_connected() ) {
			$state = wp_generate_password( 32, false );
			set_transient( $this->state_key(), $state, 15 * MINUTE_IN_SECONDS );
			echo '<p>' . esc_html__( 'Connect this shop to your Whizleaf account. You can sign up there for free; the first leaflet is free too.', 'whizleaf' ) . '</p>';
			echo '<p><a class="button button-primary button-hero" href="' . esc_url( $this->api->connect_url( $this->page_url(), $state ) ) . '">' . esc_html__( 'Connect to Whizleaf', 'whizleaf' ) . '</a></p>';
			echo '<p class="description">' . esc_html__( 'Whizleaf receives only what you send: product names, prices, photos, links, SKUs and barcodes. It cannot change anything in your shop.', 'whizleaf' ) . '</p>';
			echo '</div>';

			return;
		}

		/* translators: %s: Whizleaf team name */
		echo '<p><strong>' . esc_html( sprintf( __( 'Connected to the Whizleaf team “%s”.', 'whizleaf' ), $this->api->team() ) ) . '</strong></p>';
		echo '<h2>' . esc_html__( 'Make a leaflet', 'whizleaf' ) . '</h2>';
		echo '<p>' . esc_html__( 'Choose products in Products → All Products, then pick “Make a Whizleaf leaflet” in the Bulk actions menu. Or send your whole shop (products on sale first) and tick what goes in on Whizleaf.', 'whizleaf' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'whizleaf_send_all' );
		echo '<input type="hidden" name="action" value="whizleaf_send_all">';
		submit_button( __( 'Send all products to Whizleaf', 'whizleaf' ), 'primary', 'submit', false );
		echo ' <a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'Choose products', 'whizleaf' ) . '</a>';
		echo '</form>';
		echo '<hr><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'whizleaf_disconnect' );
		echo '<input type="hidden" name="action" value="whizleaf_disconnect">';
		submit_button( __( 'Disconnect', 'whizleaf' ), 'secondary', 'submit', false );
		echo '</form></div>';
	}

	public function send_all() {
		$this->guard( 'whizleaf_send_all' );
		$this->send( Whizleaf_Products::all_ids() );
	}

	public function disconnect() {
		$this->guard( 'whizleaf_disconnect' );
		$this->api->disconnect();
		$this->redirect_with( 'disconnected', '' );
	}

	/**
	 * @param array<string, string> $actions Bulk actions of the products list.
	 * @return array<string, string>
	 */
	public function bulk_action( $actions ) {
		if ( current_user_can( self::CAPABILITY ) ) {
			$actions[ self::BULK ] = __( 'Make a Whizleaf leaflet', 'whizleaf' );
		}

		return $actions;
	}

	/**
	 * WordPress has checked the list's nonce before calling this.
	 *
	 * @param string $redirect Where WordPress would go back to.
	 * @param string $action   The chosen bulk action.
	 * @param int[]  $ids      Chosen product IDs.
	 * @return string
	 */
	public function handle_bulk( $redirect, $action, $ids ) {
		if ( self::BULK !== $action || ! current_user_can( self::CAPABILITY ) ) {
			return $redirect;
		}
		$this->send( array_map( 'intval', (array) $ids ) );

		return $redirect;
	}

	/**
	 * Sends the products and opens Whizleaf on the page where the shop ticks what goes in.
	 *
	 * @param int[] $ids Product IDs.
	 */
	private function send( array $ids ) {
		if ( ! $this->api->is_connected() ) {
			$this->redirect_with( 'error', __( 'Connect this shop to Whizleaf first.', 'whizleaf' ) );
		}
		$products = Whizleaf_Products::to_payload( $ids );
		if ( array() === $products ) {
			$this->redirect_with( 'error', __( 'None of the chosen products has a name and a price.', 'whizleaf' ) );
		}
		$url = $this->api->send( $products );
		if ( is_wp_error( $url ) ) {
			$this->redirect_with( 'error', $url->get_error_message() );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * @param string $nonce_action The form's nonce action.
	 */
	private function guard( $nonce_action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'whizleaf' ) );
		}
		check_admin_referer( $nonce_action );
	}

	private function notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only shows a message.
		$status  = isset( $_GET['whizleaf'] ) ? sanitize_key( wp_unslash( $_GET['whizleaf'] ) ) : '';
		$message = isset( $_GET['whizleaf_message'] ) ? sanitize_text_field( wp_unslash( $_GET['whizleaf_message'] ) ) : '';
		// phpcs:enable
		$texts = array(
			'connected'    => array( 'success', __( 'Connected. You can make your first leaflet now.', 'whizleaf' ) ),
			'disconnected' => array( 'info', __( 'Disconnected from Whizleaf.', 'whizleaf' ) ),
			'error'        => array( 'error', $message ),
		);
		if ( isset( $texts[ $status ] ) && '' !== $texts[ $status ][1] ) {
			printf( '<div class="notice notice-%1$s"><p>%2$s</p></div>', esc_attr( $texts[ $status ][0] ), esc_html( $texts[ $status ][1] ) );
		}
	}

	/**
	 * @param string $status  connected, disconnected or error.
	 * @param string $message The error to show.
	 */
	private function redirect_with( $status, $message ) {
		$args = array( 'whizleaf' => $status );
		if ( '' !== $message ) {
			$args['whizleaf_message'] = rawurlencode( $message );
		}
		wp_safe_redirect( add_query_arg( $args, $this->page_url() ) );
		exit;
	}

	/**
	 * @return string
	 */
	private function page_url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * One link request at a time per admin user.
	 *
	 * @return string
	 */
	private function state_key() {
		return 'whizleaf_state_' . get_current_user_id();
	}
}
