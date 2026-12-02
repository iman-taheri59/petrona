<?php

/*Wp login ajax*/
function techt_ajax_login() {

	if ( ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( ($_POST['security'] ?? ''), 'ajax-login-nonce' ) ) ) {
		echo wp_json_encode(
			array(
				'registered' => false,
				'message'    => esc_html__( 'Ooops, something went wrong, please try again later.', 'petrona' ),
			)
		);
		exit;
	}

	$access_info                  = array();
	$access_info['user_login']    = ! empty( $_POST['username'] ) ? ($_POST['username'] ?? '') : '';
	$access_info['user_password'] = ! empty( $_POST['password'] ) ? ($_POST['password'] ?? '') : '';
	$access_info['rememberme']    = true;

	$user_signon = wp_signon( $access_info );

	if ( ! is_wp_error( $user_signon ) ) {

		$userID = $user_signon->ID;
		wp_set_current_user( $userID, $access_info['user_login'] );
		wp_set_auth_cookie( $userID, true, true );

		echo wp_json_encode(
			array(
				'loggedin' => true,
				'message'  => esc_html__( 'Login successful, Redirecting...', 'petrona' ),
			)
		);

	} elseif ( isset( $user_signon->errors['invalid_email'][0] ) ) {

			echo wp_json_encode(
				array(
					'loggedin' => false,
					'message'  => esc_html__( 'Ops! Invalid Email..!', 'petrona' ),
				)
			);
	} elseif ( isset( $user_signon->errors['invalid_username'][0] ) ) {

		echo wp_json_encode(
			array(
				'loggedin' => false,
				'message'  => esc_html__( 'Ops! Invalid Username..!', 'petrona' ),
			)
		);
	} elseif ( isset( $user_signon->errors['incorrect_password'][0] ) ) {

		echo wp_json_encode(
			array(
				'loggedin' => false,
				'message'  => esc_html__( 'Ops! Incorrent Password..!', 'petrona' ),
			)
		);
	}
	die();
}
add_action( 'wp_ajax_nopriv_techt_ajax_login', 'techt_ajax_login' );
/*Wp login ajax*/

/* login social application facebook/google */
function techt_login_social_app( $name, $email, $post_id, $widget_id, $type = '' ) {
	$response  = array();
	$user_data = get_user_by( 'email', $email );

	if ( ! empty( $user_data ) && $user_data !== false ) {
		$user_ID = $user_data->ID;
		wp_set_auth_cookie( $user_ID );
		wp_set_current_user( $user_ID, $name );
		do_action( 'wp_login', $user_data->user_login, $user_data );
		echo wp_json_encode(
			array(
				'loggedin' => true,
				'message'  => esc_html__( 'Login successful, Redirecting...', 'petrona' ),
			)
		);
	} else {

		$password = wp_generate_password( 12, true, false );

		$args = array(
			'user_login' => $name,
			'user_pass'  => $password,
			'user_email' => $email,
			'first_name' => $name,
		);

		if ( username_exists( $name ) ) {
			$suffix_id = '-' . zeroise( wp_rand( 0, 9999 ), 4 );
			$name     .= $suffix_id;

			$args['user_login'] = strtolower( preg_replace( '/\s+/', '', $name ) );
		}

		$result = wp_insert_user( $args );

		$user_data = get_user_by( 'email', $email );

		if ( $user_data ) {
			$user_ID    = $user_data->ID;
			$user_email = $user_data->user_email;

			$user_meta = array(
				'login_source' => $type,
			);

			update_user_meta( $user_ID, 'techt_login_form', $user_meta );

			/*
			 * SECURITY: social sign-up must obey the same role whitelist as regular
			 * registration. Previously the role was read straight from widget
			 * settings referenced by client supplied ids (privilege escalation).
			 */
			if ( ! empty( $post_id ) && ! empty( $widget_id ) ) {
				$role = techt_get_registration_role_from_widget( $post_id, $widget_id );
				if ( $role ) {
					wp_update_user(
						array(
							'ID'   => $user_ID,
							'role' => $role,
						)
					);
				}
			}

			if ( wp_check_password( $password, $user_data->user_pass, $user_data->ID ) ) {
				wp_set_auth_cookie( $user_ID );
				wp_set_current_user( $user_ID, $name );
				do_action( 'wp_login', $user_data->user_login, $user_data );
				echo wp_json_encode(
					array(
						'loggedin' => true,
						'message'  => esc_html__( 'Login successful, Redirecting...', 'petrona' ),
					)
				);
			}
		}
	}

	die();
}
/* login social application facebook/google */

/*facebook verify data*/
function techt_facebook_verify_data_user( $fb_token, $fb_id, $fb_secret ) {
	$fb_api = 'https://graph.facebook.com/oauth/access_token';
	$fb_api = add_query_arg(
		array(
			'client_id'     => $fb_id,
			'client_secret' => $fb_secret,
			'grant_type'    => 'client_credentials',
		),
		$fb_api
	);

	$fb_res = wp_remote_get( $fb_api );

	if ( is_wp_error( $fb_res ) ) {
		wp_send_json_error();
	}

	$fb_response = json_decode( wp_remote_retrieve_body( $fb_res ), true );

	$app_token = $fb_response['access_token'];

	$debug_token = 'https://graph.facebook.com/debug_token';
	$debug_token = add_query_arg(
		array(
			'input_token'  => $fb_token,
			'access_token' => $app_token,
		),
		$debug_token
	);

	$response = wp_remote_get( $debug_token );

	if ( is_wp_error( $response ) ) {
		return false;
	}

	return json_decode( wp_remote_retrieve_body( $response ), true );
}

function techt_facebook_get_user_email( $user_id, $access_token ) {
	$fb_url = 'https://graph.facebook.com/' . $user_id;
	$fb_url = add_query_arg(
		array(
			'fields'       => 'email',
			'access_token' => $access_token,
		),
		$fb_url
	);

	$response = wp_remote_get( $fb_url );

	if ( is_wp_error( $response ) ) {
		return false;
	}

	return json_decode( wp_remote_retrieve_body( $response ), true );
}
/*facebook verify data*/

/*Wp facebook social login ajax*/
function techt_ajax_facebook_login() {

	if ( ! get_option( 'users_can_register' ) ) {
		echo wp_json_encode(
			array(
				'registered' => false,
				'message'    => esc_html__( 'Registration option not enbled in your general settings.', 'petrona' ),
			)
		);
		die();
	}

	if ( ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( ($_POST['nonce'] ?? ''), 'ajax-login-nonce' ) ) ) {
		echo wp_json_encode(
			array(
				'registered' => false,
				'message'    => esc_html__( 'Ooops, something went wrong, please try again later.', 'petrona' ),
			)
		);
		die();
	}

	$access_token = ( ! empty( $_POST['accessToken'] ) ) ? sanitize_text_field( ($_POST['accessToken'] ?? '') ) : '';
	$user_id      = ( ! empty( $_POST['id'] ) ) ? sanitize_text_field( ($_POST['id'] ?? '') ) : 0;
	$email        = ( isset( $_POST['email'] ) ) ? sanitize_email( ($_POST['email'] ?? '') ) : '';
	$name         = ( isset( $_POST['name'] ) ) ? sanitize_user( ($_POST['name'] ?? '') ) : '';
	$page_id      = ( isset( $_POST['page_id'] ) ) ? sanitize_text_field( ($_POST['page_id'] ?? '') ) : '';
	$widget_id    = ( isset( $_POST['widget_id'] ) ) ? sanitize_text_field( ($_POST['widget_id'] ?? '') ) : '';

	$fb_data      = get_option( 'techt_api_connection_data' );
	$fb_app_id    = ( ! empty( $fb_data['techt_facebook_app_id'] ) ) ? $fb_data['techt_facebook_app_id'] : '';
	$fb_secret_id = ( ! empty( $fb_data['techt_facebook_app_secret'] ) ) ? $fb_data['techt_facebook_app_secret'] : '';

	$verify_data = techt_facebook_verify_data_user( $access_token, $fb_app_id, $fb_secret_id );

	if ( empty( $user_id ) || ( $user_id !== $verify_data['data']['user_id'] ) || empty( $verify_data ) || empty( $fb_app_id ) || empty( $fb_secret_id ) || ( $fb_app_id !== $verify_data['data']['app_id'] ) || ( ! $verify_data['data']['is_valid'] ) ) {
		echo wp_json_encode(
			array(
				'loggedin' => false,
				'message'  => esc_html__( 'Invalid Authorization', 'petrona' ),
			)
		);
		die();
	}

	$email_res = techt_facebook_get_user_email( $verify_data['data']['user_id'], $access_token );

	if ( ! empty( $email ) && ( empty( $email_res['email'] ) || $email_res['email'] !== $email ) ) {
		echo wp_json_encode(
			array(
				'loggedin' => false,
				'message'  => esc_html__( 'Facebook email validation failed', 'petrona' ),
			)
		);
		die();
	}

	$verify_email = ! empty( $email ) && ! empty( $email_res['email'] ) ? sanitize_email( $email_res['email'] ) : $verify_data['user_id'] . '@facebook.com';

	techt_login_social_app( $name, $verify_email, $page_id, $widget_id, 'facebook' );

	die();
}

add_action( 'wp_ajax_nopriv_techt_ajax_facebook_login', 'techt_ajax_facebook_login' );
/*Wp facebook social login ajax*/

/*Google Login Start*/
/**
 * Verify a Google ID token.
 *
 * The previous implementation called `new \Google_Client()` while the Google API
 * PHP client was never bundled or autoloaded (the require line was commented
 * out), so any Google sign-in produced a fatal "Class not found" error. The
 * library is still not bundled — shipping a whole vendor tree inside a theme is
 * not acceptable — so verification is done against Google's public token-info
 * endpoint with the WP HTTP API.
 *
 * @param string $token     The ID token sent by Google Sign-In.
 * @param string $client_id The configured OAuth client id (used as audience).
 * @return array|false Verified token payload, or false on failure.
 */
function techt_verify_google_data_user( $token, $client_id ) {

	if ( empty( $token ) || empty( $client_id ) ) {
		return false;
	}

	/*
	 * A developer may still drop the official library into the theme; if it is
	 * available we prefer it because it validates the signature offline.
	 */
	if ( class_exists( '\Google_Client' ) ) {
		try {
			$client   = new \Google_Client( array( 'client_id' => $client_id ) );
			$verified = $client->verifyIdToken( $token );

			if ( $verified ) {
				return $verified;
			}
		} catch ( \Exception $e ) {
			// Fall through to the HTTP verification below.
		}
	}

	$response = wp_remote_get(
		add_query_arg( 'id_token', rawurlencode( $token ), 'https://oauth2.googleapis.com/tokeninfo' ),
		array( 'timeout' => 10 )
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}

	$payload = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( ! is_array( $payload ) || empty( $payload['aud'] ) || empty( $payload['email'] ) ) {
		return false;
	}

	// The token must have been issued for *our* client id.
	if ( ! hash_equals( (string) $client_id, (string) $payload['aud'] ) ) {
		return false;
	}

	// Reject tokens whose email Google has not verified.
	if ( isset( $payload['email_verified'] ) && ! filter_var( $payload['email_verified'], FILTER_VALIDATE_BOOLEAN ) ) {
		return false;
	}

	return $payload;
}
/*verify google */
add_action( 'wp_ajax_nopriv_techt_google_ajax_register', 'techt_google_ajax_register' );
function techt_google_ajax_register() {

	if ( ! get_option( 'users_can_register' ) ) {
		echo wp_json_encode(
			array(
				'registered' => false,
				'message'    => esc_html__( 'Registration option not enbled in your general settings.', 'petrona' ),
			)
		);
		exit;
	}

	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( ($_POST['nonce'] ?? ''), 'ajax-login-nonce' ) ) {
		echo wp_json_encode(
			array(
				'registered' => false,
				'message'    => esc_html__( 'Ooops, something went wrong, please try again later.', 'petrona' ),
			)
		);
		exit;
	}

	$response             = array();
	$user_data            = array();
	$result               = '';
	$response['loggedin'] = false;
	$response['message']  = 'Invalid User.';
	if ( isset( $_POST['email'] ) && sanitize_email( ($_POST['email'] ?? '') ) ) {

		$name      = isset( $_POST['name'] ) ? sanitize_text_field( ($_POST['name'] ?? '') ) : '';
		$email     = isset( $_POST['email'] ) ? sanitize_email( ($_POST['email'] ?? '') ) : '';
		$page_id   = ( isset( $_POST['page_id'] ) ) ? sanitize_text_field( ($_POST['page_id'] ?? '') ) : '';
		$widget_id = ( isset( $_POST['widget_id'] ) ) ? sanitize_text_field( ($_POST['widget_id'] ?? '') ) : '';
		// FILTER_SANITIZE_STRING was deprecated in PHP 8.1 and removed in PHP 8.2.
		$id_token    = isset( $_POST['id_token'] ) ? sanitize_text_field( wp_unslash( ($_POST['id_token'] ?? '') ) ) : '';
		$google_data = get_option( 'techt_api_connection_data' );
		$client_id   = ( ! empty( $google_data['techt_google_client_id'] ) ) ? sanitize_text_field( $google_data['techt_google_client_id'] ) : '';
		$verified    = techt_verify_google_data_user( $id_token, $client_id );

		if ( empty( $verified ) ) {
			echo wp_json_encode(
				array(
					'loggedin' => false,
					'message'  => esc_html__( 'User not verified by Google', 'petrona' ),
				)
			);
			exit;
		}

		$v_client_id = isset( $verified['aud'] ) ? $verified['aud'] : '';
		$v_name      = isset( $verified['name'] ) ? $verified['name'] : '';
		$v_email     = isset( $verified['email'] ) ? $verified['email'] : '';

		/*
		 * The client id and the email are security relevant and must match exactly.
		 * The display name is cosmetic: Google may return a different spelling (or
		 * an empty value when the scope is limited), which used to make every
		 * sign-in fail. Compare it only when Google actually returned one.
		 */
		$name_mismatch = ( '' !== $v_name && $name !== $v_name );

		if ( ( $client_id !== $v_client_id ) || ( $email !== $v_email ) || $name_mismatch ) {
			echo wp_json_encode(
				array(
					'loggedin' => false,
					'message'  => esc_html__( 'User not verified by Google', 'petrona' ),
				)
			);
			exit;
		}

		techt_login_social_app( $v_name, $v_email, $page_id, $widget_id, 'google' );

	} else {
		echo esc_html( wp_json_encode( $response ) );
		die;
	}
}
/*google login end*/
/*Forgot Password*/
function techt_ajax_forgot_password_ajax() {
	global $wpdb, $wp_hasher;

	$nonce = ($_POST['nonce'] ?? '');

	if ( ! wp_verify_nonce( $nonce, 'ox_user_lost_password_action' ) ) {
		die( 'Security checked!' );
	}

	$user_login = ($_POST['user_login'] ?? '');

	$errors = new WP_Error();

	if ( empty( $_POST['user_login'] ) || ! is_string( ($_POST['user_login'] ?? '') ) ) {
		echo wp_json_encode(
			array(
				'lost_pass' => 'empty_username',
				'message'   => sprintf( __( '<strong>ERROR</strong>: Enter a username or email address.', 'petrona' ) ),
			)
		);
		exit;
	} elseif ( strpos( ($_POST['user_login'] ?? ''), '@' ) ) {
		$user_data = get_user_by( 'email', trim( wp_unslash( ($_POST['user_login'] ?? '') ) ) );
		if ( empty( $user_data ) ) {
			echo wp_json_encode(
				array(
					'lost_pass' => 'invalid_email',
					'message'   => sprintf( __( '<strong>ERROR</strong>: There is no account with that username or email address.', 'petrona' ) ),
				)
			);
			exit;
		}
	} else {
		$login     = trim( ($_POST['user_login'] ?? '') );
		$user_data = get_user_by( 'login', $login );
		if ( ! $user_data ) {
			echo wp_json_encode(
				array(
					'lost_pass' => 'invalidcombo',
					'message'   => sprintf( __( '<strong>ERROR</strong>: There is no account with that username or email address.', 'petrona' ) ),
				)
			);
			exit;
		}
	}

	do_action( 'lostpassword_post', $errors );

	$user_login = $user_data->user_login;
	$user_email = $user_data->user_email;
	$key        = get_password_reset_key( $user_data );

	if ( is_wp_error( $key ) ) {
		return $key;
	}

	if ( is_multisite() ) {
		$site_name = get_network()->site_name;
	} else {
		$site_name = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
	}

	/*forgot password mail*/
	if ( ! empty( $_POST['tceol'] ) && ( ! empty( $_POST['tceol']['tp_cst_email_lost_opt'] ) && ($_POST['tceol'] ?? '')['tp_cst_email_lost_opt'] === 'yes' ) ) {

		$elsub      = html_entity_decode( ($_POST['tceol'] ?? '')['tp_cst_email_lost_subject'] );
		$elmsg      = html_entity_decode( ($_POST['tceol'] ?? '')['tp_cst_email_lost_message'] );
		$reset_url  = ($_POST['resetpageurl'] ?? '');
		$forgot_url = ($_POST['forgotpageurl'] ?? '');
		if ( ! empty( $_POST['f_p_opt'] ) && ($_POST['f_p_opt'] ?? '') === 'default' ) {
			$tplr_link = network_site_url( "wp-login.php?action=rp&key=$key&login=" . rawurlencode( $user_login ), 'login' );
		} elseif ( ! empty( $_POST['f_p_opt'] ) && ($_POST['f_p_opt'] ?? '') === 'f_p_frontend' ) {
			$tplr_link = network_site_url( "wp-login.php?action=techtrp&key=$key&redirecturl=$reset_url&forgoturl=$forgot_url&login=" . rawurlencode( $user_login ), 'login' );
		}

		$elfind        = array( '/\[tplr_sitename\]/', '/\[tplr_username\]/', '/\[tplr_link\]/' );
		$lrreplacement = array( $site_name, $user_login, $tplr_link );
		$clrmessage    = preg_replace( $elfind, $lrreplacement, $elmsg );

		$lrheaders = array( 'Content-Type: text/html; charset=UTF-8' );

		wp_mail( $user_email, $elsub, $clrmessage, $lrheaders );

	} else {
		$message = esc_html__( 'Someone has requested a password reset for the following account:', 'petrona' ) . "\r\n\r\n";

		/* translators: %s: site name. */
		$message .= sprintf( esc_html__( 'Site Name: %s', 'petrona' ), $site_name ) . "\r\n\r\n";

		/* translators: %s: user login. */
		$message .= sprintf( esc_html__( 'Username: %s', 'petrona' ), $user_login ) . "\r\n\r\n";
		$message .= esc_html__( 'If this was a mistake, just ignore this email and nothing will happen.', 'petrona' ) . "\r\n\r\n";
		$message .= esc_html__( 'To reset your password, visit the following address:', 'petrona' ) . "\r\n\r\n";

		$reset_url  = ($_POST['resetpageurl'] ?? '');
		$forgot_url = ($_POST['forgotpageurl'] ?? '');
		if ( ! empty( $_POST['f_p_opt'] ) && ($_POST['f_p_opt'] ?? '') === 'default' ) {
			$message .= '<' . network_site_url( "wp-login.php?action=rp&key=$key&login=" . rawurlencode( $user_login ), 'login' ) . ">\r\n";
		} elseif ( ! empty( $_POST['f_p_opt'] ) && ($_POST['f_p_opt'] ?? '') === 'f_p_frontend' ) {
			$message .= '<' . network_site_url( "wp-login.php?action=techtrp&key=$key&redirecturl=$reset_url&forgoturl=$forgot_url&login=" . rawurlencode( $user_login ), 'login' ) . ">\r\n";
		}
	}

	/* translators: %s: site name. */
	$title = sprintf( esc_html__( '[%s] Password Reset', 'petrona' ), $site_name );

	$title = apply_filters( 'retrieve_password_title', $title, $user_login, $user_data );

	$message = apply_filters( 'retrieve_password_message', $message, $key, $user_login, $user_data );

	if ( ! empty( $_POST['tceol'] ) && ( ! empty( $_POST['tceol']['tp_cst_email_lost_opt'] ) && ($_POST['tceol'] ?? '')['tp_cst_email_lost_opt'] === 'yes' ) ) {
		echo wp_json_encode(
			array(
				'lost_pass' => 'confirm',
				'message'   => esc_html__( 'Check your e-mail for the reset password link.', 'petrona' ),
			)
		);
	} elseif ( wp_mail( $user_email, wp_specialchars_decode( $title ), $message ) ) {
			echo wp_json_encode(
				array(
					'lost_pass' => 'confirm',
					'message'   => esc_html__( 'Check your e-mail for the reset password link.', 'petrona' ),
				)
			);
	} else {
		echo wp_json_encode(
			array(
				'lost_pass' => 'could_not_sent',
				'message'   => esc_html__( 'The e-mail could not be sent.', 'petrona' ) . "<br />\n" . esc_html__( 'Possible reason: your host may have disabled the mail() function.', 'petrona' ),
			)
		);
	}

	exit;
}
add_action( 'wp_ajax_nopriv_techt_ajax_forgot_password', 'techt_ajax_forgot_password_ajax' );
add_action( 'wp_ajax_techt_ajax_forgot_password', 'techt_ajax_forgot_password_ajax' );
/*Forgot Password*/
/*reset password start*/
add_action( 'wp_ajax_nopriv_techt_ajax_reset_password', 'techt_ajax_reset_password_ajax' );
add_action( 'wp_ajax_techt_ajax_reset_password', 'techt_ajax_reset_password_ajax' );
function techt_ajax_reset_password_ajax() {
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {

		/*
		 * SECURITY: the nonce is checked before the reset key is looked at, so a
		 * cross-site POST can neither probe whether a key is valid nor change a
		 * password. The check is a hard requirement: making it optional would let
		 * an attacker simply omit the field and bypass it entirely.
		 *
		 * Sites that post to this endpoint from a form of their own (instead of
		 * the theme's forgot-password widget) can opt out of the requirement, but
		 * they then own the CSRF risk:
		 *
		 *     add_filter( 'petrona_reset_password_require_nonce', '__return_false' );
		 */
		$reset_nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

		if ( apply_filters( 'petrona_reset_password_require_nonce', true ) ) {
			if ( '' === $reset_nonce || ! wp_verify_nonce( $reset_nonce, 'ox_reset_pass' ) ) {
				wp_send_json(
					array(
						'reset_pass' => 'invalid_nonce',
						'message'    => esc_html__( 'Security check failed. Please reload the page and try again.', 'petrona' ),
					)
				);
			}
		}

		$user_login = ($_REQUEST['user_login'] ?? '');
		$user_key   = ($_REQUEST['user_key'] ?? '');

		$user = check_password_reset_key( $user_key, $user_login );

		if ( ! $user || is_wp_error( $user ) ) {
			if ( $user && $user->get_error_code() === 'expired_key' ) {
				echo wp_json_encode(
					array(
						'reset_pass' => 'expire',
						'message'    => esc_html__( 'The entered key has expired. Please start reset process again.', 'petrona' ),
					)
				);
			} else {
				echo wp_json_encode(
					array(
						'reset_pass' => 'invalid',
						'message'    => esc_html__( 'The entered key is invalid. Please start reset process again.', 'petrona' ),
					)
				);
			}
			exit;
		}

		if ( isset( $_POST['user_pass'] ) ) {
			if ( ($_POST['user_pass'] ?? '') != ($_POST['user_pass_conf'] ?? '') ) {
				echo wp_json_encode(
					array(
						'reset_pass' => 'mismatch',
						'message'    => esc_html__( 'Password does not match. Please try again.', 'petrona' ),
					)
				);
				exit;
			}

			if ( empty( $_POST['user_pass'] ) ) {
				echo wp_json_encode(
					array(
						'reset_pass' => 'empty',
						'message'    => esc_html__(
							'Password Field is Empty. Enter Password.
				',
							'petrona'
						),
					)
				);
				exit;
			}

			reset_password( $user, ($_POST['user_pass'] ?? '') );

			echo wp_json_encode(
				array(
					'reset_pass' => 'success',
					'message'    => esc_html__( 'Your password has been changed. Use your new password to sign in.', 'petrona' ),
				)
			);

		} else {
			echo 'Invalid request.';
		}

		exit;
	}
}

add_action( 'login_form_techtrp', 'techt_redirect_to_custom_password_reset' );
if ( ! empty( $_REQUEST['forgoturl'] ) ) {
	add_action( 'login_form_resetpass', 'techt_redirect_to_custom_password_reset' );
}

function techt_redirect_to_custom_password_reset() {

	if ( 'GET' === $_SERVER['REQUEST_METHOD'] ) {

		$key   = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( ($_REQUEST['key'] ?? '') ) ) : '';
		$login = isset( $_REQUEST['login'] ) ? sanitize_text_field( wp_unslash( ($_REQUEST['login'] ?? '') ) ) : '';

		/*
		 * SECURITY: `forgoturl` and `redirecturl` come from the query string. They
		 * used to be passed straight into wp_redirect(), which made this an open
		 * redirect. Every target is now constrained to this site.
		 */
		$forgot_url   = isset( $_REQUEST['forgoturl'] ) ? esc_url_raw( wp_unslash( ($_REQUEST['forgoturl'] ?? '') ) ) : '';
		$redirect_url = isset( $_REQUEST['redirecturl'] ) ? esc_url_raw( wp_unslash( ($_REQUEST['redirecturl'] ?? '') ) ) : '';

		$forgot_url   = $forgot_url ? wp_validate_redirect( $forgot_url, home_url( '/' ) ) : home_url( '/' );
		$redirect_url = $redirect_url ? wp_validate_redirect( $redirect_url, home_url( '/' ) ) : '';

		// Verify key / login combo
		$user = check_password_reset_key( $key, $login );

		if ( ! $user || is_wp_error( $user ) ) {
			if ( $user && $user->get_error_code() === 'expired_key' ) {
				wp_safe_redirect( add_query_arg( 'expired', 'expired', $forgot_url ) );
			} else {
				wp_safe_redirect( add_query_arg( 'invalid', 'invalid', $forgot_url ) );
			}
			exit;
		}

		if ( ! empty( $redirect_url ) ) {
			$redirect_url = add_query_arg( 'login', rawurlencode( $login ), $redirect_url );
			$redirect_url = add_query_arg( 'key', rawurlencode( $key ), $redirect_url );
			$redirect_url = add_query_arg( 'action', 'techtrpf', $redirect_url );
			$redirect_url = add_query_arg( 'forgoturl', rawurlencode( $forgot_url ), $redirect_url );
			wp_safe_redirect( $redirect_url );
		} else {
			wp_safe_redirect( home_url() );
		}
		exit;
	}
}
/*reset password end*/

/**
 * Resolve the role a newly self-registered user may receive.
 *
 * SECURITY: the role must never be taken from client supplied input
 * (($_POST['user_role'] ?? '')) or from arbitrary Elementor widget settings, and it must
 * never exceed the default registration role. Previously this function read the
 * role from the widget settings of an arbitrary page/widget id supplied by the
 * visitor, which allowed privilege escalation up to Administrator.
 *
 * @param string $requested Role requested by the (untrusted) form or widget.
 * @return string A role that is safe for public self-registration.
 */
function techt_sanitize_self_registration_role( $requested = '' ) {
	$default_role = get_option( 'default_role', 'subscriber' );

	/**
	 * Filter the roles that may be handed out on public self-registration.
	 * Anything not in this list is silently downgraded to the default role.
	 *
	 * @param string[] $allowed Allowed role slugs.
	 */
	$allowed = apply_filters( 'petrona_allowed_self_registration_roles', array( $default_role, 'subscriber' ) );
	$allowed = array_map( 'sanitize_key', (array) $allowed );

	$requested = sanitize_key( $requested );

	if ( ! $requested || ! in_array( $requested, $allowed, true ) ) {
		$requested = in_array( $default_role, $allowed, true ) ? $default_role : 'subscriber';
	}

	return $requested;
}

/**
 * Read the role configured in an Elementor widget, with capability safeguards.
 *
 * Only a user who is allowed to promote users can ever make a widget hand out a
 * role above the safe self-registration set, and the widget must be attached to
 * a page that is actually published.
 *
 * @param int    $post_id   Page/post ID containing the widget.
 * @param string $widget_id Elementor element ID.
 * @return string A safe role slug.
 */
function techt_get_registration_role_from_widget( $post_id, $widget_id ) {
	$safe_role = techt_sanitize_self_registration_role();

	if ( empty( $post_id ) || empty( $widget_id ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return $safe_role;
	}

	$post_id   = absint( $post_id );
	$post      = $post_id ? get_post( $post_id ) : null;
	$widget_id = sanitize_text_field( wp_unslash( $widget_id ) );

	// The referenced document must exist, be published and be readable by anyone.
	if ( ! $post || 'publish' !== $post->post_status || ! is_post_publicly_viewable( $post ) ) {
		return $safe_role;
	}

	$elementor = \Elementor\Plugin::$instance;
	$document  = $elementor->documents->get( $post_id );

	if ( ! $document ) {
		return $safe_role;
	}

	$meta_data = $document->get_elements_data();
	$widget    = techt_get_element_widget_data( $meta_data, $widget_id );

	if ( empty( $widget ) || empty( $widget['widgetType'] ) || 'techt-login-register' !== $widget['widgetType'] ) {
		return $safe_role;
	}

	$widget_settings = $elementor->elements_manager->create_element_instance( $widget );

	if ( ! $widget_settings ) {
		return $safe_role;
	}

	$settings      = $widget_settings->get_settings();
	$requested     = isset( $settings['user_role'] ) ? $settings['user_role'] : '';
	$verified_role = techt_sanitize_self_registration_role( $requested );

	/*
	 * A role outside the safe set may only be granted when the request itself was
	 * made by a user who is allowed to promote users (e.g. an admin testing the
	 * form). Otherwise it is downgraded.
	 */
	if ( $requested && $verified_role !== sanitize_key( $requested ) ) {
		if ( current_user_can( 'promote_users' ) && get_role( sanitize_key( $requested ) ) ) {
			return sanitize_key( $requested );
		}
	}

	return $verified_role;
}

function techt_ajax_register_user( $email = '', $first_name = '', $last_name = '', $tp_user_role = '' ) {
		$errors = new \WP_Error();
		$result = '';
	if ( ! is_email( $email ) ) {
		$errors->add( 'email', esc_html__( 'The email address you entered is not valid.', 'petrona' ) );
		return $errors;
	}

	if ( username_exists( $email ) || email_exists( $email ) ) {
		$errors->add( 'email_exists', esc_html__( 'An account exists with this email address.', 'petrona' ) );
		return $errors;
	}

	if ( ! empty( $_POST['dis_password'] ) && ($_POST['dis_password'] ?? '') === 'yes' ) {
		if ( ! empty( $_POST['dis_password_conf'] ) && ($_POST['dis_password_conf'] ?? '') !== 'yes' && ($_POST['password'] ?? '') ) {
			$password = ($_POST['password'] ?? '');
		} elseif ( ($_POST['password'] ?? '') == ($_POST['conf_password'] ?? '') ) {
				$password = ($_POST['password'] ?? '');
		} else {
			$errors->add( 'pass_mismatch', esc_html__( 'Password & Confirm Password Not Match!', 'petrona' ) );
			return $errors;
		}
	} else {
		$password = wp_generate_password( 12, false );
	}

	if ( ! empty( $_POST['user_login'] ) ) {
		$user_login = ($_POST['user_login'] ?? '');
	} else {
		$user_login = $email;
	}

		$user_data   = array(
			'user_login' => $user_login,
			'user_email' => $email,
			'user_pass'  => $password,
			'first_name' => $first_name,
			'last_name'  => $last_name,
			'nickname'   => $first_name,
		);
		$user_id_get = username_exists( $user_login );

		$user_id = '';
		if ( ! $user_id_get ) {
			$user_id = wp_insert_user( $user_data );
			if ( empty( $_POST['tceo'] ) ) {
				wp_new_user_notification( $user_id, null, 'both' );
			}

			/*
			 * SECURITY: the role is derived server-side. Client supplied
			 * page_id/widget_id may only ever lower or keep the safe default; it can
			 * never be used to obtain a role above the self-registration whitelist.
			 */
			$post_id      = isset( $_POST['page_id'] ) ? absint( ($_POST['page_id'] ?? '') ) : 0;
			$widget_id    = isset( $_POST['widget_id'] ) ? sanitize_text_field( wp_unslash( ($_POST['widget_id'] ?? '') ) ) : '';
			$tp_user_role = techt_get_registration_role_from_widget( $post_id, $widget_id );

			wp_update_user(
				array(
					'ID'   => $user_id,
					'role' => $tp_user_role,
				)
			);
		}

		return $user_id;
}

if ( get_option( 'users_can_register' ) ) {
	add_action( 'wp_ajax_nopriv_techt_ajax_register', 'techt_ajax_register' );
}

function techt_get_element_widget_data( $elements, $id ) {

	foreach ( $elements as $element ) {
		if ( $id === $element['id'] ) {
			return $element;
		}

		if ( ! empty( $element['elements'] ) ) {
			$element = techt_get_element_widget_data( $element['elements'], $id );

			if ( $element ) {
				return $element;
			}
		}
	}

	return false;
}
function techt_ajax_register() {

	if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( ($_POST['security'] ?? ''), 'ajax-login-nonce' ) ) {
		echo wp_json_encode(
			array(
				'registered' => false,
				'message'    => esc_html__( 'Ooops, something went wrong, please try again later.', 'petrona' ),
			)
		);
		exit;
	}

	if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		if ( ! get_option( 'users_can_register' ) ) {
			echo wp_json_encode(
				array(
					'registered' => false,
					'message'    => esc_html__( 'Registering new users is currently not allowed.', 'petrona' ),
				)
			);
		} else {
			$email       = isset( $_POST['email'] ) ? sanitize_email( ($_POST['email'] ?? '') ) : '';
			$first_name  = isset( $_POST['first_name'] ) ? sanitize_text_field( ($_POST['first_name'] ?? '') ) : '';
			$last_name   = isset( $_POST['last_name'] ) ? sanitize_text_field( ($_POST['last_name'] ?? '') ) : '';
			$user_login  = isset( $_POST['user_login'] ) ? sanitize_text_field( ($_POST['user_login'] ?? '') ) : '';
			$passwordemc = isset( $_POST['password'] ) ? ($_POST['password'] ?? '') : '';

			$captcha       = isset( $_POST['token'] ) ? ($_POST['token'] ?? '') : '';
			$dis_cap       = ($_POST['dis_cap'] ?? '');
			$auto_loggedin = ($_POST['auto_loggedin'] ?? '');

			if ( ! empty( $dis_cap ) && $dis_cap === 'yes' ) {
				if ( ! $captcha ) {
					$message = sprintf( __( 'Please check the captcha form.', 'petrona' ), get_bloginfo( 'name' ) );
					echo esc_html( wp_json_encode(
						array(
							'registered' => false,
							'message'    => $message,
						)
					) );
					exit;
				}
			}
			$options       = get_option( 'petrona_options' );
			$resscore      = '';
			$check_captcha = false;
			if ( ! empty( $dis_cap ) && $dis_cap === 'yes' && ! empty( $options['secret_key_recaptcha'] ) && ! empty( $captcha ) ) {

				$secretKey = $options['secret_key_recaptcha'];

				/*
				 * Use the HTTP API instead of file_get_contents(): the latter relies on
				 * allow_url_fopen, which is disabled on many managed hosts, and it has
				 * no timeout, no error handling and bypasses the WP HTTP filters.
				 */
				$verify = wp_remote_post(
					'https://www.google.com/recaptcha/api/siteverify',
					array(
						'timeout' => 10,
						'body'    => array(
							'secret'   => $secretKey,
							'response' => $captcha,
							'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
						),
					)
				);

				$responseKeys = array( 'success' => false );

				if ( ! is_wp_error( $verify ) ) {
					$decoded = json_decode( wp_remote_retrieve_body( $verify ), true );
					if ( is_array( $decoded ) ) {
						$responseKeys = $decoded;
					}
				}

				$resscore      = isset( $responseKeys['score'] ) ? (float) $responseKeys['score'] : '';
				$check_captcha = true;

				if ( empty( $responseKeys['success'] ) ) {
					$message = sprintf( __( 'Please check the reCaptcha form.', 'petrona' ), get_bloginfo( 'name' ) );
					echo esc_html( wp_json_encode(
						array(
							'registered' => false,
							'message'    => $message,
							'recaptcha'  => false,
						)
					) );
					exit;
				}
			}

			$result = techt_ajax_register_user( $email, $first_name, $last_name );
			if ( empty( $result ) ) {
				echo wp_json_encode(
					array(
						'registered' => false,
						'message'    => esc_html__( 'Username Already Exists.', 'petrona' ),
					)
				);
			} elseif ( is_wp_error( $result ) ) {
				// Parse errors into a string and append as parameter to redirect
				$errors = $result->get_error_message();
				echo esc_html( wp_json_encode(
					array(
						'registered' => false,
						'message'    => $errors,
					)
				) );
			} else {
				// Success

				if ( ! empty( $_POST['tceo'] ) && ( ! empty( $_POST['tceo']['tp_cst_email_opt'] ) && ($_POST['tceo'] ?? '')['tp_cst_email_opt'] === 'yes' ) ) {

					$esub        = html_entity_decode( ($_POST['tceo'] ?? '')['tp_cst_email_subject'] );
					$emsg        = html_entity_decode( ($_POST['tceo'] ?? '')['tp_cst_email_message'] );
					$find        = array( '/\[tp_firstname\]/', '/\[tp_lastname\]/', '/\[tp_username\]/', '/\[tp_email\]/', '/\[tp_password\]/' );
					$replacement = array( $first_name, $last_name, $user_login, $email, $passwordemc );
					$cmessage    = preg_replace( $find, $replacement, $emsg );
					$headers     = array( 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $email, $esub, $cmessage, $headers );
				}
				/* translators: %s: site name. */
				$message  = sprintf( __( 'You have successfully registered to %s. We have emailed your password to the email address you entered.', 'petrona' ), get_bloginfo( 'name' ) );
				$response = array(
					'registered'      => true,
					'message'         => $message,
					'recaptcha'       => $check_captcha,
					'recaptcha_score' => $resscore,
				);

				if ( ( ! empty( $auto_loggedin ) && $auto_loggedin == true ) ) {
					$access_info                  = array();
					$access_info['user_login']    = ! empty( $email ) ? $email : '';
					$access_info['user_password'] = ! empty( $_POST['password'] ) ? ($_POST['password'] ?? '') : '';
					$access_info['rememberme']    = true;
					$user_signon                  = wp_signon( $access_info, false );
					if ( ! is_wp_error( $user_signon ) ) {
						$response = array(
							'registered' => true,
							'message'    => esc_html__( 'Login successful, Redirecting...', 'petrona' ),
						);
					} else {
						$response = array(
							'registered' => false,
							'message'    => esc_html__( 'Registered Successfully, Ops! Login Failed...!', 'petrona' ),
						);
					}
				}
				echo esc_html( wp_json_encode( $response ) );
			}
		}

		exit;
	}
}
