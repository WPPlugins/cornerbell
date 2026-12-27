<?php
/**
 * Per-page box in the editor: hide the buttons, or use another WhatsApp number.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * The "Cornerbell" box beside the post editor.
 */
class Cornerbell_Meta_Box {

	const HIDE_KEY = '_cornerbell_hide';

	const NUMBER_KEY = '_cornerbell_wa_number';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ) );
	}

	/**
	 * Add the box to every public post type.
	 */
	public static function add() {
		foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
			if ( 'attachment' === $type ) {
				continue;
			}
			add_meta_box( 'cornerbell', __( 'Chat and call buttons', 'cornerbell' ), array( __CLASS__, 'box' ), $type, 'side', 'low' );
		}
	}

	/**
	 * Print the box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function box( $post ) {
		$hide   = (bool) get_post_meta( $post->ID, self::HIDE_KEY, true );
		$number = (string) get_post_meta( $post->ID, self::NUMBER_KEY, true );
		wp_nonce_field( 'cornerbell_meta_' . $post->ID, 'cornerbell_meta_nonce' );
		?>
		<p>
			<label>
				<input type="checkbox" name="cornerbell_hide" value="1" <?php checked( $hide ); ?> />
				<?php esc_html_e( 'Hide the floating buttons on this page', 'cornerbell' ); ?>
			</label>
		</p>
		<p>
			<label for="cornerbell_wa_number"><?php esc_html_e( 'WhatsApp number for this page (optional)', 'cornerbell' ); ?></label>
			<input type="text" class="widefat" id="cornerbell_wa_number" name="cornerbell_wa_number" value="<?php echo esc_attr( '' !== $number ? '+' . $number : '' ); ?>" placeholder="+44 7911 123456" inputmode="tel" />
			<span class="description"><?php esc_html_e( 'With + and the country code. Leave empty to use the main number.', 'cornerbell' ); ?></span>
		</p>
		<?php
		if ( 'product' === $post->post_type ) {
			$order = (string) get_post_meta( $post->ID, Cornerbell_Woo::ORDER_KEY, true );
			$label = (string) get_post_meta( $post->ID, Cornerbell_Woo::LABEL_KEY, true );
			?>
			<p>
				<label>
					<input type="checkbox" name="cornerbell_order_hide" value="1" <?php checked( 'hide', $order ); ?> />
					<?php esc_html_e( 'No "Order on WhatsApp" button for this product', 'cornerbell' ); ?>
				</label>
			</p>
			<p>
				<label for="cornerbell_order_label"><?php esc_html_e( 'Order button text for this product (optional)', 'cornerbell' ); ?></label>
				<input type="text" class="widefat" id="cornerbell_order_label" name="cornerbell_order_label" value="<?php echo esc_attr( $label ); ?>" maxlength="40" />
			</p>
			<?php
		}
	}

	/**
	 * Save the box.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['cornerbell_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cornerbell_meta_nonce'] ) ), 'cornerbell_meta_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! empty( $_POST['cornerbell_hide'] ) ) {
			update_post_meta( $post_id, self::HIDE_KEY, 1 );
		} else {
			delete_post_meta( $post_id, self::HIDE_KEY );
		}
		if ( 'product' === get_post_type( $post_id ) ) {
			if ( ! empty( $_POST['cornerbell_order_hide'] ) ) {
				update_post_meta( $post_id, Cornerbell_Woo::ORDER_KEY, 'hide' );
			} else {
				delete_post_meta( $post_id, Cornerbell_Woo::ORDER_KEY );
			}
			$label = isset( $_POST['cornerbell_order_label'] ) ? sanitize_text_field( wp_unslash( $_POST['cornerbell_order_label'] ) ) : '';
			if ( '' !== $label ) {
				update_post_meta( $post_id, Cornerbell_Woo::LABEL_KEY, mb_substr( $label, 0, 40 ) );
			} else {
				delete_post_meta( $post_id, Cornerbell_Woo::LABEL_KEY );
			}
		}
		$raw = isset( $_POST['cornerbell_wa_number'] ) ? sanitize_text_field( wp_unslash( $_POST['cornerbell_wa_number'] ) ) : '';
		$s   = Cornerbell_Options::get();
		$num = Cornerbell_Phone::normalize( $raw, isset( $s['channels'][0]['country'] ) ? $s['channels'][0]['country'] : 'US' );
		if ( is_wp_error( $num ) || '' === $num ) {
			delete_post_meta( $post_id, self::NUMBER_KEY );
		} else {
			update_post_meta( $post_id, self::NUMBER_KEY, $num );
		}
	}
}
