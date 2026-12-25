<?php
/**
 * Plugin Name:       SiteLumi – AI Chatbot for Your Website
 * Description:       Adds your SiteLumi AI chatbot to every page of your site. It answers visitors from your own pages, in your brand, and hands the conversation to your team when a person is needed.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            SiteLumi
 * Author URI:        https://getsitelumi.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sitelumi
 *
 * @package SiteLumi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SITELUMI_VERSION', '1.0.0' );
define( 'SITELUMI_OPTION', 'sitelumi_widget' );
define( 'SITELUMI_HANDLE', 'sitelumi-widget' );
define( 'SITELUMI_ORIGIN', 'https://getsitelumi.com' );

/**
 * The only address the chatbot script may be loaded from. A pasted snippet pointing anywhere else is refused,
 * so this plugin can never be used to load a script from an unknown server.
 *
 * @return string[]
 */
function sitelumi_allowed_hosts() {
	return array( 'getsitelumi.com', 'www.getsitelumi.com' );
}

/**
 * Returns "https://host" for an address on an allowed host, or an empty string.
 *
 * @param string $url Address taken from the pasted script.
 * @return string
 */
function sitelumi_clean_origin( $url ) {
	$parts = wp_parse_url( trim( (string) $url ) );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
		return '';
	}
	if ( 'https' !== strtolower( $parts['scheme'] ) || isset( $parts['port'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	$host = strtolower( $parts['host'] );
	if ( ! in_array( $host, sitelumi_allowed_hosts(), true ) ) {
		return '';
	}
	return 'https://' . $host;
}

/**
 * Reads the install script from the SiteLumi dashboard (or just the chatbot key) and returns the three values
 * the chatbot needs, or null when it does not look right.
 *
 * @param string $raw What the site owner pasted.
 * @return array|null
 */
function sitelumi_parse_snippet( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw || strlen( $raw ) > 2000 ) {
		return null;
	}

	$token_pattern = '/^[A-Za-z0-9_-]{8,128}$/';

	// A bare chatbot key is enough: the addresses default to SiteLumi.
	if ( preg_match( $token_pattern, $raw ) ) {
		return array(
			'token'      => $raw,
			'api_url'    => SITELUMI_ORIGIN,
			'client_url' => SITELUMI_ORIGIN,
		);
	}

	$read = function ( $name ) use ( $raw ) {
		if ( preg_match( '/' . preg_quote( $name, '/' ) . '\s*=\s*["\']([^"\']+)["\']/i', $raw, $m ) ) {
			return $m[1];
		}
		return '';
	};

	$token = $read( 'data-token' );
	if ( ! preg_match( $token_pattern, $token ) ) {
		return null;
	}

	// Any address in the script that is not on a SiteLumi host means this is not our script: refuse it.
	foreach ( array( 'src', 'data-client-url', 'data-api-url' ) as $attr ) {
		$value = $read( $attr );
		if ( '' !== $value && '' === sitelumi_clean_origin( $value ) ) {
			return null;
		}
	}

	$client = sitelumi_clean_origin( $read( 'data-client-url' ) );
	$api    = sitelumi_clean_origin( $read( 'data-api-url' ) );
	if ( '' === $client ) {
		$client = SITELUMI_ORIGIN;
	}
	if ( '' === $api ) {
		$api = $client;
	}

	return array(
		'token'      => $token,
		'api_url'    => $api,
		'client_url' => $client,
	);
}

/**
 * The saved settings, with defaults.
 *
 * @return array
 */
function sitelumi_get_settings() {
	$saved = get_option( SITELUMI_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args(
		$saved,
		array(
			'enabled'    => true,
			'token'      => '',
			'api_url'    => SITELUMI_ORIGIN,
			'client_url' => SITELUMI_ORIGIN,
		)
	);
}

/**
 * Cleans the settings form on save.
 *
 * @param mixed $input Posted values.
 * @return array
 */
function sitelumi_sanitize_settings( $input ) {
	$current = sitelumi_get_settings();
	$input   = is_array( $input ) ? $input : array();

	$snippet = isset( $input['snippet'] ) ? $input['snippet'] : '';
	$result  = array(
		'enabled'    => ! empty( $input['enabled'] ),
		'token'      => $current['token'],
		'api_url'    => $current['api_url'],
		'client_url' => $current['client_url'],
	);

	if ( '' !== trim( (string) $snippet ) ) {
		$parsed = sitelumi_parse_snippet( $snippet );
		if ( null === $parsed ) {
			add_settings_error(
				'sitelumi_messages',
				'sitelumi_invalid',
				__( 'That does not look like the SiteLumi install script. Copy it again from your SiteLumi dashboard and paste the whole thing.', 'sitelumi' ),
				'error'
			);
		} else {
			$result['token']      = $parsed['token'];
			$result['api_url']    = $parsed['api_url'];
			$result['client_url'] = $parsed['client_url'];
			add_settings_error( 'sitelumi_messages', 'sitelumi_saved', __( 'Saved. Your chatbot is on your site.', 'sitelumi' ), 'updated' );
		}
	} elseif ( isset( $input['remove'] ) ) {
		$result['token'] = '';
		add_settings_error( 'sitelumi_messages', 'sitelumi_removed', __( 'Removed. The chatbot is no longer on your site.', 'sitelumi' ), 'updated' );
	}

	return $result;
}

/**
 * Register the setting.
 */
function sitelumi_register_settings() {
	register_setting(
		'sitelumi_group',
		SITELUMI_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'sitelumi_sanitize_settings',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'sitelumi_register_settings' );

/**
 * Load the chatbot script on the public site.
 */
function sitelumi_enqueue_widget() {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}
	$settings = sitelumi_get_settings();
	if ( empty( $settings['enabled'] ) || '' === $settings['token'] ) {
		return;
	}
	$client = sitelumi_clean_origin( $settings['client_url'] );
	if ( '' === $client ) {
		return;
	}
	wp_enqueue_script(
		SITELUMI_HANDLE,
		$client . '/widget.js',
		array(),
		null, // The script is versioned by SiteLumi, so no ?ver= is added.
		array(
			'strategy'  => 'async',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sitelumi_enqueue_widget' );

/**
 * The chatbot reads its settings from data attributes on its own script tag.
 *
 * @param string $tag    The script tag.
 * @param string $handle Script handle.
 * @return string
 */
function sitelumi_script_attributes( $tag, $handle ) {
	if ( SITELUMI_HANDLE !== $handle ) {
		return $tag;
	}
	$settings = sitelumi_get_settings();
	$client   = sitelumi_clean_origin( $settings['client_url'] );
	$api      = sitelumi_clean_origin( $settings['api_url'] );
	if ( '' === $client ) {
		return $tag;
	}
	if ( '' === $api ) {
		$api = $client;
	}
	$attributes = sprintf(
		' data-token="%1$s" data-api-url="%2$s" data-client-url="%3$s"',
		esc_attr( $settings['token'] ),
		esc_url( $api ),
		esc_url( $client )
	);
	return preg_replace( '/<script\b/i', '<script' . $attributes, $tag, 1 );
}
add_filter( 'script_loader_tag', 'sitelumi_script_attributes', 10, 2 );

/**
 * Settings page under Settings → SiteLumi.
 */
function sitelumi_add_menu() {
	add_options_page(
		__( 'SiteLumi', 'sitelumi' ),
		__( 'SiteLumi', 'sitelumi' ),
		'manage_options',
		'sitelumi',
		'sitelumi_render_settings_page'
	);
}
add_action( 'admin_menu', 'sitelumi_add_menu' );

/**
 * Adds a Settings link on the Plugins screen.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function sitelumi_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=sitelumi' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'sitelumi' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'sitelumi_action_links' );

/**
 * Draws the settings page.
 */
function sitelumi_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = sitelumi_get_settings();
	$has_key  = '' !== $settings['token'];
	$active   = $has_key && ! empty( $settings['enabled'] );

	if ( $active ) {
		$status_text  = __( 'Your chatbot is on your site.', 'sitelumi' );
		$status_label = __( 'Live', 'sitelumi' );
		$status_class = 'is-on';
	} elseif ( $has_key ) {
		$status_text  = __( 'Your chatbot is set up but switched off.', 'sitelumi' );
		$status_label = __( 'Switched off', 'sitelumi' );
		$status_class = 'is-off';
	} else {
		$status_text  = __( 'Add your chatbot to this site in two steps.', 'sitelumi' );
		$status_label = __( 'Not set up', 'sitelumi' );
		$status_class = 'is-off';
	}
	?>
	<div class="wrap sitelumi-wrap">
		<header class="sitelumi-head">
			<svg class="sitelumi-mark" viewBox="0 0 32 32" fill="none" aria-hidden="true" focusable="false">
				<rect width="32" height="32" rx="9" fill="#ad46ff"/>
				<path d="M16 7.5c-4.97 0-9 3.58-9 8 0 2.3 1.1 4.37 2.86 5.83-.17 1.37-.77 2.6-1.66 3.53a.4.4 0 0 0 .32.68c2.06-.1 3.86-.83 5.2-1.95.73.17 1.49.26 2.28.26 4.97 0 9-3.58 9-8s-4.03-8.35-9-8.35Z" fill="#fff"/>
				<circle cx="16" cy="15.6" r="4.6" fill="#ad46ff" opacity="0.18"/>
				<circle cx="16" cy="15.6" r="2.6" fill="#ad46ff"/>
			</svg>
			<div>
				<h1><?php esc_html_e( 'SiteLumi', 'sitelumi' ); ?></h1>
				<p class="sitelumi-sub"><?php echo esc_html( $status_text ); ?></p>
			</div>
			<span class="sitelumi-pill <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_label ); ?></span>
		</header>
		<hr class="wp-header-end" style="display:none">
		<?php /* WordPress prints the saved/error notices for Settings pages itself, after the header above. */ ?>

		<div class="sitelumi-card">
			<ol class="sitelumi-steps">
				<li>
					<span>
						<?php
						printf(
							/* translators: %s: link to the SiteLumi dashboard. */
							esc_html__( 'Sign in to %s (the free plan works), open your chatbot and copy its install script.', 'sitelumi' ),
							'<a href="https://getsitelumi.com/dashboard" target="_blank" rel="noopener noreferrer">getsitelumi.com</a>'
						);
						?>
					</span>
				</li>
				<li><span><?php esc_html_e( 'Paste it below and save. You can also paste just the chatbot key.', 'sitelumi' ); ?></span></li>
			</ol>

			<form method="post" action="options.php">
				<?php settings_fields( 'sitelumi_group' ); ?>

				<div class="sitelumi-field">
					<label for="sitelumi-snippet"><?php esc_html_e( 'Install script', 'sitelumi' ); ?></label>
					<textarea id="sitelumi-snippet" name="<?php echo esc_attr( SITELUMI_OPTION ); ?>[snippet]" rows="4" placeholder="&lt;script src=&quot;https://getsitelumi.com/widget.js&quot; data-token=&quot;…&quot; async&gt;&lt;/script&gt;" autocomplete="off" spellcheck="false"></textarea>
					<?php if ( $has_key ) : ?>
						<p class="sitelumi-hint">
							<?php
							printf(
								/* translators: %s: the end of the saved chatbot key. */
								esc_html__( 'A chatbot is saved (key ending in %s). Paste a new script to replace it.', 'sitelumi' ),
								'<code>' . esc_html( substr( $settings['token'], -4 ) ) . '</code>'
							);
							?>
						</p>
					<?php endif; ?>
				</div>

				<div class="sitelumi-field">
					<span class="sitelumi-label"><?php esc_html_e( 'Show the chatbot', 'sitelumi' ); ?></span>
					<label class="sitelumi-toggle">
						<input type="checkbox" name="<?php echo esc_attr( SITELUMI_OPTION ); ?>[enabled]" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?> />
						<?php esc_html_e( 'Show the chatbot on every page', 'sitelumi' ); ?>
					</label>
				</div>

				<div class="sitelumi-actions">
					<?php submit_button( __( 'Save', 'sitelumi' ), 'primary', 'submit', false ); ?>
					<?php if ( $has_key ) : ?>
						<button type="submit" name="<?php echo esc_attr( SITELUMI_OPTION ); ?>[remove]" value="1" class="button button-secondary">
							<?php esc_html_e( 'Remove chatbot', 'sitelumi' ); ?>
						</button>
					<?php endif; ?>
				</div>
			</form>
		</div>

		<p class="sitelumi-foot">
			<?php esc_html_e( 'The chatbot is loaded from getsitelumi.com when a visitor opens one of your pages. If a caching or speed plugin delays or combines scripts, exclude widget.js from it.', 'sitelumi' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Loads the settings screen styles, on that screen only.
 *
 * @param string $hook Current admin page.
 */
function sitelumi_admin_styles( $hook ) {
	if ( 'settings_page_sitelumi' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'sitelumi-admin', plugins_url( 'admin.css', __FILE__ ), array(), SITELUMI_VERSION );
}
add_action( 'admin_enqueue_scripts', 'sitelumi_admin_styles' );


/**
 * Suggested text for Settings → Privacy, so site owners can describe the chatbot to their visitors.
 */
function sitelumi_privacy_policy_content() {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}
	$text = '<h2>' . esc_html__( 'SiteLumi chatbot', 'sitelumi' ) . '</h2>'
		. '<p>' . esc_html__( 'This site uses the SiteLumi chatbot. When you open the chat, your messages, and any name or email you choose to give, are sent to SiteLumi (getsitelumi.com), which processes them to answer you and to pass them to the site owner. SiteLumi sets a first-party identifier in your browser to recognise a returning visit.', 'sitelumi' ) . '</p>'
		. '<p>' . esc_html__( 'Read the SiteLumi privacy policy at https://getsitelumi.com/privacy.', 'sitelumi' ) . '</p>';
	wp_add_privacy_policy_content( __( 'SiteLumi', 'sitelumi' ), wp_kses_post( wpautop( $text, false ) ) );
}
add_action( 'admin_init', 'sitelumi_privacy_policy_content' );
