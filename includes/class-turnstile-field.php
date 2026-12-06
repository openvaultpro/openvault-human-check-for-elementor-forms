<?php

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Turnstile field for the classic Elementor Pro form widget.
 * The type stays "cf_turnstile" so forms built with the old plugin keep working.
 */
class OV_Turnstile_E4_Field extends \ElementorPro\Modules\Forms\Fields\Field_Base {

	public function get_type() {
		return 'cf_turnstile';
	}

	public function get_name() {
		return esc_html__( 'Cloudflare Turnstile', 'openvault-human-check-for-elementor-forms' );
	}

	public function render( $item, $item_index, $form ) {
		$plugin = OV_Turnstile_E4::instance();

		if ( ! $plugin->is_configured() ) {
			echo '<p style="color:red;">' . esc_html__( 'Cloudflare Turnstile: Site Key and Secret Key are not configured.', 'openvault-human-check-for-elementor-forms' ) . '</p>';
			return;
		}

		// The editor gets a placeholder: the frontend script does not load there.
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			echo '<div class="elementor-field" style="width:100%;">
				<div style="background:#f0f0f0;border:1px dashed #999;border-radius:4px;padding:15px 20px;display:flex;align-items:center;gap:10px;font-family:-apple-system,BlinkMacSystemFont,sans-serif;color:#555;max-width:300px;">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#f38020" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
					<span style="font-size:14px;font-weight:500;">Cloudflare Turnstile</span>
				</div>
			</div>';
			return;
		}

		printf(
			'<div class="elementor-field" style="width:100%%;"><div class="ov-turnstile-field"></div><input type="hidden" name="form_fields[%s]" class="ov-turnstile-response" value="" /></div>',
			esc_attr( $item['custom_id'] )
		);
	}

	public function validation( $field, $record, $ajax_handler ) {
		$plugin = OV_Turnstile_E4::instance();
		$o      = $plugin->get_options();

		if ( empty( $field['value'] ) ) {
			$ajax_handler->add_error( $field['id'], $o['msg_incomplete'] );
			return;
		}

		if ( ! $plugin->is_configured() ) {
			$ajax_handler->add_error( $field['id'], __( 'CAPTCHA configuration error. Please contact the site administrator.', 'openvault-human-check-for-elementor-forms' ) );
			return;
		}

		$result = $plugin->verify( $field['value'], $o );
		if ( ! $result['ok'] ) {
			$ajax_handler->add_error( $field['id'], $o['msg_failed'] );
		}
	}

	/** The token is not form data: keep it out of emails and submissions. */
	public function process_field( $field, $record, $ajax_handler ) {
		$record->remove_field( $field['id'] );
	}
}
