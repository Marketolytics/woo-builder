<?php
/**
 * Admin view: global settings.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

use STCWB\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s = Settings::all();

/**
 * Helper to fetch a setting value for the form.
 *
 * @param string $key Key.
 * @param string $fallback Default.
 * @return string
 */
$val = static function ( string $key, string $fallback = '' ) use ( $s ): string {
	return isset( $s[ $key ] ) && '' !== $s[ $key ] ? (string) $s[ $key ] : $fallback;
};
?>
<div class="wrap stcwb-wrap">
	<h1><?php esc_html_e( 'Ganexa Woo Builder — Settings', 'stc-woo-builder' ); ?></h1>

	<form method="post" action="options.php">
		<?php settings_fields( 'stcwb_settings_group' ); ?>

		<h2 class="title"><?php esc_html_e( 'Enquiry', 'stc-woo-builder' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="enquiry_email"><?php esc_html_e( 'Enquiry Email', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[enquiry_email]" id="enquiry_email" type="email" class="regular-text" value="<?php echo esc_attr( $val( 'enquiry_email', get_option( 'admin_email' ) ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="popup_title"><?php esc_html_e( 'Popup Title', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[popup_title]" id="popup_title" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'popup_title', __( 'Product Enquiry', 'stc-woo-builder' ) ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="button_text"><?php esc_html_e( 'Button Text', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[button_text]" id="button_text" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'button_text', __( 'Enquire Now', 'stc-woo-builder' ) ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="submit_text"><?php esc_html_e( 'Submit Button Text', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[submit_text]" id="submit_text" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'submit_text', __( 'Send Enquiry', 'stc-woo-builder' ) ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="success_message"><?php esc_html_e( 'Success Message', 'stc-woo-builder' ); ?></label></th>
				<td><textarea name="<?php echo esc_attr( Settings::OPTION ); ?>[success_message]" id="success_message" class="large-text" rows="2"><?php echo esc_textarea( $val( 'success_message', __( 'Thank you! Your enquiry has been sent.', 'stc-woo-builder' ) ) ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Replace Add To Cart', 'stc-woo-builder' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[replace_add_to_cart]" value="yes" <?php checked( $val( 'replace_add_to_cart', 'no' ), 'yes' ); ?> />
						<?php esc_html_e( 'Replace the WooCommerce Add To Cart button with “Enquire Now” site-wide.', 'stc-woo-builder' ); ?>
					</label>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Enquiry Form Fields', 'stc-woo-builder' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Choose which fields appear on the enquiry popup and which are required. Product details (ID, name, SKU, URL) are always captured automatically and never shown as editable inputs.', 'stc-woo-builder' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="name_label"><?php esc_html_e( 'Name Field Label', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[name_label]" id="name_label" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'name_label', __( 'Name', 'stc-woo-builder' ) ) ); ?>" />
					<p class="description"><?php esc_html_e( 'Always shown and required.', 'stc-woo-builder' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="mobile_label"><?php esc_html_e( 'Mobile Field Label', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[mobile_label]" id="mobile_label" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'mobile_label', __( 'Mobile Number', 'stc-woo-builder' ) ) ); ?>" />
					<p class="description"><?php esc_html_e( 'Always shown and required.', 'stc-woo-builder' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Product Summary', 'stc-woo-builder' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[form_show_product]" value="yes" <?php checked( $val( 'form_show_product', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show the product name & SKU summary at the top of the popup.', 'stc-woo-builder' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Email Field', 'stc-woo-builder' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[form_show_email]" value="yes" <?php checked( $val( 'form_show_email', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show Email field', 'stc-woo-builder' ); ?>
					</label>
					&nbsp;&nbsp;
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[form_require_email]" value="yes" <?php checked( $val( 'form_require_email', 'no' ), 'yes' ); ?> />
						<?php esc_html_e( 'Required', 'stc-woo-builder' ); ?>
					</label>
					&nbsp;&nbsp;
					<input name="<?php echo esc_attr( Settings::OPTION ); ?>[email_label]" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'email_label', __( 'Email', 'stc-woo-builder' ) ) ); ?>" placeholder="<?php esc_attr_e( 'Label', 'stc-woo-builder' ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Message Field', 'stc-woo-builder' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[form_show_message]" value="yes" <?php checked( $val( 'form_show_message', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show Message field', 'stc-woo-builder' ); ?>
					</label>
					&nbsp;&nbsp;
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[form_require_message]" value="yes" <?php checked( $val( 'form_require_message', 'no' ), 'yes' ); ?> />
						<?php esc_html_e( 'Required', 'stc-woo-builder' ); ?>
					</label>
					&nbsp;&nbsp;
					<input name="<?php echo esc_attr( Settings::OPTION ); ?>[message_label]" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'message_label', __( 'Message', 'stc-woo-builder' ) ) ); ?>" placeholder="<?php esc_attr_e( 'Label', 'stc-woo-builder' ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Consent Checkbox', 'stc-woo-builder' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[form_show_consent]" value="yes" <?php checked( $val( 'form_show_consent', 'no' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show a required consent / privacy checkbox (recommended for GDPR).', 'stc-woo-builder' ); ?>
					</label>
					<textarea name="<?php echo esc_attr( Settings::OPTION ); ?>[form_consent_text]" class="large-text" rows="2" style="margin-top:8px;"><?php echo esc_textarea( $val( 'form_consent_text', __( 'I agree to be contacted regarding this enquiry.', 'stc-woo-builder' ) ) ); ?></textarea>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Theme Colors', 'stc-woo-builder' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="primary_color"><?php esc_html_e( 'Primary Color', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[primary_color]" id="primary_color" type="text" class="stcwb-color" value="<?php echo esc_attr( $val( 'primary_color', '#2563eb' ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="secondary_color"><?php esc_html_e( 'Secondary Color', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[secondary_color]" id="secondary_color" type="text" class="stcwb-color" value="<?php echo esc_attr( $val( 'secondary_color', '#1e293b' ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="accent_color"><?php esc_html_e( 'Accent Color', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[accent_color]" id="accent_color" type="text" class="stcwb-color" value="<?php echo esc_attr( $val( 'accent_color', '#f59e0b' ) ); ?>" /></td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'SMTP / Email Delivery', 'stc-woo-builder' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable SMTP', 'stc-woo-builder' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[smtp_enabled]" value="yes" <?php checked( $val( 'smtp_enabled', 'no' ), 'yes' ); ?> />
						<?php esc_html_e( 'Send enquiry emails via a custom SMTP server.', 'stc-woo-builder' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_host"><?php esc_html_e( 'SMTP Host', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[smtp_host]" id="smtp_host" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'smtp_host' ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_port"><?php esc_html_e( 'SMTP Port', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[smtp_port]" id="smtp_port" type="text" class="small-text" value="<?php echo esc_attr( $val( 'smtp_port', '587' ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_secure"><?php esc_html_e( 'Encryption', 'stc-woo-builder' ); ?></label></th>
				<td>
					<select name="<?php echo esc_attr( Settings::OPTION ); ?>[smtp_secure]" id="smtp_secure">
						<?php
						foreach ( array( 'tls' => 'TLS', 'ssl' => 'SSL', '' => __( 'None', 'stc-woo-builder' ) ) as $k => $label ) {
							printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $val( 'smtp_secure', 'tls' ), $k, false ), esc_html( $label ) );
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_user"><?php esc_html_e( 'SMTP Username', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[smtp_user]" id="smtp_user" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'smtp_user' ) ); ?>" autocomplete="off" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_pass"><?php esc_html_e( 'SMTP Password', 'stc-woo-builder' ); ?></label></th>
				<td>
					<input name="<?php echo esc_attr( Settings::OPTION ); ?>[smtp_pass]" id="smtp_pass" type="password" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo $val( 'smtp_pass' ) ? '••••••••' : ''; ?>" />
					<p class="description"><?php esc_html_e( 'Leave blank to keep the existing password.', 'stc-woo-builder' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_from_email"><?php esc_html_e( 'From Email', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[smtp_from_email]" id="smtp_from_email" type="email" class="regular-text" value="<?php echo esc_attr( $val( 'smtp_from_email', get_option( 'admin_email' ) ) ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_from_name"><?php esc_html_e( 'From Name', 'stc-woo-builder' ); ?></label></th>
				<td><input name="<?php echo esc_attr( Settings::OPTION ); ?>[smtp_from_name]" id="smtp_from_name" type="text" class="regular-text" value="<?php echo esc_attr( $val( 'smtp_from_name', get_bloginfo( 'name' ) ) ); ?>" /></td>
			</tr>
		</table>

		<?php submit_button(); ?>
	</form>
</div>
