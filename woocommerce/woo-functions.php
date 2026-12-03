<?php
/**
 * WooCommerce Functions
 *
 * @package Petrona
 * @since 1.0
 */
if ( class_exists( 'WooCommerce' ) ) {

	/**
	 * My Account styles.
	 *
	 * Loaded only on the My Account endpoints so the rest of the site does not
	 * pay for it. The file is versioned with filemtime(), so a cache-busting
	 * query string follows every edit without touching the theme version.
	 */
	add_action( 'wp_enqueue_scripts', 'techt_my_account_styles' );
	function techt_my_account_styles() {
		if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return;
		}

		$relative = '/assets/css/my-account.css';
		$absolute = get_theme_file_path( $relative );

		wp_enqueue_style(
			'petrona-my-account',
			get_theme_file_uri( $relative ),
			array( 'petrona-style' ),
			file_exists( $absolute ) ? (string) filemtime( $absolute ) : null
		);
	}

	/**
	 * Render the street-address lines as textareas on the My Account address forms.
	 *
	 * WooCommerce prints billing_address_1 / billing_address_2 as single-line
	 * inputs. A full address rarely fits on one line, so the value scrolls out of
	 * view. The field type is changed at render time only — the field *name* is
	 * untouched, so `WC_Countries` validation and `WC_Customer::set_billing_address_1()`
	 * keep working, and nothing is migrated.
	 *
	 * Scoped to the account area on purpose: the checkout has its own layout and
	 * is not part of this change.
	 */
	add_filter( 'woocommerce_form_field_args', 'techt_my_account_address_textarea', 10, 3 );
	function techt_my_account_address_textarea( $args, $key, $value ) {
		if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return $args;
		}

		$targets = array(
			'billing_address_1',
			'billing_address_2',
			'shipping_address_1',
			'shipping_address_2',
		);

		if ( ! in_array( $key, $targets, true ) ) {
			return $args;
		}

		$args['type'] = 'textarea';

		$attributes = isset( $args['custom_attributes'] ) && is_array( $args['custom_attributes'] )
			? $args['custom_attributes']
			: array();

		// Three visible lines: enough for street + building + unit.
		$attributes['rows'] = 3;
		// A single-line `size` attribute is meaningless on a textarea.
		unset( $attributes['size'] );

		$args['custom_attributes'] = $attributes;

		return $args;
	}

	/**
	 * Reorder the checkout address fields into the rows the design calls for.
	 *
	 * WooCommerce prints the billing fields in priority order and hard-codes
	 * form-row-first / form-row-last so that exactly two fields share a row.
	 * The requested layout needs three groups:
	 *
	 *   name | last name | email
	 *   country | city
	 *   address line 1          (full width)
	 *   address line 2          (full width)
	 *   company | postcode | phone
	 *
	 * Country and city only become adjacent once email is moved up and the two
	 * address lines are moved down, so the priorities are rewritten here and
	 * the visual widths are driven by a grid in cart-checkout.css.
	 */
	add_filter( 'woocommerce_checkout_fields', 'techt_checkout_field_order' );
	function techt_checkout_field_order( $fields ) {
		$map = array(
			'billing_first_name'  => 10,
			'billing_last_name'   => 20,
			'billing_email'       => 30,
			'billing_country'     => 40,
			'billing_city'        => 50,
			'billing_address_1'   => 60,
			'billing_address_2'   => 70,
			'billing_company'     => 80,
			'billing_postcode'    => 90,
			'billing_phone'       => 100,
			'billing_state'       => 110,
			'shipping_first_name' => 10,
			'shipping_last_name'  => 20,
			'shipping_country'    => 30,
			'shipping_city'       => 40,
			'shipping_address_1'  => 50,
			'shipping_address_2'  => 60,
			'shipping_company'    => 70,
			'shipping_postcode'   => 80,
			'shipping_state'      => 90,
		);

		foreach ( $map as $key => $priority ) {
			if ( isset( $fields['billing'][ $key ] ) ) {
				$fields['billing'][ $key ]['priority'] = $priority;
			}
			if ( isset( $fields['shipping'][ $key ] ) ) {
				$fields['shipping'][ $key ]['priority'] = $priority;
			}
		}

		return $fields;
	}

	/**
	 * Quantity stepper (+ / -) for cart and checkout quantity inputs.
	 *
	 * WooCommerce prints a bare <input type="number">, and browsers hide the
	 * native spinners on touch devices, so changing a quantity means selecting
	 * the text and retyping it. The script injects two real <button> elements
	 * and dispatches `change` so WooCommerce's own cart-update handler fires.
	 */
	add_action( 'wp_enqueue_scripts', 'techt_quantity_stepper_script' );
	function techt_quantity_stepper_script() {
		$is_cart     = function_exists( 'is_cart' ) && is_cart();
		$is_checkout = function_exists( 'is_checkout' ) && is_checkout();

		if ( ! $is_cart && ! $is_checkout && function_exists( 'has_block' ) && is_singular() ) {
			$post = get_post();
			if ( $post instanceof WP_Post ) {
				$is_cart     = has_block( 'woocommerce/cart', $post );
				$is_checkout = has_block( 'woocommerce/checkout', $post );
			}
		}

		if ( ! $is_cart && ! $is_checkout ) {
			return;
		}

		$relative = '/assets/js/quantity-stepper.js';
		$absolute = get_theme_file_path( $relative );

		wp_enqueue_script(
			'petrona-quantity-stepper',
			get_theme_file_uri( $relative ),
			array(),
			file_exists( $absolute ) ? (string) filemtime( $absolute ) : null,
			true
		);
	}

	/**
	 * Cart & checkout styles.
	 *
	 * Covers both engines: the classic shortcode templates and the block
	 * cart/checkout that WooCommerce 8.3+ uses by default, plus the cart page.
	 */
	add_action( 'wp_enqueue_scripts', 'techt_cart_checkout_styles' );
	function techt_cart_checkout_styles() {
		$is_cart     = function_exists( 'is_cart' ) && is_cart();
		$is_checkout = function_exists( 'is_checkout' ) && is_checkout();

		// Block cart/checkout pages are regular pages containing the block.
		if ( ! $is_cart && ! $is_checkout && function_exists( 'has_block' ) && is_singular() ) {
			$post = get_post();
			if ( $post instanceof WP_Post ) {
				$is_cart     = has_block( 'woocommerce/cart', $post );
				$is_checkout = has_block( 'woocommerce/checkout', $post );
			}
		}

		// Thank-you and order-pay pages reuse the checkout markup.
		if ( ! $is_checkout && function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() ) {
			$is_checkout = true;
		}

		if ( ! $is_cart && ! $is_checkout ) {
			return;
		}

		$relative = '/assets/css/cart-checkout.css';
		$absolute = get_theme_file_path( $relative );

		wp_enqueue_style(
			'petrona-cart-checkout',
			get_theme_file_uri( $relative ),
			array( 'petrona-style' ),
			file_exists( $absolute ) ? (string) filemtime( $absolute ) : null
		);
	}

	// remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart');

	// remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart');

	/* Declare WooCommerce support */
	add_action( 'after_setup_theme', 'techt_woocommerce_support' );
	function techt_woocommerce_support() {
		add_theme_support( 'woocommerce' );
	}

	/* Gallery Support */
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	/* Show Product Categories */
	add_action( 'woocommerce_shop_loop_item_title', 'techt_show_all_subcats', 5 );

	function techt_show_all_subcats() {
		global $product;
		$cats = get_the_terms( $product->get_id(), 'product_cat' );
		if ( empty( $cats ) ) {
			return;
		}
		// $html = '';
		$links = array();
		$html  = '<div class="techt-woo-product-category">';
		foreach ( $cats as $cat ) {
			$cat_url  = get_term_link( $cat );
			$cat_name = $cat->name;
			$html    .= sprintf( '<a class="cat-link" href="%1$s">%2$s</a>', $cat_url, $cat_name );
			// $links[] = $link;
		}

		// $html .= implode( ', ', $links );
		$html .= '</div>';
		echo $html;
		?>
		<!-- <span class="techt-woo-product-category"> -->
			<?php //echo join( ', ', $links ); ?>
		<!-- </span> -->
		<?php
	}

	/* Update Mini Cart Counter */
	add_filter( 'woocommerce_add_to_cart_fragments', 'wc_refresh_mini_cart_count' );

	function wc_refresh_mini_cart_count( $fragments ) {
		ob_start();
		$items_count = WC()->cart->get_cart_contents_count();
		?>
		<span class="techt-cart-counter"><?php echo esc_html( $items_count ); ?></span>
		<?php
		$fragments['.techt-cart-counter'] = ob_get_clean();
		return $fragments;
	}

	function custom_add_to_cart_message() {
		$return_to = get_permalink( wc_get_page_id( 'shop' ) );

		if ( get_option( 'woocommerce_cart_redirect_after_add' ) === 'yes' ) {
			$message = sprintf( '<a href="%s" class="button">%s</a> %s', get_permalink( wc_get_page_id( 'cart' ) ), __( 'View Cart &rarr;', 'woocommerce' ), __( 'Product successfully added to your cart.', 'woocommerce' ) );
		} else {
			$message = sprintf( '<a href="%s" class="button">%s</a> %s', $return_to, __( 'Continue Shopping &rarr;', 'woocommerce' ), __( 'Product successfully <h5>added</h5>to your cart.', 'woocommerce' ) );
		}

		return $message;
	}
	add_filter( 'wc_add_to_cart_message', 'custom_add_to_cart_message' );

	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20, 0 );

	// remove title
	// remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );

	add_action( 'woocommerce_before_quantity_input_field', 'techt_display_quantity_minus' );

	function techt_display_quantity_minus() {
		if ( ! is_product() ) {
			return;
		}
		echo '<div class="btn-minus"><i class="icon"></i></div>';
	}

	add_action( 'woocommerce_after_quantity_input_field', 'techt_display_quantity_plus' );

	function techt_display_quantity_plus() {
		if ( ! is_product() ) {
			return;
		}
		echo '<div class="btn-plus"><i class="icon"></i></div>';
	}

	add_action( 'woocommerce_before_single_product', 'techt_add_cart_quantity_plus_minus' );

	function techt_add_cart_quantity_plus_minus() {
		wc_enqueue_js(
			"
	      $('form.cart').on( 'click', 'div.btn-plus, div.btn-minus', function() {
	            var qty = $( this ).closest( 'form.cart' ).find( '.qty' );
	            var val   = parseFloat(qty.val());
	            var max = parseFloat(qty.attr( 'max' ));
	            var min = parseFloat(qty.attr( 'min' ));
	            var step = parseFloat(qty.attr( 'step' ));
	            if ( $( this ).is( '.btn-plus' ) ) {
	               if ( max && ( max <= val ) ) {
	                  qty.val( max );
	               } else {
	                  qty.val( val + step );
	               }
	            } else {
	               if ( min && ( min >= val ) ) {
	                  qty.val( min );
	               } else if ( val > 1 ) {
	                  qty.val( val - step );
	               }
	            }
	         });
	   "
		);
	}

	add_filter( 'woocommerce_sale_flash', 'on_sale_badge_saving_percentage', 20, 3 );

	function on_sale_badge_saving_percentage( $html, $post, $product ) {
		$text_prefix = __( 'Discount', 'petrona' );
		$percentages = array();
		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices();

			// loop through variation prices
			foreach ( $prices['price'] as $key => $price ) {
				$regular_price = (float) $prices['regular_price'][ $key ];
				$active_price  = (float) $price;
				// only on sale variations
				if ( $regular_price > $active_price ) {
					// Calculate and set in the array the percentage for each variation on sale
					$percentages[] = ( $regular_price - $active_price ) / $regular_price * 100;
				}
			}
			$percentage = round( max( $percentages ), 0 ) . '%';
		} elseif ( $product->is_type( 'grouped' ) ) {
			// Get all children products
			$children_products = array_filter( array_map( 'wc_get_product', $product->get_children() ), 'wc_products_array_filter_visible_grouped' );

			// loop through children products
			foreach ( $children_products as $child_product ) {
				if ( $child_product->is_on_sale() ) {
					$regular_price = (float) $child_product->get_regular_price();
					$active_price  = (float) $child_product->get_sale_price();
					$percentages[] = 100 - ( $active_price / $regular_price * 100 ); //Add Calculated percentage to the array
				}
			}
			// We keep the highest value
			$percentage = round( max( $percentages ), 0 ) . '%';
		} else {
			$regular_price = (float) $product->get_regular_price();
			$sale_pice     = (float) $product->get_sale_price();

			if ( $sale_pice != 0 || ! empty( $sale_pice ) ) {
				$percentage = round( 100 - ( $sale_pice / $regular_price * 100 ) ) . '%';
			}
		}
		return sprintf( '<span class="onsale">%s</span>', esc_html( $text_prefix ) . ' ' . $percentage );
	}

	add_action(
		'wp_customize_add_to_cart_archive',
		function () {
			function wp_customize_add_to_cart_archive( $subject ) {
				if ( ! is_admin() && is_archive() || is_tax() ) {
					$search = array(
						'/>Add to cart</', // ... >< with the brackets, to be sure to target the right Home word
					// ... etc.
					);
					$replace = array(
						'><i class="fas fa-play-circle"></i><', // ... Our replacement for Add to cart using a font awesome icon
					// ... etc.
					);
					$subject = preg_replace( $search, $replace, $subject );
					return $subject;
				}
			}
			ob_start( 'wp_customize_add_to_cart_archive' );
		}
	);

	/* Change WooCommerce loop title */
	function woocommerce_template_loop_product_title() {
		echo '<a class="product-title-link" href="' . get_the_permalink() . '"><h2 class="product-title woocommerce-loop-product__title">' . get_the_title() . '</h2></a>';
	}

	add_filter( 'woocommerce_add_to_cart_validation', 'filter_add_to_cart_validation', 10, 3 );
	function filter_add_to_cart_validation( $passed, $product_id, $quantity ) {
		$a = 0; // <===

		if ( $a === 1 ) {
			$passed = false; // Avoiding add to cart

			// (Optional) Display a custom eror notice
			wc_add_notice( __( 'Alert message: "add to cart avoided"', 'woocommerce' ), 'error' );
		}
		return $passed;
	}
}
