<?php
/**
 * Settings screen: Settings > Cornerbell, in tabs, with a live preview.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * The dashboard, plus export, import, reset and the click counts.
 */
class Cornerbell_Admin {

	const PAGE = 'cornerbell';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CORNERBELL_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'update_option_' . Cornerbell_Options::OPTION, array( __CLASS__, 'purge_caches' ) );
		add_action( 'add_option_' . Cornerbell_Options::OPTION, array( __CLASS__, 'purge_caches' ) );
		add_action( 'admin_post_cornerbell_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_cornerbell_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_cornerbell_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_cornerbell_reset_counts', array( __CLASS__, 'reset_counts' ) );
	}

	/**
	 * Add the page under Settings.
	 */
	public static function menu() {
		add_options_page( __( 'Cornerbell', 'cornerbell' ), __( 'Cornerbell', 'cornerbell' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/**
	 * Register the setting.
	 */
	public static function register() {
		// Create the option first, so the first save is cleaned only once.
		if ( false === get_option( Cornerbell_Options::OPTION ) ) {
			add_option( Cornerbell_Options::OPTION, array() );
		}
		register_setting(
			self::PAGE,
			Cornerbell_Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Cornerbell_Options', 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Suggested text for the site's privacy policy (Settings > Privacy).
	 */
	public static function privacy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . esc_html__( 'Our site shows buttons to contact us, for example on WhatsApp or by phone. They are plain links: nothing is sent to WhatsApp or anyone else when a page loads, and no cookies are set by these buttons.', 'cornerbell' ) . '</p>'
			. '<p>' . esc_html__( 'If you click a WhatsApp button, your browser opens WhatsApp (wa.me) with our number and a ready message, which may include the title and address of the page you were on, or the products in your cart. WhatsApp\'s own terms and privacy policy then apply: https://www.whatsapp.com/legal/privacy-policy', 'cornerbell' ) . '</p>'
			. '<p>' . esc_html__( 'If one of the buttons opens a live chat, that chat is provided by a chat service with its own terms and privacy policy. Name the service here and link to its policy.', 'cornerbell' ) . '</p>'
			. '<p>' . esc_html__( 'If click counting is turned on, the site adds one to a daily total for the button type you clicked. Nothing about you is stored.', 'cornerbell' ) . '</p>';
		wp_add_privacy_policy_content( __( 'Cornerbell (chat and call buttons)', 'cornerbell' ), wp_kses_post( $text ) );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'cornerbell' ) . '</a>' );
		return $links;
	}

	/**
	 * One reminder on the Plugins screen until a number is saved, and results of tools.
	 */
	public static function notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( 'plugins' === $screen->id && ! Cornerbell_Front::has_buttons() ) {
			printf(
				'<div class="notice notice-info is-dismissible"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
				esc_html__( 'Cornerbell is active. Add your WhatsApp or phone number to show the buttons.', 'cornerbell' ),
				esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ),
				esc_html__( 'Add a number', 'cornerbell' )
			);
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which message to show after our own redirect.
		$done = isset( $_GET['cornerbell_done'] ) ? sanitize_key( wp_unslash( $_GET['cornerbell_done'] ) ) : '';
		if ( 'settings_page_' . self::PAGE === $screen->id && '' !== $done ) {
			$messages = array(
				'imported' => array( 'success', __( 'Settings imported.', 'cornerbell' ) ),
				'badjson'  => array( 'error', __( 'Import failed: that is not a Cornerbell settings file.', 'cornerbell' ) ),
				'reset'    => array( 'success', __( 'All settings are back to their defaults.', 'cornerbell' ) ),
				'counts'   => array( 'success', __( 'Click counts cleared.', 'cornerbell' ) ),
			);
			if ( isset( $messages[ $done ] ) ) {
				printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $done ][0] ), esc_html( $messages[ $done ][1] ) );
			}
		}
	}

	/**
	 * Clear common page caches after saving, so a changed number shows at once.
	 */
	public static function purge_caches() {
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
	}

	/**
	 * Check the nonce and capability of a tool request.
	 *
	 * @param string $action Nonce action.
	 */
	private static function check( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'cornerbell' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Back to the dashboard.
	 *
	 * @param string $done Result key.
	 * @param string $tab  Tab to open.
	 */
	private static function back( $done, $tab = 'tools' ) {
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE . '&cornerbell_done=' . $done . '#' . $tab ) );
		exit;
	}

	/**
	 * Download the settings as JSON.
	 */
	public static function export() {
		self::check( 'cornerbell_export' );
		$data = array(
			'plugin'   => 'cornerbell',
			'version'  => CORNERBELL_VERSION,
			'settings' => Cornerbell_Options::get(),
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=cornerbell-settings-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Import settings pasted as JSON (cleaned exactly like a normal save).
	 */
	public static function import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'cornerbell' ), 403 );
		}
		check_admin_referer( 'cornerbell_import' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON text; decoded and every value cleaned by Cornerbell_Options::sanitize().
		$raw  = isset( $_POST['cornerbell_import'] ) ? wp_unslash( $_POST['cornerbell_import'] ) : '';
		$data = json_decode( (string) $raw, true );
		if ( ! is_array( $data ) || ! isset( $data['plugin'], $data['settings'] ) || 'cornerbell' !== $data['plugin'] || ! is_array( $data['settings'] ) ) {
			self::back( 'badjson' );
		}
		update_option( Cornerbell_Options::OPTION, Cornerbell_Options::sanitize( $data['settings'] ) );
		self::back( 'imported' );
	}

	/**
	 * Back to defaults.
	 */
	public static function reset() {
		self::check( 'cornerbell_reset' );
		update_option( Cornerbell_Options::OPTION, Cornerbell_Options::defaults() );
		self::back( 'reset', 'buttons' );
	}

	/**
	 * Clear the click counts.
	 */
	public static function reset_counts() {
		self::check( 'cornerbell_reset_counts' );
		delete_option( Cornerbell_Stats::OPTION );
		self::back( 'counts', 'clicks' );
	}

	/**
	 * Load the page's CSS and JS.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		Cornerbell_Front::register_assets();
		wp_enqueue_media();
		wp_enqueue_style( 'cornerbell' );
		wp_add_inline_style( 'cornerbell', Cornerbell_Front::inline_css() );
		wp_enqueue_style( 'cornerbell-admin', CORNERBELL_URL . 'assets/admin.css', array( 'cornerbell' ), CORNERBELL_VERSION );
		wp_add_inline_style( 'cornerbell-admin', wp_strip_all_tags( self::theme_button_preview_css() ) );
		wp_enqueue_script( 'cornerbell-admin', CORNERBELL_URL . 'assets/admin.js', array( 'wp-i18n' ), CORNERBELL_VERSION, true );
		wp_set_script_translations( 'cornerbell-admin', 'cornerbell' );
		$icons = array();
		foreach ( array_merge( Cornerbell_Options::CHANNEL_TYPES, array( 'bell', 'chat', 'close' ) ) as $k ) {
			$icons[ $k ] = Cornerbell_Links::icon( $k );
		}
		$fallback = array();
		foreach ( array_merge( Cornerbell_Options::CHANNEL_TYPES, array( 'launcher', 'team_title', 'team_subtitle', 'greeting', 'product_tpl', 'cart_tpl', 'item_tpl', 'message' ) ) as $k ) {
			$fallback[ $k ] = Cornerbell_Options::fallback_text( $k );
		}
		$s           = Cornerbell_Options::get();
		$type_colors = array();
		foreach ( Cornerbell_Options::CHANNEL_TYPES as $k ) {
			$type_colors[ $k ] = Cornerbell_Button::shade( Cornerbell_Options::type_colors( $k )[0] );
		}
		foreach ( array_reverse( $s['channels'] ) as $c ) {
			// A saved button's own colour wins (the first of each type).
			$c                       = Cornerbell_Links::channel( $c );
			$type_colors[ $c['type'] ] = Cornerbell_Button::shade( $c['bg'] );
		}
		$money = array( '2,450.00', '4,900.00', '380.00', '5,280.00', '30.00', '5,250.00' );
		if ( function_exists( 'wc_price' ) ) {
			$money = array_map( array( 'Cornerbell_Links', 'money' ), array( 2450, 4900, 380, 5280, 30, 5250 ) );
		}
		wp_add_inline_script(
			'cornerbell-admin',
			'window.cornerbellAdmin = ' . wp_json_encode(
				array(
					'icons'    => $icons,
					'fallback' => $fallback,
					'rest'     => esc_url_raw( rest_url( 'wp/v2/search' ) ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'site'     => get_bloginfo( 'name' ),
					'money'    => $money,
					'colors'   => $type_colors,
					'services' => Cornerbell_Options::services(),
					// What hiding the chat's own bubble cannot do for some services.
					'notes'    => array(
						'jivo'    => __( 'JivoChat has no command to hide its own bubble, so that bubble stays next to this button.', 'cornerbell' ),
						'brevo'   => __( 'After a visitor has opened the chat, Brevo\'s own bubble stays until they open another page.', 'cornerbell' ),
						'hubspot' => __( 'To hide its bubble, the HubSpot chat is taken off the page until this button is clicked, so its welcome messages do not pop up.', 'cornerbell' ),
					),
					'match'    => self::match_pages(),
					'woo'      => array(
						'order' => '' !== $s['woo']['order_label'] ? $s['woo']['order_label'] : Cornerbell_Options::fallback_text( 'order_label' ),
						'cart'  => '' !== $s['woo']['cart_label'] ? $s['woo']['cart_label'] : Cornerbell_Options::fallback_text( 'cart_label' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Field name for a path such as array( 'channels', 0, 'number' ).
	 *
	 * @param mixed ...$path Keys.
	 * @return string
	 */
	private static function name( ...$path ) {
		return Cornerbell_Options::OPTION . '[' . implode( '][', array_map( 'strval', $path ) ) . ']';
	}

	/**
	 * Country drop-down.
	 *
	 * @param string $name     Field name.
	 * @param string $selected ISO code.
	 */
	private static function country_select( $name, $selected ) {
		echo '<select class="cnbl-country" name="' . esc_attr( $name ) . '" aria-label="' . esc_attr__( 'Country', 'cornerbell' ) . '">';
		foreach ( Cornerbell_Phone::countries() as $code => $row ) {
			printf( '<option value="%1$s"%2$s>%3$s (+%4$s)</option>', esc_attr( $code ), selected( $selected, $code, false ), esc_html( $row[0] ), esc_html( $row[1] ) );
		}
		echo '</select>';
	}

	/**
	 * Checkbox.
	 *
	 * @param string $name    Field name.
	 * @param bool   $checked Checked.
	 * @param string $label   Label.
	 * @param string $id      ID ('' for none).
	 * @param string $value   Value.
	 */
	private static function checkbox( $name, $checked, $label, $id = '', $value = '1' ) {
		printf(
			'<label class="cnbl-check"><input type="checkbox" name="%1$s" value="%2$s"%3$s%4$s /> %5$s</label>',
			esc_attr( $name ),
			esc_attr( $value ),
			'' !== $id ? ' id="' . esc_attr( $id ) . '"' : '',
			checked( $checked, true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Select.
	 *
	 * @param string $name    Field name.
	 * @param string $value   Current value.
	 * @param array  $options value => label.
	 * @param string $id      ID ('' for none).
	 */
	private static function select( $name, $value, $options, $id = '' ) {
		echo '<select name="' . esc_attr( $name ) . '"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>';
		foreach ( $options as $k => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( (string) $k ), selected( (string) $value, (string) $k, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Device checkboxes.
	 *
	 * @param array $path    Option path to the devices list.
	 * @param array $devices Saved devices.
	 */
	private static function devices( $path, $devices ) {
		$names = array(
			'desktop' => __( 'Computers', 'cornerbell' ),
			'tablet'  => __( 'Tablets', 'cornerbell' ),
			'mobile'  => __( 'Phones', 'cornerbell' ),
		);
		echo '<span class="cnbl-devices">';
		foreach ( $names as $k => $label ) {
			self::checkbox( self::name( ...array_merge( $path, array( '' ) ) ), in_array( $k, (array) $devices, true ), $label, '', $k );
		}
		echo '</span>';
	}

	/**
	 * One channel card.
	 *
	 * @param string|int $i Row index or template placeholder.
	 * @param array      $c Channel.
	 */
	private static function channel_card( $i, $c ) {
		$c     = Cornerbell_Links::channel( $c );
		$phone = in_array( $c['type'], array( 'whatsapp', 'call', 'sms' ), true );
		$hints = array(
			'email'     => __( 'Email address', 'cornerbell' ),
			'telegram'  => __( 'Telegram username (without @) or t.me link', 'cornerbell' ),
			'messenger' => __( 'Facebook Page username or m.me link', 'cornerbell' ),
			'link'      => __( 'Any web address (https://...), or tel:, mailto:, sms:', 'cornerbell' ),
		);
		?>
		<div class="cnbl-card cnbl-channel" data-type="<?php echo esc_attr( $c['type'] ); ?>">
			<div class="cnbl-card-head">
				<span class="cnbl-chip-icon"><?php echo Cornerbell_Links::icon( $c['type'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG markup. ?></span>
				<strong class="cnbl-channel-name"><?php echo esc_html( Cornerbell_Options::channel_name( $c['type'] ) ); ?></strong>
				<input type="hidden" class="cnbl-type" name="<?php echo esc_attr( self::name( 'channels', $i, 'type' ) ); ?>" value="<?php echo esc_attr( $c['type'] ); ?>" />
				<?php self::checkbox( self::name( 'channels', $i, 'on' ), ! empty( $c['on'] ), __( 'Show', 'cornerbell' ) ); ?>
				<span class="cnbl-move">
					<button type="button" class="button-link cnbl-up" aria-label="<?php esc_attr_e( 'Move up', 'cornerbell' ); ?>">&#8593;</button>
					<button type="button" class="button-link cnbl-down" aria-label="<?php esc_attr_e( 'Move down', 'cornerbell' ); ?>">&#8595;</button>
					<button type="button" class="button-link button-link-delete cnbl-del"><?php esc_html_e( 'Remove', 'cornerbell' ); ?></button>
				</span>
			</div>
			<div class="cnbl-grid">
				<?php if ( $phone ) : ?>
					<label class="cnbl-wide"><?php echo esc_html( 'call' === $c['type'] ? __( 'Phone number', 'cornerbell' ) : __( 'Mobile number', 'cornerbell' ) ); ?>
						<span class="cnbl-phone">
							<?php self::country_select( self::name( 'channels', $i, 'country' ), $c['country'] ); ?>
							<input type="text" class="cnbl-number" name="<?php echo esc_attr( self::name( 'channels', $i, 'number' ) ); ?>" value="<?php echo esc_attr( Cornerbell_Phone::display( $c['number'] ) ); ?>" inputmode="tel" autocomplete="off" />
						</span>
						<?php if ( '' !== (string) $c['number'] ) : ?>
							<small class="cnbl-saved">
							<?php
							/* translators: %s: phone number in international format. */
							echo esc_html( sprintf( __( 'Saved as %s', 'cornerbell' ), Cornerbell_Phone::display( $c['number'] ) ) );
							?>
							</small>
						<?php endif; ?>
					</label>
				<?php elseif ( 'livechat' === $c['type'] ) : ?>
					<label class="cnbl-wide"><?php esc_html_e( 'Which chat is on your site?', 'cornerbell' ); ?>
						<select class="cnbl-service" name="<?php echo esc_attr( self::name( 'channels', $i, 'service' ) ); ?>">
							<?php foreach ( Cornerbell_Options::services() as $k => $name ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['service'], $k ); ?>><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
						<small class="cnbl-chat-known"><?php esc_html_e( 'This button opens that chat, next to your other buttons. The chat itself must be on your site already (its own plugin or code).', 'cornerbell' ); ?></small>
					</label>
					<label class="cnbl-wide cnbl-chat-own"><?php esc_html_e( 'The chat\'s own button (CSS selector)', 'cornerbell' ); ?>
						<input type="text" class="cnbl-sel" name="<?php echo esc_attr( self::name( 'channels', $i, 'sel' ) ); ?>" value="<?php echo esc_attr( $c['sel'] ); ?>" placeholder="#chat-button" maxlength="200" autocomplete="off" spellcheck="false" />
						<small><?php esc_html_e( 'For example #chat-button or .chat-launcher. This button presses it for the visitor, so it works when the chat\'s button is part of your page. The chat itself must be on your site already.', 'cornerbell' ); ?></small>
					</label>
					<span class="cnbl-wide"><?php self::checkbox( self::name( 'channels', $i, 'hide' ), ! empty( $c['hide'] ), __( 'Hide the chat\'s own bubble, so this button is the only one', 'cornerbell' ) ); ?> <small class="cnbl-chat-note" hidden></small></span>
				<?php else : ?>
					<label class="cnbl-wide"><?php echo esc_html( isset( $hints[ $c['type'] ] ) ? $hints[ $c['type'] ] : '' ); ?>
						<input type="text" class="cnbl-target" name="<?php echo esc_attr( self::name( 'channels', $i, 'target' ) ); ?>" value="<?php echo esc_attr( $c['target'] ); ?>" autocomplete="off" />
					</label>
				<?php endif; ?>
				<label><?php esc_html_e( 'Button text', 'cornerbell' ); ?>
					<input type="text" class="cnbl-label-in" name="<?php echo esc_attr( self::name( 'channels', $i, 'label' ) ); ?>" value="<?php echo esc_attr( $c['label'] ); ?>" placeholder="<?php echo esc_attr( Cornerbell_Options::fallback_text( $c['type'] ) ); ?>" maxlength="40" />
				</label>
				<label><?php esc_html_e( 'Button colour', 'cornerbell' ); ?><input type="color" class="cnbl-bg" name="<?php echo esc_attr( self::name( 'channels', $i, 'bg' ) ); ?>" value="<?php echo esc_attr( $c['bg'] ); ?>" /></label>
				<label><?php esc_html_e( 'Icon colour', 'cornerbell' ); ?><input type="color" class="cnbl-fg" name="<?php echo esc_attr( self::name( 'channels', $i, 'fg' ) ); ?>" value="<?php echo esc_attr( $c['fg'] ); ?>" /></label>
				<label><?php esc_html_e( 'Hover colour (empty: automatic)', 'cornerbell' ); ?><input type="text" class="cnbl-hover" name="<?php echo esc_attr( self::name( 'channels', $i, 'hover' ) ); ?>" value="<?php echo esc_attr( $c['hover'] ); ?>" maxlength="7" /></label>
			</div>
			<div class="cnbl-row-flex">
				<span class="cnbl-mini-label"><?php esc_html_e( 'Show on', 'cornerbell' ); ?></span>
				<?php self::devices( array( 'channels', $i, 'devices' ), $c['devices'] ); ?>
				<?php self::checkbox( self::name( 'channels', $i, 'hours' ), ! empty( $c['hours'] ), __( 'Follow office hours', 'cornerbell' ) ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * One team row.
	 *
	 * @param string|int $i Row index (or the template placeholder).
	 * @param array      $m Member.
	 */
	private static function member_row( $i, $m ) {
		$photo = ! empty( $m['photo'] ) ? wp_get_attachment_image_url( (int) $m['photo'], 'thumbnail' ) : '';
		$days  = array(
			'mon' => __( 'Mon', 'cornerbell' ),
			'tue' => __( 'Tue', 'cornerbell' ),
			'wed' => __( 'Wed', 'cornerbell' ),
			'thu' => __( 'Thu', 'cornerbell' ),
			'fri' => __( 'Fri', 'cornerbell' ),
			'sat' => __( 'Sat', 'cornerbell' ),
			'sun' => __( 'Sun', 'cornerbell' ),
		);
		?>
		<div class="cnbl-card cnbl-member">
			<div class="cnbl-member-top">
				<div class="cnbl-photo">
					<span class="cnbl-photo-img"><?php echo $photo ? '<img src="' . esc_url( $photo ) . '" alt="" />' : ''; ?></span>
					<input type="hidden" class="cnbl-photo-id" name="<?php echo esc_attr( self::name( 'team', 'members', $i, 'photo' ) ); ?>" value="<?php echo esc_attr( (string) (int) $m['photo'] ); ?>" />
					<button type="button" class="button button-small cnbl-photo-pick"><?php esc_html_e( 'Photo', 'cornerbell' ); ?></button>
					<button type="button" class="button-link cnbl-photo-clear"><?php esc_html_e( 'No photo', 'cornerbell' ); ?></button>
				</div>
				<div class="cnbl-grid">
					<label><?php esc_html_e( 'Name or team', 'cornerbell' ); ?><input type="text" class="cnbl-m-name" name="<?php echo esc_attr( self::name( 'team', 'members', $i, 'name' ) ); ?>" value="<?php echo esc_attr( $m['name'] ); ?>" placeholder="<?php esc_attr_e( 'Sales', 'cornerbell' ); ?>" maxlength="40" /></label>
					<label><?php esc_html_e( 'Second line', 'cornerbell' ); ?><input type="text" class="cnbl-m-role" name="<?php echo esc_attr( self::name( 'team', 'members', $i, 'role' ) ); ?>" value="<?php echo esc_attr( $m['role'] ); ?>" placeholder="<?php esc_attr_e( 'Sara, English and Arabic', 'cornerbell' ); ?>" maxlength="40" /></label>
					<label class="cnbl-wide"><?php esc_html_e( 'WhatsApp number', 'cornerbell' ); ?>
						<span class="cnbl-phone">
							<?php self::country_select( self::name( 'team', 'members', $i, 'country' ), $m['country'] ); ?>
							<input type="text" class="cnbl-m-number" name="<?php echo esc_attr( self::name( 'team', 'members', $i, 'number' ) ); ?>" value="<?php echo esc_attr( '' !== $m['number'] ? Cornerbell_Phone::display( $m['number'] ) : '' ); ?>" inputmode="tel" />
						</span>
					</label>
				</div>
			</div>
			<div class="cnbl-row-flex">
				<label><?php esc_html_e( 'Available', 'cornerbell' ); ?>
					<?php
					self::select(
						self::name( 'team', 'members', $i, 'hours' ),
						$m['hours'],
						array(
							'business' => __( 'During office hours', 'cornerbell' ),
							'always'   => __( 'Always', 'cornerbell' ),
							'custom'   => __( 'Own hours', 'cornerbell' ),
						)
					);
					?>
				</label>
				<span class="cnbl-own-hours">
					<?php foreach ( $days as $key => $day ) : ?>
						<label class="cnbl-day"><input type="checkbox" name="<?php echo esc_attr( self::name( 'team', 'members', $i, 'days', '' ) ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $m['days'], true ) ); ?> /> <?php echo esc_html( $day ); ?></label>
					<?php endforeach; ?>
					<input type="time" name="<?php echo esc_attr( self::name( 'team', 'members', $i, 'from' ) ); ?>" value="<?php echo esc_attr( $m['from'] ); ?>" aria-label="<?php esc_attr_e( 'From', 'cornerbell' ); ?>" />
					<input type="time" name="<?php echo esc_attr( self::name( 'team', 'members', $i, 'to' ) ); ?>" value="<?php echo esc_attr( $m['to'] ); ?>" aria-label="<?php esc_attr_e( 'To', 'cornerbell' ); ?>" />
				</span>
			</div>
			<label class="cnbl-block-label"><?php esc_html_e( 'Only on pages whose address contains (one per line, optional)', 'cornerbell' ); ?>
				<textarea rows="2" name="<?php echo esc_attr( self::name( 'team', 'members', $i, 'urls' ) ); ?>" placeholder="/product-category/sofas/"><?php echo esc_textarea( $m['urls'] ); ?></textarea>
			</label>
			<button type="button" class="button-link button-link-delete cnbl-remove"><?php esc_html_e( 'Remove contact', 'cornerbell' ); ?></button>
		</div>
		<?php
	}

	/**
	 * One rule box ("show only on" or "never show on").
	 *
	 * @param string $list  only or never.
	 * @param array  $r     Saved rules.
	 * @param array  $terms Terms grouped by taxonomy label.
	 */
	private static function rule_box( $list, $r, $terms ) {
		$special = array(
			'front'    => __( 'Front page', 'cornerbell' ),
			'blog'     => __( 'Blog and posts', 'cornerbell' ),
			'archive'  => __( 'Archives', 'cornerbell' ),
			'search'   => __( 'Search results', 'cornerbell' ),
			'404'      => __( 'Page not found (404)', 'cornerbell' ),
			'shop'     => __( 'Shop and product categories', 'cornerbell' ),
			'product'  => __( 'Product pages', 'cornerbell' ),
			'cart'     => __( 'Cart', 'cornerbell' ),
			'checkout' => __( 'Checkout', 'cornerbell' ),
			'account'  => __( 'My account', 'cornerbell' ),
		);
		if ( ! class_exists( 'WooCommerce' ) ) {
			unset( $special['shop'], $special['product'], $special['cart'], $special['checkout'], $special['account'] );
		}
		$picked = array();
		foreach ( (array) $r['ids'] as $id ) {
			$title         = get_the_title( (int) $id );
			$picked[ $id ] = '' !== $title ? $title : '#' . $id;
		}
		?>
		<div class="cnbl-rule" data-list="<?php echo esc_attr( $list ); ?>">
			<div class="cnbl-field">
				<span class="cnbl-mini-label"><?php esc_html_e( 'Pages, posts and products', 'cornerbell' ); ?></span>
				<div class="cnbl-picker">
					<input type="hidden" class="cnbl-ids" name="<?php echo esc_attr( self::name( 'rules', $list, 'ids' ) ); ?>" value="<?php echo esc_attr( implode( ',', array_keys( $picked ) ) ); ?>" />
					<span class="cnbl-picked">
						<?php foreach ( $picked as $id => $title ) : ?>
							<span class="cnbl-tag" data-id="<?php echo esc_attr( (string) $id ); ?>"><?php echo esc_html( $title ); ?> <button type="button" class="cnbl-untag" aria-label="<?php esc_attr_e( 'Remove', 'cornerbell' ); ?>">&times;</button></span>
						<?php endforeach; ?>
					</span>
					<input type="search" class="cnbl-search" placeholder="<?php esc_attr_e( 'Search by title...', 'cornerbell' ); ?>" aria-label="<?php esc_attr_e( 'Search pages, posts and products', 'cornerbell' ); ?>" />
					<ul class="cnbl-results" hidden></ul>
				</div>
			</div>
			<div class="cnbl-field">
				<span class="cnbl-mini-label"><?php esc_html_e( 'All of these types', 'cornerbell' ); ?></span>
				<span class="cnbl-checks">
				<?php
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
					if ( 'attachment' !== $type->name ) {
						self::checkbox( self::name( 'rules', $list, 'types', '' ), in_array( $type->name, (array) $r['types'], true ), $type->labels->name, '', $type->name );
					}
				}
				?>
				</span>
			</div>
			<?php foreach ( $terms as $tax_label => $list_terms ) : ?>
				<div class="cnbl-field">
					<span class="cnbl-mini-label"><?php echo esc_html( $tax_label ); ?></span>
					<span class="cnbl-checks cnbl-scroll">
						<?php
						foreach ( $list_terms as $term ) {
							self::checkbox( self::name( 'rules', $list, 'terms', '' ), in_array( (int) $term->term_id, array_map( 'intval', (array) $r['terms'] ), true ), $term->name, '', (string) $term->term_id );
						}
						?>
					</span>
				</div>
			<?php endforeach; ?>
			<div class="cnbl-field">
				<span class="cnbl-mini-label"><?php esc_html_e( 'Special pages', 'cornerbell' ); ?></span>
				<span class="cnbl-checks">
					<?php
					foreach ( $special as $k => $label ) {
						self::checkbox( self::name( 'rules', $list, 'special', '' ), in_array( $k, (array) $r['special'], true ), $label, '', $k );
					}
					?>
				</span>
			</div>
			<label class="cnbl-block-label"><?php esc_html_e( 'Page addresses that contain (one per line)', 'cornerbell' ); ?>
				<textarea rows="2" name="<?php echo esc_attr( self::name( 'rules', $list, 'urls' ) ); ?>" placeholder="/landing/"><?php echo esc_textarea( $r['urls'] ); ?></textarea>
			</label>
		</div>
		<?php
	}

	/**
	 * Terms for the rule boxes, grouped by taxonomy.
	 *
	 * @return array label => WP_Term[]
	 */
	private static function rule_terms() {
		$out = array();
		foreach ( array( 'category', 'post_tag', 'product_cat', 'product_tag' ) as $tax ) {
			if ( ! taxonomy_exists( $tax ) ) {
				continue;
			}
			$terms = get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
					'number'     => 200,
				)
			);
			if ( is_array( $terms ) && $terms ) {
				$obj                       = get_taxonomy( $tax );
				$out[ $obj->labels->name ] = $terms;
			}
		}
		return $out;
	}

	/**
	 * A tab panel opening tag.
	 *
	 * @param string $key Tab key.
	 */
	private static function panel( $key ) {
		printf( '<section class="cnbl-panel-tab" data-panel="%1$s" role="tabpanel" aria-labelledby="cnbl-tab-%1$s">', esc_attr( $key ) );
	}

	/**
	 * A text input in a label.
	 *
	 * @param string $label       Label.
	 * @param string $name        Field name.
	 * @param string $value       Value.
	 * @param string $placeholder Placeholder.
	 * @param string $id          ID.
	 * @param int    $max         Max length.
	 * @param string $cls         Label class.
	 */
	private static function text( $label, $name, $value, $placeholder = '', $id = '', $max = 40, $cls = '' ) {
		printf(
			'<label%1$s>%2$s<input type="text" name="%3$s" value="%4$s" placeholder="%5$s"%6$s maxlength="%7$d" /></label>',
			'' !== $cls ? ' class="' . esc_attr( $cls ) . '"' : '',
			esc_html( $label ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $placeholder ),
			'' !== $id ? ' id="' . esc_attr( $id ) . '"' : '',
			(int) $max
		);
	}

	/**
	 * Pages "Match my store" copies from: a product page (its Add to cart button) and the shop page (grid buttons).
	 * A simple product in stock comes first, since a variable product's button is greyed out until a choice is made.
	 *
	 * @return array { product: string, grid: string, home: string } Addresses, empty when there is none.
	 */
	private static function match_pages() {
		$out = array(
			'product' => '',
			'grid'    => '',
			'home'    => home_url( '/' ),
		);
		if ( ! function_exists( 'wc_get_products' ) ) {
			return $out;
		}
		$tries = array(
			array(
				'type'         => 'simple',
				'stock_status' => 'instock',
			),
			array(),
		);
		foreach ( $tries as $args ) {
			$ids = wc_get_products(
				array_merge(
					array(
						'status'  => 'publish',
						'limit'   => 1,
						'orderby' => 'date',
						'order'   => 'DESC',
						'return'  => 'ids',
					),
					$args
				)
			);
			if ( $ids ) {
				$out['product'] = (string) get_permalink( (int) $ids[0] );
				break;
			}
		}
		$shop = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		if ( $shop > 0 && 'publish' === get_post_status( $shop ) ) {
			$out['grid'] = (string) get_permalink( $shop );
		}
		return $out;
	}

	/**
	 * A number input in a label.
	 *
	 * @param string $label Label.
	 * @param string $name  Field name.
	 * @param int    $value Value.
	 * @param int    $min   Min.
	 * @param int    $max   Max.
	 * @param string $id    ID.
	 */
	private static function number( $label, $name, $value, $min, $max, $id = '' ) {
		printf(
			'<label>%1$s<input type="number" min="%2$d" max="%3$d" name="%4$s" value="%5$d"%6$s /></label>',
			esc_html( $label ),
			(int) $min,
			(int) $max,
			esc_attr( $name ),
			(int) $value,
			'' !== $id ? ' id="' . esc_attr( $id ) . '"' : ''
		);
	}

	/**
	 * The "Order and in-page buttons" card in the Look tab.
	 *
	 * @param array $b   Button style settings.
	 * @param bool  $woo WooCommerce is active.
	 */
	private static function button_style_card( $b, $woo ) {
		$places = array(
			'product'  => __( 'Product page', 'cornerbell' ),
			'grid'     => __( 'Shop grid', 'cornerbell' ),
			'cart'     => __( 'Cart', 'cornerbell' ),
			'checkout' => __( 'Checkout', 'cornerbell' ),
		);
		?>
		<div class="cnbl-card" id="cnbl-btn-card">
			<h2><?php esc_html_e( 'Order and in-page buttons', 'cornerbell' ); ?></h2>
			<p class="description">
				<?php
				echo esc_html(
					$woo
						? __( 'The Order on WhatsApp buttons (product page, shop grid, cart, checkout, Ask about this product) and the buttons of the blocks and shortcodes. The floating buttons keep their own look above. One button can have its own look: see the Shortcode builder in the Tools tab.', 'cornerbell' )
						: __( 'The buttons of the blocks and shortcodes. The floating buttons keep their own look above. One button can have its own look: see the Shortcode builder in the Tools tab.', 'cornerbell' )
				);
				?>
			</p>
			<div class="cnbl-match" id="cnbl-match">
				<p><button type="button" class="button button-primary" id="cnbl-match-btn"><?php esc_html_e( 'Match my store', 'cornerbell' ); ?></button>
				<span class="cnbl-match-status" id="cnbl-match-status" role="status" aria-live="polite"></span></p>
				<p class="description"><?php esc_html_e( 'Opens one of your product pages in the background, copies the look of its Add to cart button (colours, corners, font, size) and fills in the settings below. Nothing leaves your site. Check the preview, then click Save Changes.', 'cornerbell' ); ?></p>
				<details class="cnbl-match-more">
					<summary><?php esc_html_e( 'Copy from another page', 'cornerbell' ); ?></summary>
					<label for="cnbl-match-url"><?php esc_html_e( 'Address of a page on this site with the button to copy', 'cornerbell' ); ?></label>
					<input type="url" class="regular-text" id="cnbl-match-url" value="" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" />
				</details>
			</div>
			<div class="cnbl-grid">
				<label><?php esc_html_e( 'Style', 'cornerbell' ); ?>
					<?php
					self::select(
						self::name( 'btn', 'preset' ),
						$b['preset'],
						array(
							'theme'  => __( 'Match my theme\'s buttons', 'cornerbell' ),
							'match'  => __( 'Copy of my shop\'s button', 'cornerbell' ),
							'pill'   => __( 'Cornerbell pill', 'cornerbell' ),
							'custom' => __( 'Custom shape and text', 'cornerbell' ),
						),
						'cnbl-btn-preset'
					);
					?>
				</label>
				<label><?php esc_html_e( 'Colours', 'cornerbell' ); ?>
					<?php
					self::select(
						self::name( 'btn', 'colors' ),
						$b['colors'],
						array(
							'own'    => __( 'WhatsApp green', 'cornerbell' ),
							'theme'  => __( 'My theme\'s colours', 'cornerbell' ),
							'custom' => __( 'My own colours', 'cornerbell' ),
						),
						'cnbl-btn-colors'
					);
					?>
				</label>
			</div>
			<p class="description"><?php esc_html_e( '"Custom" starts from your theme\'s buttons and changes the corners, border, text and height. "WhatsApp green" gives each button its own colour from the Buttons tab.', 'cornerbell' ); ?></p>
			<p class="description cnbl-btn-match-note"><?php esc_html_e( '"Copy of my shop\'s button" uses the values below and none of your theme\'s button styles, so a theme that forces its own button colours cannot change it. Click Match my store again after you change your theme.', 'cornerbell' ); ?></p>
			<p class="description cnbl-btn-pill-note"><?php esc_html_e( 'The pill has no theme colours: it uses the button\'s own colour, or your own colours.', 'cornerbell' ); ?></p>
			<div class="cnbl-grid cnbl-btn-color-opts">
				<?php
				$colors = array(
					'bg'  => array( __( 'Background', 'cornerbell' ), '#1fa855' ),
					'fg'  => array( __( 'Text', 'cornerbell' ), '#ffffff' ),
					'hbg' => array( __( 'Background on hover', 'cornerbell' ), '' ),
					'hfg' => array( __( 'Text on hover', 'cornerbell' ), '' ),
					'bc'  => array( __( 'Border colour', 'cornerbell' ), '' ),
				);
				foreach ( $colors as $k => $row ) {
					$value = '' !== $b[ $k ] ? $b[ $k ] : ( 'hfg' === $k ? $b['fg'] : $b['bg'] );
					printf(
						'<label>%1$s<input type="color" id="%2$s" name="%3$s" value="%4$s" /></label>',
						esc_html( $row[0] ),
						esc_attr( 'cnbl-btn-' . $k ),
						esc_attr( self::name( 'btn', $k ) ),
						esc_attr( $value )
					);
				}
				?>
			</div>
			<div class="cnbl-grid cnbl-btn-custom-opts">
				<?php
				self::number( __( 'Corner radius (px, 0 = square)', 'cornerbell' ), self::name( 'btn', 'radius' ), $b['radius'], 0, 60, 'cnbl-btn-radius' );
				self::number( __( 'Border width (px)', 'cornerbell' ), self::name( 'btn', 'bw' ), $b['bw'], 0, 6, 'cnbl-btn-bw' );
				self::number( __( 'Text size (px)', 'cornerbell' ), self::name( 'btn', 'fs' ), $b['fs'], 11, 28, 'cnbl-btn-fs' );
				self::number( __( 'Height (px)', 'cornerbell' ), self::name( 'btn', 'h' ), $b['h'], 28, 80, 'cnbl-btn-h' );
				?>
				<label><?php esc_html_e( 'Text weight', 'cornerbell' ); ?>
					<?php
					self::select(
						self::name( 'btn', 'fw' ),
						$b['fw'],
						array(
							'300' => __( 'Light', 'cornerbell' ),
							'400' => __( 'Normal', 'cornerbell' ),
							'500' => __( 'Medium', 'cornerbell' ),
							'600' => __( 'Semi-bold', 'cornerbell' ),
							'700' => __( 'Bold', 'cornerbell' ),
							'800' => __( 'Extra bold', 'cornerbell' ),
						),
						'cnbl-btn-fw'
					);
					?>
				</label>
				<?php self::checkbox( self::name( 'btn', 'upper' ), $b['upper'], __( 'CAPITAL LETTERS', 'cornerbell' ), 'cnbl-btn-upper' ); ?>
			</div>
			<div class="cnbl-grid cnbl-btn-match-opts">
				<?php
				self::text( __( 'Font (empty: the page\'s font)', 'cornerbell' ), self::name( 'btn', 'ff' ), $b['ff'], '', 'cnbl-btn-ff', 200 );
				printf(
					'<label>%1$s<input type="number" min="-2" max="10" step="0.1" name="%2$s" value="%3$s" id="cnbl-btn-ls" /></label>',
					esc_html__( 'Letter spacing (px)', 'cornerbell' ),
					esc_attr( self::name( 'btn', 'ls' ) ),
					esc_attr( (string) (float) $b['ls'] )
				);
				self::number( __( 'Space left and right of the text (px)', 'cornerbell' ), self::name( 'btn', 'pad' ), $b['pad'], 0, 60, 'cnbl-btn-pad' );
				self::number( __( 'Phones: text size (px, 0 = as above)', 'cornerbell' ), self::name( 'btn', 'fs_m' ), $b['fs_m'], 0, 28, 'cnbl-btn-fs-m' );
				self::number( __( 'Phones: height (px, 0 = as above)', 'cornerbell' ), self::name( 'btn', 'h_m' ), $b['h_m'], 0, 80, 'cnbl-btn-h-m' );
				?>
			</div>
			<?php if ( $woo ) : ?>
				<details class="cnbl-btn-match-opts cnbl-btn-grid">
					<summary><?php esc_html_e( 'Shop grid buttons (empty = as above)', 'cornerbell' ); ?></summary>
					<p class="description"><?php esc_html_e( 'Many shops show smaller or differently coloured buttons in the product grid. Match my store fills these in from your shop page.', 'cornerbell' ); ?></p>
					<div class="cnbl-grid">
						<?php
						$g      = (array) $b['g'];
						$gfield = static function ( $label, $key, $attrs ) use ( $g ) {
							printf(
								'<label>%1$s<input %2$s name="%3$s" value="%4$s" id="%5$s" /></label>',
								esc_html( $label ),
								$attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed strings below.
								esc_attr( self::name( 'btn', 'g', $key ) ),
								esc_attr( isset( $g[ $key ] ) ? (string) $g[ $key ] : '' ),
								esc_attr( 'cnbl-btn-g-' . str_replace( '_', '-', $key ) )
							);
						};
						$hex = 'type="text" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="#000000"';
						$gfield( __( 'Background', 'cornerbell' ), 'bg', $hex );
						$gfield( __( 'Text', 'cornerbell' ), 'fg', $hex );
						$gfield( __( 'Background on hover', 'cornerbell' ), 'hbg', $hex );
						$gfield( __( 'Text on hover', 'cornerbell' ), 'hfg', $hex );
						$gfield( __( 'Border colour', 'cornerbell' ), 'bc', $hex );
						$gfield( __( 'Border width (px)', 'cornerbell' ), 'bw', 'type="number" min="0" max="6"' );
						$gfield( __( 'Corner radius (px)', 'cornerbell' ), 'r', 'type="number" min="0" max="60"' );
						$gfield( __( 'Height (px)', 'cornerbell' ), 'h', 'type="number" min="24" max="80"' );
						$gfield( __( 'Text size (px)', 'cornerbell' ), 'fs', 'type="number" min="10" max="28"' );
						$gfield( __( 'Text weight (300 to 800)', 'cornerbell' ), 'fw', 'type="number" min="300" max="800" step="100"' );
						$gfield( __( 'Space left and right of the text (px)', 'cornerbell' ), 'pad', 'type="number" min="0" max="60"' );
						$gfield( __( 'Phones: text size (px)', 'cornerbell' ), 'fs_m', 'type="number" min="10" max="28"' );
						$gfield( __( 'Phones: height (px)', 'cornerbell' ), 'h_m', 'type="number" min="24" max="80"' );
						?>
					</div>
				</details>
			<?php endif; ?>
			<?php if ( $woo ) : ?>
				<fieldset class="cnbl-btn-full">
					<legend><?php esc_html_e( 'Full width', 'cornerbell' ); ?></legend>
					<?php
					foreach ( $places as $k => $label ) {
						self::checkbox( self::name( 'btn', 'full', '' ), in_array( $k, (array) $b['full'], true ), $label, 'cnbl-btn-full-' . $k, $k );
					}
					?>
				</fieldset>
			<?php endif; ?>
			<?php self::checkbox( self::name( 'btn', 'icon' ), $b['icon'], __( 'Show the icon', 'cornerbell' ), 'cnbl-btn-icon' ); ?>
			<div class="cnbl-grid">
				<label><?php esc_html_e( 'Icon', 'cornerbell' ); ?>
					<?php
					self::select(
						self::name( 'btn', 'icon_at' ),
						$b['icon_at'],
						array(
							'before' => __( 'Before the text', 'cornerbell' ),
							'after'  => __( 'After the text', 'cornerbell' ),
						),
						'cnbl-btn-icon-at'
					);
					?>
				</label>
			</div>
			<h3><?php esc_html_e( 'Preview', 'cornerbell' ); ?></h3>
			<div class="cnbl-bp" id="cnbl-btn-preview">
				<div class="cnbl-bp-row" data-place="product">
					<span class="cnbl-bp-qty">1</span>
					<span class="cnbl-bp-btn cnbl-bp-theme"><?php esc_html_e( 'Add to cart', 'cornerbell' ); ?></span>
					<span class="cnbl-bp-btn cnbl-bp-ours"><span class="cnbl-bp-label"><?php esc_html_e( 'Order on WhatsApp', 'cornerbell' ); ?></span></span>
				</div>
				<div class="cnbl-bp-row cnbl-bp-col" data-place="cart">
					<span class="cnbl-bp-btn cnbl-bp-theme cnbl-bp-wide"><?php esc_html_e( 'Proceed to checkout', 'cornerbell' ); ?></span>
					<span class="cnbl-bp-btn cnbl-bp-ours"><span class="cnbl-bp-label"><?php esc_html_e( 'Send my order on WhatsApp', 'cornerbell' ); ?></span></span>
				</div>
			</div>
			<p class="description cnbl-btn-match-note"><?php esc_html_e( 'With "Copy of my shop\'s button", the sample Add to cart is the copy too, so you can compare the two.', 'cornerbell' ); ?></p>
			<p class="description cnbl-btn-theme-note">
				<?php
				echo esc_html(
					wp_theme_has_theme_json()
						? __( 'The sample Add to cart and Proceed to checkout buttons use your theme\'s button settings. On the site, "Match my theme\'s buttons" uses the same classes as your theme\'s own buttons next to it.', 'cornerbell' )
						: __( 'Your theme styles its buttons in its own stylesheet, so this preview shows a typical button. On the site, "Match my theme\'s buttons" uses the same classes as your theme\'s own buttons next to it.', 'cornerbell' )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * The "Shortcode builder" card in the Tools tab: pick the options, see the button, copy the shortcode.
	 * Its fields have no name, so they are never saved or sent with the settings.
	 *
	 * @param bool $woo WooCommerce is active.
	 */
	private static function shortcode_builder_card( $woo ) {
		$types = array();
		foreach ( Cornerbell_Options::TYPES as $t ) {
			$types[ $t ] = Cornerbell_Options::channel_name( $t );
		}
		$as_set = __( 'As set in the Look tab', 'cornerbell' );
		$yes_no = array(
			''    => $as_set,
			'yes' => __( 'Yes', 'cornerbell' ),
			'no'  => __( 'No', 'cornerbell' ),
		);
		$field  = static function ( $label, $id, $control, $cls = '' ) {
			// $control is built from escaped pieces just below.
			echo '<label' . ( '' !== $cls ? ' class="' . esc_attr( $cls ) . '"' : '' ) . ' for="' . esc_attr( $id ) . '">' . esc_html( $label ) . $control . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		};
		$select = static function ( $id, $options ) {
			$html = '<select id="' . esc_attr( $id ) . '">';
			foreach ( $options as $k => $label ) {
				$html .= '<option value="' . esc_attr( (string) $k ) . '">' . esc_html( $label ) . '</option>';
			}
			return $html . '</select>';
		};
		$input  = static function ( $id, $type = 'text', $more = '' ) {
			return '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '"' . $more . ' />';
		};
		?>
		<div class="cnbl-card" id="cnbl-sb-card">
			<h2><?php esc_html_e( 'Shortcode builder: a custom button anywhere', 'cornerbell' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Make one button with its own text, number, message and look. Copy the shortcode and paste it into any page, post, widget or product description. Nothing here is saved: it only writes the shortcode for you. In the block editor you can use the "Custom Contact Button" block instead.', 'cornerbell' ); ?></p>
			<div class="cnbl-sb">
				<div class="cnbl-sb-fields">
					<div class="cnbl-grid">
						<?php
						$kinds = array( 'button' => __( 'A contact button', 'cornerbell' ) );
						if ( $woo ) {
							$kinds['order'] = __( 'Order button for a product', 'cornerbell' );
							$kinds['cart']  = __( 'Order button for the cart', 'cornerbell' );
						}
						$field( __( 'What to make', 'cornerbell' ), 'cnbl-sb-kind', $select( 'cnbl-sb-kind', $kinds ) );
						$field( __( 'Type', 'cornerbell' ), 'cnbl-sb-type', $select( 'cnbl-sb-type', $types ), 'cnbl-sb-for-button' );
						$field( __( 'Text on the button', 'cornerbell' ), 'cnbl-sb-label', $input( 'cnbl-sb-label', 'text', ' maxlength="80"' ) );
						$field( __( 'Number or address', 'cornerbell' ), 'cnbl-sb-to', $input( 'cnbl-sb-to', 'text', ' maxlength="200" dir="ltr"' ) . '<span class="description" id="cnbl-sb-to-help"></span>', 'cnbl-sb-for-button' );
						$field( __( 'Product ID', 'cornerbell' ), 'cnbl-sb-product', $input( 'cnbl-sb-product', 'number', ' min="1" step="1"' ) . '<span class="description">' . esc_html__( 'Leave empty on a product page: the button then orders that product.', 'cornerbell' ) . '</span>', 'cnbl-sb-for-order' );
						$field( __( 'Email subject', 'cornerbell' ), 'cnbl-sb-subject', $input( 'cnbl-sb-subject', 'text', ' maxlength="150"' ), 'cnbl-sb-for-email' );
						?>
						<label class="cnbl-wide cnbl-sb-for-message" for="cnbl-sb-message"><?php esc_html_e( 'Ready message', 'cornerbell' ); ?>
							<textarea id="cnbl-sb-message" rows="3" maxlength="1000"></textarea>
							<span class="description"><?php esc_html_e( 'Leave empty to use your saved message. Tags you can use: {page_title}, {page_url}, {site_name}, and on product pages {product_name}, {product_price}, {product_sku}.', 'cornerbell' ); ?></span>
						</label>
					</div>
					<p class="description cnbl-sb-for-order"><?php esc_html_e( 'Order buttons use your order message from the WooCommerce tab and go to your saved WhatsApp number (or the product\'s own number).', 'cornerbell' ); ?></p>
					<p class="description cnbl-sb-for-cart"><?php esc_html_e( 'The cart button sends everything in the shopper\'s cart with your cart message from the WooCommerce tab. It shows only while the cart has something in it.', 'cornerbell' ); ?></p>

					<h3><?php esc_html_e( 'Look', 'cornerbell' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Leave a field empty and the button follows the Look tab. Each field you fill changes only that one thing.', 'cornerbell' ); ?></p>
					<div class="cnbl-grid">
						<?php
						$field(
							__( 'Style', 'cornerbell' ),
							'cnbl-sb-style',
							$select(
								'cnbl-sb-style',
								array(
									''       => $as_set,
									'theme'  => __( 'Match my theme\'s buttons', 'cornerbell' ),
									'match'  => __( 'Copy of my shop\'s button', 'cornerbell' ),
									'pill'   => __( 'Cornerbell pill', 'cornerbell' ),
									'custom' => __( 'Custom shape and text', 'cornerbell' ),
								)
							)
						);
						$field( __( 'Corner radius (px, 0 = square)', 'cornerbell' ), 'cnbl-sb-radius', $input( 'cnbl-sb-radius', 'number', ' min="0" max="60"' ) );
						$field( __( 'Border width (px)', 'cornerbell' ), 'cnbl-sb-border', $input( 'cnbl-sb-border', 'number', ' min="0" max="6"' ) );
						$field( __( 'Text size (px)', 'cornerbell' ), 'cnbl-sb-size', $input( 'cnbl-sb-size', 'number', ' min="11" max="28"' ) );
						$field( __( 'Height (px)', 'cornerbell' ), 'cnbl-sb-height', $input( 'cnbl-sb-height', 'number', ' min="28" max="80"' ) );
						$field(
							__( 'Text weight', 'cornerbell' ),
							'cnbl-sb-weight',
							$select(
								'cnbl-sb-weight',
								array(
									''    => $as_set,
									'400' => __( 'Normal', 'cornerbell' ),
									'500' => __( 'Medium', 'cornerbell' ),
									'600' => __( 'Semi-bold', 'cornerbell' ),
									'700' => __( 'Bold', 'cornerbell' ),
								)
							)
						);
						$field( __( 'CAPITAL LETTERS', 'cornerbell' ), 'cnbl-sb-uppercase', $select( 'cnbl-sb-uppercase', $yes_no ) );
						$field(
							__( 'Alignment', 'cornerbell' ),
							'cnbl-sb-align',
							$select(
								'cnbl-sb-align',
								array(
									''       => __( 'Default', 'cornerbell' ),
									'left'   => __( 'Left', 'cornerbell' ),
									'center' => __( 'Center', 'cornerbell' ),
									'right'  => __( 'Right', 'cornerbell' ),
								)
							)
						);
						$field(
							__( 'Icon', 'cornerbell' ),
							'cnbl-sb-icon',
							$select(
								'cnbl-sb-icon',
								array(
									''       => $as_set,
									'before' => __( 'Before the text', 'cornerbell' ),
									'after'  => __( 'After the text', 'cornerbell' ),
									'no'     => __( 'No icon', 'cornerbell' ),
								)
							)
						);
						$field( __( 'Follow office hours', 'cornerbell' ), 'cnbl-sb-hours', $select( 'cnbl-sb-hours', array_merge( array( '' => __( 'As the saved button', 'cornerbell' ) ), array_slice( $yes_no, 1, null, true ) ) ), 'cnbl-sb-for-button' );
						$field( __( 'Open in a new tab', 'cornerbell' ), 'cnbl-sb-newtab', $select( 'cnbl-sb-newtab', array_merge( array( '' => __( 'Automatic', 'cornerbell' ) ), array_slice( $yes_no, 1, null, true ) ) ), 'cnbl-sb-for-link' );
						$field( __( 'Extra CSS class', 'cornerbell' ), 'cnbl-sb-class', $input( 'cnbl-sb-class', 'text', ' maxlength="60" dir="ltr"' ) );
						?>
						<label class="cnbl-check" for="cnbl-sb-full"><input type="checkbox" id="cnbl-sb-full" /> <?php esc_html_e( 'Full width', 'cornerbell' ); ?></label>
					</div>
					<label class="cnbl-check" for="cnbl-sb-colors"><input type="checkbox" id="cnbl-sb-colors" /> <?php esc_html_e( 'Give this button its own colours', 'cornerbell' ); ?></label>
					<div class="cnbl-grid" id="cnbl-sb-color-opts" hidden>
						<?php
						$colors = array(
							'color'        => array( __( 'Background', 'cornerbell' ), '#178041' ),
							'text'         => array( __( 'Text', 'cornerbell' ), '#ffffff' ),
							'hover'        => array( __( 'Background on hover', 'cornerbell' ), '#178041' ),
							'hover-text'   => array( __( 'Text on hover', 'cornerbell' ), '#ffffff' ),
							'border-color' => array( __( 'Border colour', 'cornerbell' ), '#178041' ),
						);
						foreach ( $colors as $k => $row ) {
							$field( $row[0], 'cnbl-sb-' . $k, $input( 'cnbl-sb-' . $k, 'color', ' value="' . esc_attr( $row[1] ) . '"' ) );
						}
						?>
					</div>
				</div>
				<div class="cnbl-sb-out">
					<h3><?php esc_html_e( 'Preview', 'cornerbell' ); ?></h3>
					<div class="cnbl-bp cnbl-sb-stage" id="cnbl-sb-preview"><span class="cnbl-bp-btn cnbl-bp-ours"><span class="cnbl-bp-label"></span></span></div>
					<p class="description"><?php esc_html_e( 'A sketch of the button. On the site it takes your theme\'s real button style, plus what you set here.', 'cornerbell' ); ?></p>
					<h3><label for="cnbl-sb-code"><?php esc_html_e( 'Your shortcode', 'cornerbell' ); ?></label></h3>
					<textarea id="cnbl-sb-code" class="code" rows="4" readonly dir="ltr" spellcheck="false"></textarea>
					<p>
						<button type="button" class="button button-primary" id="cnbl-sb-copy"><?php esc_html_e( 'Copy shortcode', 'cornerbell' ); ?></button>
						<button type="button" class="button" id="cnbl-sb-clear"><?php esc_html_e( 'Start again', 'cornerbell' ); ?></button>
						<span id="cnbl-sb-copied" class="cnbl-saved" role="status" aria-live="polite" data-done="<?php esc_attr_e( 'Copied. Paste it where you want the button.', 'cornerbell' ); ?>" data-fail="<?php esc_attr_e( 'Select the shortcode and copy it.', 'cornerbell' ); ?>"></span>
					</p>
				</div>
			</div>
			<details class="cnbl-sb-ref" id="cnbl-sb-ref" open>
				<summary><?php esc_html_e( 'Every option of the shortcodes', 'cornerbell' ); ?></summary>
				<?php
				$button = array(
					'type'    => __( 'whatsapp (default), call, sms, email, telegram, messenger or link.', 'cornerbell' ),
					'label'   => __( 'The text on the button. Left out: the saved button\'s text.', 'cornerbell' ),
					'to'      => __( 'Where it goes: a phone number (whatsapp, call, sms), an email address, a Telegram or Messenger username, or a web address (link). Left out: the contact saved in the Buttons tab.', 'cornerbell' ),
					'message' => __( 'Text typed in for the visitor (whatsapp, sms, and the body of an email). Tags: {page_title}, {page_url}, {site_name}, and on product pages {product_name}, {product_price}, {product_sku}. Type \n for a new line. Left out: your saved message. message="" sends none.', 'cornerbell' ),
					'subject' => __( 'The subject of an email button. Left out: your site\'s name.', 'cornerbell' ),
					'hours'   => __( 'yes or no: whether the button follows your office hours. Left out: same as the saved button of this type.', 'cornerbell' ),
					'new_tab' => __( 'yes or no, for link buttons. Left out: web addresses open in a new tab.', 'cornerbell' ),
				);
				$order  = array(
					'product' => __( 'A product ID. Left out: the product of the page the shortcode is on.', 'cornerbell' ),
					'cart'    => __( 'yes to send the whole cart instead of one product.', 'cornerbell' ),
					'label'   => __( 'The text on the button. Left out: your saved order text.', 'cornerbell' ),
				);
				$look   = array(
					'style'            => __( 'theme (your theme\'s buttons), match (the copy of your shop\'s button made by Match my store), pill or custom (the custom shape from the Look tab). Left out: as set in the Look tab.', 'cornerbell' ),
					'color'            => __( 'Background colour, as a hex code such as #1fa855. Setting any colour gives the button its own colours.', 'cornerbell' ),
					'text_color'       => __( 'Text and icon colour. Left out: white or black, whichever reads better.', 'cornerbell' ),
					'hover_color'      => __( 'Background when the pointer is on the button. Left out: same as color.', 'cornerbell' ),
					'hover_text_color' => __( 'Text when the pointer is on the button. Left out: same as text_color.', 'cornerbell' ),
					'border_color'     => __( 'Border colour (shows when border is above 0). Left out: same as color.', 'cornerbell' ),
					'border'           => __( 'Border width in pixels, 0 to 6.', 'cornerbell' ),
					'radius'           => __( 'Corner radius in pixels, 0 (square) to 60.', 'cornerbell' ),
					'size'             => __( 'Text size in pixels, 11 to 28.', 'cornerbell' ),
					'height'           => __( 'Smallest height in pixels, 28 to 80.', 'cornerbell' ),
					'weight'           => __( '400, 500, 600 or 700 (normal to bold).', 'cornerbell' ),
					'uppercase'        => __( 'yes for CAPITAL LETTERS, no to switch them off.', 'cornerbell' ),
					'full_width'       => __( 'yes to make the button as wide as its place.', 'cornerbell' ),
					'icon'             => __( 'no to hide the icon.', 'cornerbell' ),
					'icon_position'    => __( 'before or after the text.', 'cornerbell' ),
					'align'            => __( 'left, center or right.', 'cornerbell' ),
					'class'            => __( 'An extra CSS class for your own styling.', 'cornerbell' ),
				);
				$tables = array(
					array( '[cornerbell_button]', __( 'One contact button.', 'cornerbell' ), $button ),
				);
				if ( $woo ) {
					$tables[] = array( '[cornerbell_order]', __( 'An order button for a product or for the cart (WooCommerce).', 'cornerbell' ), $order );
				}
				$tables[] = array( __( 'Look, for both shortcodes', 'cornerbell' ), __( 'Leave any of these out to follow the Look tab.', 'cornerbell' ), $look );
				foreach ( $tables as $t ) {
					echo '<h4><code>' . esc_html( $t[0] ) . '</code> <span>' . esc_html( $t[1] ) . '</span></h4><table class="widefat striped"><tbody>';
					foreach ( $t[2] as $name => $text ) {
						echo '<tr><th scope="row"><code>' . esc_html( $name ) . '</code></th><td>' . esc_html( $text ) . '</td></tr>';
					}
					echo '</tbody></table>';
				}
				?>
				<p class="description"><?php esc_html_e( 'The older [cornerbell] shortcode still shows your saved buttons together: [cornerbell show="both"], show="all", or a list such as show="whatsapp,email", with align="left", "center" or "right".', 'cornerbell' ); ?></p>
			</details>
		</div>
		<?php
	}

	/**
	 * CSS for the preview's sample theme button, from the theme's own button settings (theme.json).
	 *
	 * @return string
	 */
	private static function theme_button_preview_css() {
		$generic = '.cnbl-bp .cnbl-bp-theme{background:#2c2d33;color:#fff;border-radius:3px;padding:.618em 1.416em;font-weight:600;border:0}';
		if ( ! function_exists( 'wp_get_global_styles' ) || ! wp_theme_has_theme_json() ) {
			return $generic;
		}
		$st  = (array) wp_get_global_styles( array( 'elements', 'button' ) );
		$val = static function ( $v ) {
			if ( is_array( $v ) ) {
				return '';
			}
			$v = (string) $v;
			if ( 0 === strpos( $v, 'var:' ) ) {
				$v = 'var(--wp--' . str_replace( '|', '--', substr( $v, 4 ) ) . ')';
			}
			return preg_match( '/^[a-zA-Z0-9#%(),.\-\s_"\']+$/', $v ) ? $v : '';
		};
		$map  = array(
			'background-color' => array( 'color', 'background' ),
			'color'            => array( 'color', 'text' ),
			'border-width'     => array( 'border', 'width' ),
			'border-style'     => array( 'border', 'style' ),
			'border-color'     => array( 'border', 'color' ),
			'font-size'        => array( 'typography', 'fontSize' ),
			'font-weight'      => array( 'typography', 'fontWeight' ),
			'font-family'      => array( 'typography', 'fontFamily' ),
			'line-height'      => array( 'typography', 'lineHeight' ),
			'text-transform'   => array( 'typography', 'textTransform' ),
			'letter-spacing'   => array( 'typography', 'letterSpacing' ),
		);
		$decl = array( 'border:0' );
		foreach ( $map as $prop => $path ) {
			if ( isset( $st[ $path[0] ][ $path[1] ] ) && '' !== $val( $st[ $path[0] ][ $path[1] ] ) ) {
				$decl[] = $prop . ':' . $val( $st[ $path[0] ][ $path[1] ] );
			}
		}
		if ( isset( $st['border']['width'] ) && ! isset( $st['border']['style'] ) ) {
			$decl[] = 'border-style:solid';
		}
		$radius = isset( $st['border']['radius'] ) ? $st['border']['radius'] : '';
		if ( is_array( $radius ) ) {
			$radius = isset( $radius['topLeft'] ) ? $radius['topLeft'] : '';
		}
		$decl[] = 'border-radius:' . ( '' !== $val( $radius ) ? $val( $radius ) : '0' );
		if ( isset( $st['spacing']['padding'] ) && is_array( $st['spacing']['padding'] ) ) {
			$pad = $st['spacing']['padding'];
			$sides = array();
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
				$sides[] = isset( $pad[ $side ] ) && '' !== $val( $pad[ $side ] ) ? $val( $pad[ $side ] ) : '.6em';
			}
			$decl[] = 'padding:' . implode( ' ', $sides );
		} else {
			$decl[] = 'padding:.6em 1.4em';
		}
		if ( ! isset( $st['color']['background'] ) ) {
			$decl[] = 'background-color:#111';
			$decl[] = 'color:#fff';
		}
		$vars = function_exists( 'wp_get_global_stylesheet' ) ? wp_get_global_stylesheet( array( 'variables' ) ) : '';
		// Only custom properties from the theme, scoped to the preview.
		$keep = preg_match_all( '/--wp--preset--[a-z0-9-]+:[^;}]+/', (string) $vars, $m ) ? implode( ';', array_unique( $m[0] ) ) : '';
		return '.cnbl-bp{' . $keep . '}.cnbl-bp .cnbl-bp-theme{' . implode( ';', $decl ) . '}';
	}

	/**
	 * The settings page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s       = Cornerbell_Options::get();
		$woo     = class_exists( 'WooCommerce' );
		$country = isset( $s['channels'][0]['country'] ) ? $s['channels'][0]['country'] : Cornerbell_Phone::guess_country();
		$blank   = array(
			'name'    => '',
			'role'    => '',
			'photo'   => 0,
			'number'  => '',
			'country' => $country,
			'hours'   => 'business',
			'days'    => array( 'mon', 'tue', 'wed', 'thu', 'fri' ),
			'from'    => '09:00',
			'to'      => '17:00',
			'urls'    => '',
		);
		$tabs    = array(
			'buttons' => __( 'Buttons', 'cornerbell' ),
			'team'    => __( 'Team', 'cornerbell' ),
			'look'    => __( 'Look', 'cornerbell' ),
			'rules'   => __( 'Display rules', 'cornerbell' ),
			'hours'   => __( 'Office hours', 'cornerbell' ),
		);
		if ( $woo ) {
			$tabs['woo'] = __( 'WooCommerce', 'cornerbell' );
		}
		$tabs['clicks'] = __( 'Clicks', 'cornerbell' );
		$tabs['tools']  = __( 'Tools', 'cornerbell' );
		$l              = $s['look'];
		?>
		<div class="wrap cnbl-admin">
			<h1><?php esc_html_e( 'Cornerbell: chat and call buttons', 'cornerbell' ); ?></h1>
			<nav class="nav-tab-wrapper cnbl-tabs" role="tablist">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="#<?php echo esc_attr( $key ); ?>" class="nav-tab" role="tab" data-tab="<?php echo esc_attr( $key ); ?>" id="cnbl-tab-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="cnbl-layout">
			<div class="cnbl-col">
			<section class="cnbl-panel-tab" data-panel="tools">
				<?php self::shortcode_builder_card( $woo ); ?>
			</section>
			<form method="post" action="options.php" class="cnbl-form" id="cnbl-form" novalidate>
				<?php settings_fields( self::PAGE ); ?>

				<?php self::panel( 'buttons' ); ?>
					<p class="description"><?php esc_html_e( 'The first button sits closest to the corner. Each button has its own colours, devices and office hours.', 'cornerbell' ); ?></p>
					<div class="cnbl-channels" data-max="<?php echo esc_attr( (string) Cornerbell_Options::MAX_CHANNELS ); ?>">
						<?php
						foreach ( $s['channels'] as $i => $c ) {
							self::channel_card( $i, $c );
						}
						?>
					</div>
					<?php foreach ( Cornerbell_Options::CHANNEL_TYPES as $type ) : ?>
						<template class="cnbl-channel-template" data-type="<?php echo esc_attr( $type ); ?>"><?php self::channel_card( '__i__', Cornerbell_Options::new_channel( $type, $country ) ); ?></template>
					<?php endforeach; ?>
					<p class="cnbl-add-row">
						<label for="cnbl-new-type"><?php esc_html_e( 'Add a button:', 'cornerbell' ); ?></label>
						<select id="cnbl-new-type">
							<?php foreach ( Cornerbell_Options::TYPES as $type ) : ?>
								<option value="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( Cornerbell_Options::channel_name( $type ) ); ?></option>
							<?php endforeach; ?>
							<option value="livechat"><?php esc_html_e( 'Live chat (Tawk.to, Crisp, Tidio and more)', 'cornerbell' ); ?></option>
							<option value="livechat:custom"><?php esc_html_e( 'Another live chat (not in the list)', 'cornerbell' ); ?></option>
						</select>
						<button type="button" class="button cnbl-add-channel"><?php esc_html_e( 'Add', 'cornerbell' ); ?></button>
					</p>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Ready message', 'cornerbell' ); ?></h2>
						<textarea id="cnbl-message" rows="3" name="<?php echo esc_attr( self::name( 'message' ) ); ?>" placeholder="<?php echo esc_attr( Cornerbell_Options::fallback_text( 'message' ) ); ?>" maxlength="500"><?php echo esc_textarea( $s['message'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Typed in for the visitor on WhatsApp, text message and email (they can change it before sending). Tags:', 'cornerbell' ); ?>
							<code>{page_title}</code> <code>{page_url}</code> <code>{site_name}</code>
							<?php if ( $woo ) : ?>
								<?php esc_html_e( 'and on product pages', 'cornerbell' ); ?> <code>{product_name}</code> <code>{product_price}</code> <code>{product_sku}</code>
							<?php endif; ?>
						</p>
					</div>
				</section>

				<?php self::panel( 'team' ); ?>
					<div class="cnbl-card">
						<?php self::checkbox( self::name( 'team', 'on' ), $s['team']['on'], __( 'Several WhatsApp contacts: the WhatsApp button opens a list to choose from', 'cornerbell' ), 'cnbl-team-on' ); ?>
						<div class="cnbl-grid">
							<?php self::text( __( 'List heading', 'cornerbell' ), self::name( 'team', 'title' ), $s['team']['title'], Cornerbell_Options::fallback_text( 'team_title' ), 'cnbl-team-title', 60 ); ?>
							<?php self::text( __( 'Line under the heading', 'cornerbell' ), self::name( 'team', 'subtitle' ), $s['team']['subtitle'], Cornerbell_Options::fallback_text( 'team_subtitle' ), 'cnbl-team-subtitle', 100 ); ?>
						</div>
					</div>
					<div class="cnbl-members" data-max="<?php echo esc_attr( (string) Cornerbell_Options::MAX_TEAM ); ?>">
						<?php
						foreach ( $s['team']['members'] as $i => $m ) {
							self::member_row( $i, array_merge( $blank, $m ) );
						}
						?>
					</div>
					<template id="cnbl-member-template"><?php self::member_row( '__i__', $blank ); ?></template>
					<p><button type="button" class="button cnbl-add"><?php esc_html_e( 'Add a contact', 'cornerbell' ); ?></button>
					<?php
					/* translators: %d: most contacts allowed. */
					echo esc_html( sprintf( __( 'Up to %d contacts.', 'cornerbell' ), Cornerbell_Options::MAX_TEAM ) );
					?>
					</p>
				</section>

				<?php self::panel( 'look' ); ?>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Position', 'cornerbell' ); ?></h2>
						<div class="cnbl-positions">
							<?php
							$rtl       = is_rtl();
							$positions = array(
								'top-start'    => $rtl ? __( 'Top right', 'cornerbell' ) : __( 'Top left', 'cornerbell' ),
								'top-end'      => $rtl ? __( 'Top left', 'cornerbell' ) : __( 'Top right', 'cornerbell' ),
								'middle-start' => $rtl ? __( 'Middle right', 'cornerbell' ) : __( 'Middle left', 'cornerbell' ),
								'middle-end'   => $rtl ? __( 'Middle left', 'cornerbell' ) : __( 'Middle right', 'cornerbell' ),
								'bottom-start' => $rtl ? __( 'Bottom right', 'cornerbell' ) : __( 'Bottom left', 'cornerbell' ),
								'bottom-end'   => $rtl ? __( 'Bottom left', 'cornerbell' ) : __( 'Bottom right', 'cornerbell' ),
							);
							foreach ( $positions as $k => $label ) :
								?>
								<label class="cnbl-pos-opt"><input type="radio" name="<?php echo esc_attr( self::name( 'look', 'position' ) ); ?>" value="<?php echo esc_attr( $k ); ?>" <?php checked( $l['position'], $k ); ?> /><span><?php echo esc_html( $label ); ?></span></label>
							<?php endforeach; ?>
						</div>
						<div class="cnbl-grid">
							<?php
							self::number( __( 'Computers: space from the side (px)', 'cornerbell' ), self::name( 'look', 'x' ), $l['x'], 0, 300, 'cnbl-x' );
							self::number( __( 'Computers: space from the top or bottom (px)', 'cornerbell' ), self::name( 'look', 'y' ), $l['y'], 0, 400, 'cnbl-y' );
							self::number( __( 'Phones: space from the side (px)', 'cornerbell' ), self::name( 'look', 'xm' ), $l['xm'], 0, 200, 'cnbl-xm' );
							self::number( __( 'Phones: space from the top or bottom (px)', 'cornerbell' ), self::name( 'look', 'ym' ), $l['ym'], 0, 400, 'cnbl-ym' );
							?>
						</div>
						<p class="description"><?php esc_html_e( 'Raise the buttons if they sit on top of a cookie bar or a bottom menu.', 'cornerbell' ); ?></p>
					</div>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Buttons', 'cornerbell' ); ?></h2>
						<div class="cnbl-grid">
							<label><?php esc_html_e( 'Size (px)', 'cornerbell' ); ?><input type="range" min="36" max="80" step="2" id="cnbl-size" name="<?php echo esc_attr( self::name( 'look', 'size' ) ); ?>" value="<?php echo esc_attr( (string) $l['size'] ); ?>" /><output id="cnbl-size-out" for="cnbl-size"><?php echo esc_html( (string) $l['size'] ); ?></output></label>
							<label><?php esc_html_e( 'Shape', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'look', 'shape' ),
									$l['shape'],
									array(
										'circle'  => __( 'Circle', 'cornerbell' ),
										'rounded' => __( 'Rounded square', 'cornerbell' ),
										'square'  => __( 'Square', 'cornerbell' ),
									),
									'cnbl-shape'
								);
								?>
							</label>
							<?php
							$label_modes = array(
								'beside' => __( 'Icon with text beside it', 'cornerbell' ),
								'pill'   => __( 'Icon and text in one pill', 'cornerbell' ),
								'icon'   => __( 'Icon only', 'cornerbell' ),
							);
							?>
							<label><?php esc_html_e( 'Text on computers and tablets', 'cornerbell' ); ?><?php self::select( self::name( 'look', 'label_d' ), $l['label_d'], $label_modes, 'cnbl-label-d' ); ?></label>
							<label><?php esc_html_e( 'Text on phones', 'cornerbell' ); ?><?php self::select( self::name( 'look', 'label_m' ), $l['label_m'], $label_modes, 'cnbl-label-m' ); ?></label>
							<?php self::number( __( 'Layer (z-index)', 'cornerbell' ), self::name( 'look', 'z' ), $l['z'], 1, 2147483000, 'cnbl-z' ); ?>
						</div>
						<?php self::checkbox( self::name( 'look', 'shadow' ), $l['shadow'], __( 'Shadow under the buttons', 'cornerbell' ), 'cnbl-shadow' ); ?>
					</div>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Layout', 'cornerbell' ); ?></h2>
						<?php
						self::select(
							self::name( 'look', 'layout' ),
							$l['layout'],
							array(
								'stack'    => __( 'All buttons always showing', 'cornerbell' ),
								'expand'   => __( 'One button first: a click unfolds the others', 'cornerbell' ),
								'launcher' => __( 'One button that opens a list', 'cornerbell' ),
							),
							'cnbl-layout'
						);
						?>
						<div class="cnbl-grid cnbl-dir-opts">
							<label><?php esc_html_e( 'Arrange the buttons', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'look', 'dir' ),
									$l['dir'],
									array(
										'column' => __( 'One above the other', 'cornerbell' ),
										'row'    => __( 'Side by side, in a row', 'cornerbell' ),
									),
									'cnbl-dir'
								);
								?>
								<small class="cnbl-row-note"><?php esc_html_e( 'In a row, the text of a button shows when a visitor points at it.', 'cornerbell' ); ?></small>
							</label>
						</div>
						<div class="cnbl-grid cnbl-launcher-opts">
							<label><?php esc_html_e( 'It opens', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'look', 'l_open' ),
									$l['l_open'],
									array(
										'click' => __( 'On a click or tap', 'cornerbell' ),
										'hover' => __( 'When the pointer is over it (a tap on phones)', 'cornerbell' ),
										'open'  => __( 'Open at first, until the visitor closes it', 'cornerbell' ),
									),
									'cnbl-l-open'
								);
								?>
							</label>
							<?php self::text( __( 'Text of that button', 'cornerbell' ), self::name( 'look', 'l_label' ), $l['l_label'], Cornerbell_Options::fallback_text( 'launcher' ), 'cnbl-l-label' ); ?>
							<label><?php esc_html_e( 'Icon of that button', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'look', 'l_icon' ),
									$l['l_icon'],
									array(
										'chat'     => __( 'Speech bubble', 'cornerbell' ),
										'bell'     => __( 'Bell', 'cornerbell' ),
										'call'     => __( 'Phone', 'cornerbell' ),
										'whatsapp' => __( 'Chat with phone', 'cornerbell' ),
									),
									'cnbl-l-icon'
								);
								?>
							</label>
							<label><?php esc_html_e( 'Colour of that button', 'cornerbell' ); ?><input type="color" id="cnbl-l-bg" name="<?php echo esc_attr( self::name( 'look', 'l_bg' ) ); ?>" value="<?php echo esc_attr( $l['l_bg'] ); ?>" /></label>
						</div>
					</div>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Motion and greeting', 'cornerbell' ); ?></h2>
						<div class="cnbl-grid">
							<label><?php esc_html_e( 'Entrance', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'look', 'enter' ),
									$l['enter'],
									array(
										'none'  => __( 'None', 'cornerbell' ),
										'fade'  => __( 'Fade in', 'cornerbell' ),
										'slide' => __( 'Slide in', 'cornerbell' ),
										'pop'   => __( 'Pop in', 'cornerbell' ),
									),
									'cnbl-enter'
								);
								?>
							</label>
							<label><?php esc_html_e( 'Attention pulse', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'look', 'pulse' ),
									$l['pulse'],
									array(
										'off'    => __( 'Off', 'cornerbell' ),
										'once'   => __( 'A few times when the page opens', 'cornerbell' ),
										'repeat' => __( 'Every few seconds', 'cornerbell' ),
									),
									'cnbl-pulse'
								);
								?>
							</label>
						</div>
						<p class="description"><?php esc_html_e( 'Visitors who turned off animations on their device see no motion.', 'cornerbell' ); ?></p>
						<?php self::checkbox( self::name( 'look', 'greet' ), $l['greet'], __( 'Greeting bubble next to the buttons', 'cornerbell' ), 'cnbl-greet' ); ?>
						<div class="cnbl-grid cnbl-greet-opts">
							<?php self::text( __( 'Greeting', 'cornerbell' ), self::name( 'look', 'greet_txt' ), $l['greet_txt'], Cornerbell_Options::fallback_text( 'greeting' ), 'cnbl-greet-txt', 140, 'cnbl-wide' ); ?>
							<?php self::number( __( 'Show after (seconds)', 'cornerbell' ), self::name( 'look', 'greet_sec' ), $l['greet_sec'], 0, 300 ); ?>
						</div>
						<?php self::checkbox( self::name( 'look', 'greet_one' ), $l['greet_one'], __( 'Once closed, do not show it again during the visit (remembered in the browser tab only, no cookie)', 'cornerbell' ) ); ?>
					</div>
					<?php self::button_style_card( $s['btn'], $woo ); ?>
				</section>

				<?php self::panel( 'rules' ); ?>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Devices and visitors', 'cornerbell' ); ?></h2>
						<div class="cnbl-row-flex">
							<span class="cnbl-mini-label"><?php esc_html_e( 'Show on', 'cornerbell' ); ?></span>
							<?php self::devices( array( 'rules', 'devices' ), $s['rules']['devices'] ); ?>
						</div>
						<div class="cnbl-grid">
							<label><?php esc_html_e( 'Visitors', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'rules', 'users' ),
									$s['rules']['users'],
									array(
										'all'     => __( 'Everyone', 'cornerbell' ),
										'guests'  => __( 'Only visitors who are not logged in', 'cornerbell' ),
										'members' => __( 'Only logged-in users', 'cornerbell' ),
									),
									'cnbl-users'
								);
								?>
							</label>
							<?php self::number( __( 'Show after (seconds)', 'cornerbell' ), self::name( 'rules', 'delay' ), $s['rules']['delay'], 0, 600 ); ?>
							<?php self::number( __( 'Show after scrolling (% of the page)', 'cornerbell' ), self::name( 'rules', 'scroll' ), $s['rules']['scroll'], 0, 100 ); ?>
						</div>
						<div class="cnbl-field cnbl-roles">
							<span class="cnbl-mini-label"><?php esc_html_e( 'Only these roles (none ticked: all logged-in users)', 'cornerbell' ); ?></span>
							<span class="cnbl-checks">
							<?php
							foreach ( wp_roles()->get_names() as $role => $role_name ) {
								self::checkbox( self::name( 'rules', 'roles', '' ), in_array( $role, (array) $s['rules']['roles'], true ), translate_user_role( $role_name ), '', $role );
							}
							?>
							</span>
						</div>
					</div>
					<?php $terms = self::rule_terms(); ?>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Show only on', 'cornerbell' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Leave everything empty to show the buttons on every page.', 'cornerbell' ); ?></p>
						<?php self::rule_box( 'only', $s['rules']['only'], $terms ); ?>
					</div>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Never show on', 'cornerbell' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Wins over "Show only on". Each page and product also has a "Chat and call buttons" box in the editor to hide the buttons there or use another WhatsApp number.', 'cornerbell' ); ?></p>
						<?php self::rule_box( 'never', $s['rules']['never'], $terms ); ?>
					</div>
				</section>

				<?php self::panel( 'hours' ); ?>
					<div class="cnbl-card">
						<?php self::checkbox( self::name( 'hours', 'on' ), $s['hours']['on'], __( 'Use office hours', 'cornerbell' ), 'cnbl-hours-on' ); ?>
						<p class="description"><?php esc_html_e( 'Buttons with "Follow office hours" ticked (Buttons tab) and team contacts set to "During office hours" follow this schedule. It is checked in the visitor\'s browser, so it stays right on cached pages.', 'cornerbell' ); ?></p>
						<label class="cnbl-block-label"><?php esc_html_e( 'Timezone', 'cornerbell' ); ?>
							<select name="<?php echo esc_attr( self::name( 'hours', 'tz' ) ); ?>">
								<?php /* translators: %s: the site's timezone. */ ?>
								<option value=""><?php echo esc_html( sprintf( __( 'Same as the site (%s)', 'cornerbell' ), wp_timezone_string() ) ); ?></option>
								<?php foreach ( timezone_identifiers_list() as $tz ) : ?>
									<option value="<?php echo esc_attr( $tz ); ?>" <?php selected( $s['hours']['tz'], $tz ); ?>><?php echo esc_html( $tz ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<table class="cnbl-days-table">
							<?php
							$day_names = array(
								'mon' => __( 'Monday', 'cornerbell' ),
								'tue' => __( 'Tuesday', 'cornerbell' ),
								'wed' => __( 'Wednesday', 'cornerbell' ),
								'thu' => __( 'Thursday', 'cornerbell' ),
								'fri' => __( 'Friday', 'cornerbell' ),
								'sat' => __( 'Saturday', 'cornerbell' ),
								'sun' => __( 'Sunday', 'cornerbell' ),
							);
							foreach ( $day_names as $day => $day_name ) :
								$row = $s['hours']['days'][ $day ];
								?>
								<tr>
									<th scope="row"><?php self::checkbox( self::name( 'hours', 'days', $day, 'on' ), ! empty( $row['on'] ), $day_name ); ?></th>
									<td><input type="time" name="<?php echo esc_attr( self::name( 'hours', 'days', $day, 'from' ) ); ?>" value="<?php echo esc_attr( $row['from'] ); ?>" aria-label="<?php echo esc_attr( $day_name . ' ' . __( 'from', 'cornerbell' ) ); ?>" /></td>
									<td><input type="time" name="<?php echo esc_attr( self::name( 'hours', 'days', $day, 'to' ) ); ?>" value="<?php echo esc_attr( $row['to'] ); ?>" aria-label="<?php echo esc_attr( $day_name . ' ' . __( 'to', 'cornerbell' ) ); ?>" /></td>
								</tr>
							<?php endforeach; ?>
						</table>
						<p class="description"><?php esc_html_e( 'A closing time earlier than the opening time runs past midnight (20:00 to 02:00).', 'cornerbell' ); ?></p>
						<label class="cnbl-block-label"><?php esc_html_e( 'Closed on these dates (YYYY-MM-DD, one per line)', 'cornerbell' ); ?>
							<textarea rows="3" name="<?php echo esc_attr( self::name( 'hours', 'holidays' ) ); ?>" placeholder="2026-12-25"><?php echo esc_textarea( $s['hours']['holidays'] ); ?></textarea>
						</label>
						<div class="cnbl-grid">
							<label><?php esc_html_e( 'Outside office hours', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'hours', 'outside' ),
									$s['hours']['outside'],
									array(
										'hide'    => __( 'Hide those buttons', 'cornerbell' ),
										'away'    => __( 'Keep them, show when you are back', 'cornerbell' ),
										'message' => __( 'Keep them, show my offline message', 'cornerbell' ),
									)
								);
								?>
							</label>
							<?php self::text( __( 'Offline message', 'cornerbell' ), self::name( 'hours', 'offline' ), $s['hours']['offline'], Cornerbell_Options::fallback_text( 'offline' ), '', 60 ); ?>
						</div>
						<p class="description"><?php esc_html_e( 'To keep only the call button after hours, untick "Follow office hours" on the call button.', 'cornerbell' ); ?></p>
					</div>
				</section>

				<?php if ( $woo ) : ?>
					<?php self::panel( 'woo' ); ?>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Order on WhatsApp', 'cornerbell' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Uses the first WhatsApp button\'s number, or a product\'s own number from its editor box.', 'cornerbell' ); ?></p>
						<p class="description"><?php esc_html_e( 'How these buttons look (match your theme\'s buttons, pill or your own style, colours, full width) is set in the Look tab, under "Order and in-page buttons".', 'cornerbell' ); ?></p>
						<?php self::checkbox( self::name( 'woo', 'order' ), $s['woo']['order'], __( 'Product pages: "Order on WhatsApp" button with the chosen options and quantity', 'cornerbell' ), 'cnbl-woo-order' ); ?>
						<div class="cnbl-grid">
							<label><?php esc_html_e( 'Place', 'cornerbell' ); ?>
								<?php
								self::select(
									self::name( 'woo', 'place' ),
									$s['woo']['place'],
									array(
										'after'   => __( 'After Add to cart', 'cornerbell' ),
										'before'  => __( 'Before Add to cart', 'cornerbell' ),
										'replace' => __( 'Instead of Add to cart (chat-only store)', 'cornerbell' ),
									)
								);
								?>
							</label>
							<?php self::text( __( 'Button text', 'cornerbell' ), self::name( 'woo', 'order_label' ), $s['woo']['order_label'], Cornerbell_Options::fallback_text( 'order_label' ) ); ?>
						</div>
						<?php self::checkbox( self::name( 'woo', 'loop' ), $s['woo']['loop'], __( 'Shop and category pages: small order button under each product', 'cornerbell' ) ); ?>
						<div class="cnbl-grid"><?php self::text( __( 'Button text', 'cornerbell' ), self::name( 'woo', 'loop_label' ), $s['woo']['loop_label'], Cornerbell_Options::fallback_text( 'loop_label' ) ); ?></div>
						<p class="cnbl-sub"><?php self::checkbox( self::name( 'woo', 'hide', '' ), in_array( 'grid', (array) $s['woo']['hide'], true ), __( 'Hide WooCommerce\'s Add to cart in the grid (only on products that show the order button)', 'cornerbell' ), 'cnbl-woo-hide-grid', 'grid' ); ?></p>
						<?php self::checkbox( self::name( 'woo', 'cart' ), $s['woo']['cart'], __( 'Cart: "Send my order on WhatsApp" with every item, discounts, shipping and total', 'cornerbell' ) ); ?>
						<div class="cnbl-grid"><?php self::text( __( 'Button text', 'cornerbell' ), self::name( 'woo', 'cart_label' ), $s['woo']['cart_label'], Cornerbell_Options::fallback_text( 'cart_label' ) ); ?></div>
						<p class="cnbl-sub"><?php self::checkbox( self::name( 'woo', 'hide', '' ), in_array( 'cart', (array) $s['woo']['hide'], true ), __( 'Hide "Proceed to checkout" in the cart and the mini cart, so orders come in on WhatsApp', 'cornerbell' ), 'cnbl-woo-hide-cart', 'cart' ); ?></p>
						<?php self::checkbox( self::name( 'woo', 'checkout' ), $s['woo']['checkout'], __( 'Checkout: the same, with the name, phone and address typed in the checkout form', 'cornerbell' ) ); ?>
						<div class="cnbl-grid"><?php self::text( __( 'Button text', 'cornerbell' ), self::name( 'woo', 'co_label' ), $s['woo']['co_label'], Cornerbell_Options::fallback_text( 'co_label' ) ); ?></div>
						<p class="cnbl-sub"><?php self::checkbox( self::name( 'woo', 'hide', '' ), in_array( 'checkout', (array) $s['woo']['hide'], true ), __( 'Hide "Place order" on the checkout page, so orders come in on WhatsApp (no online payment)', 'cornerbell' ), 'cnbl-woo-hide-checkout', 'checkout' ); ?></p>
						<?php self::checkbox( self::name( 'woo', 'ask' ), $s['woo']['ask'], __( 'Product pages: "Ask about this product" button under Add to cart (uses the ready message)', 'cornerbell' ) ); ?>
						<div class="cnbl-grid"><?php self::text( __( 'Button text', 'cornerbell' ), self::name( 'woo', 'ask_label' ), $s['woo']['ask_label'], Cornerbell_Options::fallback_text( 'ask_label' ) ); ?></div>
					</div>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Order messages', 'cornerbell' ); ?></h2>
						<div class="cnbl-tpl-grid">
							<div>
								<label class="cnbl-block-label"><?php esc_html_e( 'Product order', 'cornerbell' ); ?>
									<textarea rows="6" id="cnbl-product-tpl" name="<?php echo esc_attr( self::name( 'woo', 'product_tpl' ) ); ?>" placeholder="<?php echo esc_attr( Cornerbell_Options::fallback_text( 'product_tpl' ) ); ?>"><?php echo esc_textarea( $s['woo']['product_tpl'] ); ?></textarea>
								</label>
								<p class="description"><code>{item_name}</code> <code>{variation}</code> <code>{qty}</code> <code>{unit_price}</code> <code>{line_total}</code> <code>{sku}</code> <code>{product_url}</code> <code>{site_name}</code> <code>{currency}</code></p>
								<label class="cnbl-block-label"><?php esc_html_e( 'Cart and checkout order', 'cornerbell' ); ?>
									<textarea rows="9" id="cnbl-cart-tpl" name="<?php echo esc_attr( self::name( 'woo', 'cart_tpl' ) ); ?>" placeholder="<?php echo esc_attr( Cornerbell_Options::fallback_text( 'cart_tpl' ) ); ?>"><?php echo esc_textarea( $s['woo']['cart_tpl'] ); ?></textarea>
								</label>
								<p class="description"><code>{items}</code> <code>{subtotal}</code> <code>{discount}</code> <code>{shipping}</code> <code>{total}</code> <code>{currency}</code> <code>{customer_name}</code> <code>{customer_phone}</code> <code>{customer_address}</code> <code>{site_name}</code> <code>{page_url}</code></p>
								<label class="cnbl-block-label"><?php esc_html_e( 'One line per item in {items}', 'cornerbell' ); ?>
									<input type="text" id="cnbl-item-tpl" name="<?php echo esc_attr( self::name( 'woo', 'item_tpl' ) ); ?>" value="<?php echo esc_attr( $s['woo']['item_tpl'] ); ?>" placeholder="<?php echo esc_attr( Cornerbell_Options::fallback_text( 'item_tpl' ) ); ?>" />
								</label>
								<p class="description"><?php esc_html_e( 'A line whose tag is empty, such as "Discount:" with no coupon, is left out of the message.', 'cornerbell' ); ?></p>
							</div>
							<div class="cnbl-msg-preview">
								<span class="cnbl-mini-label"><?php esc_html_e( 'Preview (sample order)', 'cornerbell' ); ?></span>
								<div class="cnbl-bubble" id="cnbl-preview-product"></div>
								<div class="cnbl-bubble" id="cnbl-preview-cart"></div>
							</div>
						</div>
					</div>
				</section>
				<?php endif; ?>

				<?php self::panel( 'clicks' ); ?>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Tracking', 'cornerbell' ); ?></h2>
						<?php self::checkbox( self::name( 'counts' ), $s['counts'], __( 'Count clicks on this site (a daily number per button type, kept 90 days; nothing about visitors)', 'cornerbell' ), 'cnbl-counts' ); ?>
						<?php self::checkbox( self::name( 'events' ), $s['events'], __( 'Send a "cornerbell_click" event to Google Analytics or Google Tag Manager when someone clicks (only if they are already on your site; the plugin loads nothing)', 'cornerbell' ) ); ?>
					</div>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Clicks', 'cornerbell' ); ?></h2>
						<?php
						$t7    = Cornerbell_Stats::totals( 7 );
						$t30   = Cornerbell_Stats::totals( 30 );
						$daily = Cornerbell_Stats::daily( 30 );
						$top   = max( 1, max( $daily ) );
						?>
						<?php if ( ! $t30 ) : ?>
							<p id="cnbl-no-clicks"><?php esc_html_e( 'No clicks counted yet.', 'cornerbell' ); ?></p>
						<?php else : ?>
							<div class="cnbl-spark" aria-hidden="true">
								<?php foreach ( $daily as $day => $n ) : ?>
									<span style="<?php echo esc_attr( 'height:' . max( 2, round( 60 * $n / $top ) ) . 'px' ); ?>" title="<?php echo esc_attr( $day . ': ' . $n ); ?>"></span>
								<?php endforeach; ?>
							</div>
							<table class="widefat striped cnbl-stats">
								<thead><tr><th><?php esc_html_e( 'Button', 'cornerbell' ); ?></th><th><?php esc_html_e( 'Last 7 days', 'cornerbell' ); ?></th><th><?php esc_html_e( 'Last 30 days', 'cornerbell' ); ?></th></tr></thead>
								<tbody>
								<?php foreach ( $t30 as $type => $n ) : ?>
									<?php
									$name = Cornerbell_Options::channel_name( $type );
									if ( 'order' === $type ) {
										$name = __( 'Order on WhatsApp (product)', 'cornerbell' );
									} elseif ( 'cart' === $type ) {
										$name = __( 'Order on WhatsApp (cart)', 'cornerbell' );
									}
									?>
									<tr data-type="<?php echo esc_attr( $type ); ?>"><td><?php echo esc_html( $name ); ?></td><td><?php echo esc_html( number_format_i18n( isset( $t7[ $type ] ) ? $t7[ $type ] : 0 ) ); ?></td><td><?php echo esc_html( number_format_i18n( $n ) ); ?></td></tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>
				</section>

				<?php self::panel( 'tools' ); ?>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'Export', 'cornerbell' ); ?></h2>
						<p><?php esc_html_e( 'Download all Cornerbell settings as a file, to copy them to another site.', 'cornerbell' ); ?></p>
						<p><a class="button" id="cnbl-export" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cornerbell_export' ), 'cornerbell_export' ) ); ?>"><?php esc_html_e( 'Download settings', 'cornerbell' ); ?></a></p>
					</div>
					<div class="cnbl-card">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'cornerbell' ); ?></h2>
						<?php self::checkbox( self::name( 'uninstall' ), $s['uninstall'], __( 'Remove all Cornerbell settings and counts when the plugin is deleted', 'cornerbell' ) ); ?>
					</div>
				</section>
			</form>

			<?php if ( Cornerbell_Stats::totals( 30 ) ) : ?>
			<section class="cnbl-panel-tab" data-panel="clicks">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="cornerbell_reset_counts" />
					<?php wp_nonce_field( 'cornerbell_reset_counts' ); ?>
					<p><button type="submit" class="button" id="cnbl-reset-counts" data-confirm="<?php esc_attr_e( 'Clear all click counts?', 'cornerbell' ); ?>"><?php esc_html_e( 'Clear counts', 'cornerbell' ); ?></button></p>
				</form>
			</section>
			<?php endif; ?>

			<section class="cnbl-panel-tab" data-panel="tools">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cnbl-card">
					<input type="hidden" name="action" value="cornerbell_import" />
					<?php wp_nonce_field( 'cornerbell_import' ); ?>
					<h2><?php esc_html_e( 'Import', 'cornerbell' ); ?></h2>
					<p><label for="cnbl-import"><?php esc_html_e( 'Paste the contents of a Cornerbell settings file. It replaces the current settings.', 'cornerbell' ); ?></label></p>
					<textarea id="cnbl-import" name="cornerbell_import" rows="5" class="large-text code"></textarea>
					<p><button type="submit" class="button" id="cnbl-import-btn"><?php esc_html_e( 'Import settings', 'cornerbell' ); ?></button></p>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cnbl-card">
					<input type="hidden" name="action" value="cornerbell_reset" />
					<?php wp_nonce_field( 'cornerbell_reset' ); ?>
					<h2><?php esc_html_e( 'Start over', 'cornerbell' ); ?></h2>
					<p><button type="submit" class="button button-link-delete" id="cnbl-reset" data-confirm="<?php esc_attr_e( 'Put every Cornerbell setting back to its default? Your numbers will be removed.', 'cornerbell' ); ?>"><?php esc_html_e( 'Reset all settings', 'cornerbell' ); ?></button></p>
				</form>
			</section>

			<div class="cnbl-save"><?php submit_button( null, 'primary', 'submit', false, array( 'form' => 'cnbl-form' ) ); ?></div>
			</div>

			<aside class="cnbl-side" aria-label="<?php esc_attr_e( 'Preview', 'cornerbell' ); ?>">
				<div class="cnbl-preview-wrap">
					<h2><?php esc_html_e( 'Preview', 'cornerbell' ); ?>
						<span class="cnbl-preview-switch">
							<button type="button" class="button button-small is-pressed" data-view="desktop" aria-pressed="true"><?php esc_html_e( 'Computer', 'cornerbell' ); ?></button>
							<button type="button" class="button button-small" data-view="mobile" aria-pressed="false"><?php esc_html_e( 'Phone', 'cornerbell' ); ?></button>
						</span>
					</h2>
					<div class="cnbl-stage" id="cnbl-stage" data-view="desktop">
						<div class="cnbl-stage-page"><i></i><i></i><i></i><i></i></div>
						<div id="cnbl-preview"></div>
					</div>
					<p class="description"><?php esc_html_e( 'Updates as you change the settings. Office hours, rules and delays apply on the site.', 'cornerbell' ); ?></p>
				</div>
			</aside>
			</div>
		</div>
		<?php
	}
}
