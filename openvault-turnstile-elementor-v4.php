<?php
/**
 * Plugin Name: OpenVault Human Check for Elementor Forms with Turnstile
 * Description: Cloudflare Turnstile for Elementor Pro forms: automatic on v4 atomic forms, and a Turnstile field for the classic form widget, popups included. Verified server-side.
 * Version:     1.2.3
 * Author:      OpenVault
 * Author URI:  https://openvault.pro
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: openvault-human-check-for-elementor-forms
 * Requires PHP: 7.4
 * Requires at least: 5.8
 * Requires Plugins: elementor
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class OV_Turnstile_E4 {

	const OPTION     = 'ov_turnstile_e4';
	// Server-side token verification endpoint required by the Turnstile service (see readme, External services).
	const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
	const VERSION    = '1.2.3';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->import_classic_settings();
		add_action( 'elementor_pro/forms/fields/register', array( $this, 'register_field' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
		add_filter( 'elementor_pro/atomic_forms/spam_check', array( $this, 'spam_check' ), 10, 4 );
	}

	public function get_options() {
		$defaults = array(
			'site_key'   => '',
			'secret_key' => '',
			'theme'      => 'auto',
			'size'       => 'normal',
			'appearance' => 'always',
			'execution'  => 'render',
			'action'     => 'elementor_form',
			'language'   => 'auto',
			'msg_incomplete' => __( 'Please complete the CAPTCHA verification.', 'openvault-human-check-for-elementor-forms' ),
			'msg_failed'     => __( 'CAPTCHA verification failed. Please try again.', 'openvault-human-check-for-elementor-forms' ),
		);
		return wp_parse_args( (array) get_option( self::OPTION, array() ), $defaults );
	}

	public function is_configured() {
		$o = $this->get_options();
		return ! empty( $o['site_key'] ) && ! empty( $o['secret_key'] );
	}

	/**
	 * Sites coming from the old classic-forms plugin keep their keys and messages.
	 * Its options are left in place, so going back to it loses nothing.
	 */
	private function import_classic_settings() {
		$o = (array) get_option( self::OPTION, array() );
		if ( ! empty( $o['site_key'] ) || '' === (string) get_option( 'cft_turnstile_site_key', '' ) ) {
			return;
		}
		$map = array(
			'cft_turnstile_site_key'         => 'site_key',
			'cft_turnstile_secret_key'       => 'secret_key',
			'cft_turnstile_theme'            => 'theme',
			'cft_turnstile_size'             => 'size',
			'cft_turnstile_language'         => 'language',
			'cft_turnstile_error_incomplete' => 'msg_incomplete',
			'cft_turnstile_error_failed'     => 'msg_failed',
		);
		foreach ( $map as $old => $new ) {
			$value = (string) get_option( $old, '' );
			if ( '' !== $value ) {
				$o[ $new ] = $value;
			}
		}
		update_option( self::OPTION, $o );
	}

	/* -------------------------------------------------- Classic form widget */

	public function register_field( $registrar ) {
		require_once plugin_dir_path( __FILE__ ) . 'includes/class-turnstile-field.php';
		$registrar->register( new OV_Turnstile_E4_Field() );
	}

	/* -------------------------------------------------- Frontend */

	public function enqueue_frontend() {
		if ( is_admin() || ! $this->is_configured() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check that skips the Elementor preview; nothing is processed.
		if ( isset( $_GET['elementor-preview'] ) ) {
			return;
		}

		$o   = $this->get_options();
		// Cloudflare requires api.js to be loaded from its own servers; it cannot be bundled (see readme, External services).
		$api = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=ovTurnstileE4Onload'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent

		wp_enqueue_script( 'ov-turnstile-api', $api, array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Cloudflare serves the current api.js; a version query string is not supported.
		wp_enqueue_script( 'ov-turnstile-e4', plugins_url( 'assets/frontend.js', __FILE__ ), array(), self::VERSION, true );
		wp_localize_script( 'ov-turnstile-e4', 'OVTurnstileE4', array(
			'siteKey'    => $o['site_key'],
			'theme'      => $o['theme'],
			'size'       => $o['size'],
			'appearance' => $o['appearance'],
			'execution'  => $o['execution'],
			'action'     => $o['action'],
			'language'   => $o['language'],
		) );
	}

	/* -------------------------------------------------- Verification */

	/**
	 * Hooked on elementor_pro/atomic_forms/spam_check.
	 * Return TRUE to flag the submission as spam (blocks it).
	 */
	public function spam_check( $is_spam, $form_fields = array(), $widget_settings = array(), $post_id = 0 ) {
		if ( $is_spam ) {
			return $is_spam; // Already flagged elsewhere.
		}
		if ( ! $this->is_configured() ) {
			return $is_spam;
		}

		$o     = $this->get_options();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs inside Elementor Pro's form submission, which verifies its own request; the token is checked against the provider below.
		$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';

		$result = $this->verify( $token, $o );

		return ! $result['ok'];
	}

	public function verify( $token, $o ) {
		if ( '' === $token ) {
			return array( 'ok' => false, 'reason' => 'missing_token' );
		}

		$resp = wp_remote_post( self::VERIFY_URL, array(
			'timeout' => 15,
			'body'    => array(
				'secret'   => $o['secret_key'],
				'response' => $token,
				'remoteip' => $this->client_ip(),
			),
		) );

		if ( is_wp_error( $resp ) ) {
			return array( 'ok' => false, 'reason' => 'http_error' );
		}

		$data = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( empty( $data['success'] ) ) {
			return array( 'ok' => false, 'reason' => 'verify_failed', 'data' => $data );
		}

		// Optional action binding (only if the widget was configured with an action).
		if ( ! empty( $o['action'] ) && isset( $data['action'] ) && '' !== $data['action'] && $data['action'] !== $o['action'] ) {
			return array( 'ok' => false, 'reason' => 'action_mismatch' );
		}

		return array( 'ok' => true );
	}

	private function client_ip() {
		$keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
		foreach ( $keys as $k ) {
			if ( ! empty( $_SERVER[ $k ] ) ) {
				$ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $k ] ) ) )[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
		return '';
	}

	/* -------------------------------------------------- Admin */

	public function admin_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'OpenVault Human Check', 'openvault-human-check-for-elementor-forms' ) . '</strong> ' . esc_html__( 'requires Elementor Pro to be installed and active.', 'openvault-human-check-for-elementor-forms' ) . '</p></div>';
		}
		// The old plugin loads the Turnstile API a second time on pages with its field.
		if ( defined( 'CFT_ELEMENTOR_VERSION' ) ) {
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'OpenVault Human Check', 'openvault-human-check-for-elementor-forms' ) . '</strong> ' . esc_html__( 'now includes the classic form field. Deactivate the old "Cloudflare Turnstile for Elementor Pro Forms" plugin: your forms and settings carry over.', 'openvault-human-check-for-elementor-forms' ) . '</p></div>';
		}
	}

	public function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=ov-turnstile-e4' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'openvault-human-check-for-elementor-forms' ) . '</a>' );
		return $links;
	}

	public function add_settings_page() {
		add_options_page(
			__( 'OpenVault Human Check', 'openvault-human-check-for-elementor-forms' ),
			__( 'Human Check', 'openvault-human-check-for-elementor-forms' ),
			'manage_options',
			'ov-turnstile-e4',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting( 'ov_turnstile_e4_group', self::OPTION, array( $this, 'sanitize' ) );
	}

	public function sanitize( $in ) {
		$out = $this->get_options();

		$out['site_key']   = sanitize_text_field( $in['site_key'] ?? '' );
		$out['secret_key'] = sanitize_text_field( $in['secret_key'] ?? '' );
		$out['theme']      = in_array( ( $in['theme'] ?? '' ), array( 'auto', 'light', 'dark' ), true ) ? $in['theme'] : 'auto';
		$out['size']       = in_array( ( $in['size'] ?? '' ), array( 'normal', 'flexible', 'compact' ), true ) ? $in['size'] : 'normal';
		$out['appearance'] = in_array( ( $in['appearance'] ?? '' ), array( 'always', 'execute', 'interaction-only' ), true ) ? $in['appearance'] : 'always';
		$out['execution']  = in_array( ( $in['execution'] ?? '' ), array( 'render', 'execute' ), true ) ? $in['execution'] : 'render';
		$out['action']     = sanitize_text_field( $in['action'] ?? '' );
		$out['language']   = sanitize_text_field( $in['language'] ?? 'auto' );
		$out['msg_incomplete'] = sanitize_textarea_field( $in['msg_incomplete'] ?? '' );
		$out['msg_failed']     = sanitize_textarea_field( $in['msg_failed'] ?? '' );

		return $out;
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$o = $this->get_options();
		$f = self::OPTION;
		?>
		<div class="wrap ov-suite">
			<div class="ov-suite-head"><span class="ov-suite-logo"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#c8ff3e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 2 2 7l10 5 10-5-10-5ZM2 17l10 5 10-5M2 12l10 5 10-5"/></svg></span><div><p class="ov-suite-eyebrow">OpenVault</p><h1><?php esc_html_e( 'OpenVault Human Check', 'openvault-human-check-for-elementor-forms' ); ?></h1></div></div>
			<hr class="wp-header-end">
			<p><?php
				echo wp_kses(
					__( 'Atomic (v4) forms are protected automatically. On the classic form widget, add a field of type <strong>Cloudflare Turnstile</strong>.', 'openvault-human-check-for-elementor-forms' ),
					array( 'strong' => array() )
				);
			?></p>
			<?php if ( ! $this->is_configured() ) : ?>
				<div class="notice notice-warning"><p><strong><?php esc_html_e( 'Inactive.', 'openvault-human-check-for-elementor-forms' ); ?></strong> <?php esc_html_e( 'Enter the Site Key and Secret Key (Cloudflare dashboard > Turnstile) to turn protection on.', 'openvault-human-check-for-elementor-forms' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'ov_turnstile_e4_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ov-site"><?php esc_html_e( 'Site Key', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><input id="ov-site" type="text" class="regular-text" name="<?php echo esc_attr( $f ); ?>[site_key]" value="<?php echo esc_attr( $o['site_key'] ); ?>" autocomplete="off" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-secret"><?php esc_html_e( 'Secret Key', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><input id="ov-secret" type="password" class="regular-text" name="<?php echo esc_attr( $f ); ?>[secret_key]" value="<?php echo esc_attr( $o['secret_key'] ); ?>" autocomplete="off" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-theme"><?php esc_html_e( 'Theme', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><select id="ov-theme" name="<?php echo esc_attr( $f ); ?>[theme]">
							<option value="auto" <?php selected( $o['theme'], 'auto' ); ?>><?php esc_html_e( 'Auto', 'openvault-human-check-for-elementor-forms' ); ?></option>
							<option value="light" <?php selected( $o['theme'], 'light' ); ?>><?php esc_html_e( 'Light', 'openvault-human-check-for-elementor-forms' ); ?></option>
							<option value="dark" <?php selected( $o['theme'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'openvault-human-check-for-elementor-forms' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-size"><?php esc_html_e( 'Size', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><select id="ov-size" name="<?php echo esc_attr( $f ); ?>[size]">
							<option value="normal" <?php selected( $o['size'], 'normal' ); ?>><?php esc_html_e( 'Normal', 'openvault-human-check-for-elementor-forms' ); ?></option>
							<option value="flexible" <?php selected( $o['size'], 'flexible' ); ?>><?php esc_html_e( 'Flexible', 'openvault-human-check-for-elementor-forms' ); ?></option>
							<option value="compact" <?php selected( $o['size'], 'compact' ); ?>><?php esc_html_e( 'Compact', 'openvault-human-check-for-elementor-forms' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-appearance"><?php esc_html_e( 'Appearance', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><select id="ov-appearance" name="<?php echo esc_attr( $f ); ?>[appearance]">
							<option value="always" <?php selected( $o['appearance'], 'always' ); ?>><?php esc_html_e( 'Always (visible)', 'openvault-human-check-for-elementor-forms' ); ?></option>
							<option value="execute" <?php selected( $o['appearance'], 'execute' ); ?>><?php esc_html_e( 'Execute', 'openvault-human-check-for-elementor-forms' ); ?></option>
							<option value="interaction-only" <?php selected( $o['appearance'], 'interaction-only' ); ?>><?php esc_html_e( 'Interaction only', 'openvault-human-check-for-elementor-forms' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-execution"><?php esc_html_e( 'Execution', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><select id="ov-execution" name="<?php echo esc_attr( $f ); ?>[execution]">
							<option value="render" <?php selected( $o['execution'], 'render' ); ?>><?php esc_html_e( 'Render (challenge on load)', 'openvault-human-check-for-elementor-forms' ); ?></option>
							<option value="execute" <?php selected( $o['execution'], 'execute' ); ?>><?php esc_html_e( 'Execute (challenge on submit)', 'openvault-human-check-for-elementor-forms' ); ?></option>
						</select></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-action"><?php esc_html_e( 'Action (optional)', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><input id="ov-action" type="text" class="regular-text" name="<?php echo esc_attr( $f ); ?>[action]" value="<?php echo esc_attr( $o['action'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-language"><?php esc_html_e( 'Language', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><input id="ov-language" type="text" class="small-text" name="<?php echo esc_attr( $f ); ?>[language]" value="<?php echo esc_attr( $o['language'] ); ?>" /> <span class="description">auto, es, en, ...</span></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-msg-incomplete"><?php esc_html_e( 'Message: not completed', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><textarea id="ov-msg-incomplete" class="regular-text" rows="2" name="<?php echo esc_attr( $f ); ?>[msg_incomplete]"><?php echo esc_textarea( $o['msg_incomplete'] ); ?></textarea> <p class="description"><?php esc_html_e( 'Classic form widget only.', 'openvault-human-check-for-elementor-forms' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="ov-msg-failed"><?php esc_html_e( 'Message: verification failed', 'openvault-human-check-for-elementor-forms' ); ?></label></th>
						<td><textarea id="ov-msg-failed" class="regular-text" rows="2" name="<?php echo esc_attr( $f ); ?>[msg_failed]"><?php echo esc_textarea( $o['msg_failed'] ); ?></textarea> <p class="description"><?php esc_html_e( 'Classic form widget only.', 'openvault-human-check-for-elementor-forms' ); ?></p></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}

OV_Turnstile_E4::instance();

// Same header and accents as the rest of the OpenVault suite.
add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'settings_page_ov-turnstile-e4' === $hook ) {
			wp_enqueue_style( 'openvault-suite', plugins_url( 'assets/ov-suite.css', __FILE__ ), array(), '1.0.0' );
		}
	}
);
