<?php
/**
 * LoadGate Forge must-use loader.
 *
 * Installed automatically into wp-content/mu-plugins/ by the LoadGate Forge plugin.
 * It runs before regular plugins load, so it can decide which plugins to skip
 * for the current front-end request. Do not edit by hand; the plugin overwrites
 * it on update. Deactivating LoadGate Forge removes it.
 *
 * LoadGateForge-MU-Version: 1.2.1
 *
 * @package LoadGateForge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'loadgateforge_mu_is_mobile' ) ) {
	/**
	 * Lightweight mobile detection for the loader, before plugins are loaded.
	 *
	 * @return bool
	 */
	function loadgateforge_mu_is_mobile() {
		if ( function_exists( 'wp_is_mobile' ) ) {
			return wp_is_mobile();
		}
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return false;
		}
		$ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		return (bool) preg_match( '/Mobile|Android|Silk\/|Kindle|BlackBerry|Opera Mini|Opera Mobi|iPhone|iPod/i', $ua );
	}
}

if ( ! function_exists( 'loadgateforge_mu_filter_active_plugins' ) ) {
	/**
	 * Remove selected plugins from the active list for matching front-end URLs.
	 *
	 * @param mixed $plugins Active plugins list.
	 * @return mixed
	 */
	function loadgateforge_mu_filter_active_plugins( $plugins ) {
		if ( ! is_array( $plugins ) ) {
			return $plugins;
		}

		// Only ever touch plain front-end GET requests.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return $plugins;
		}
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return $plugins;
		}
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return $plugins;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return $plugins;
		}
		if ( defined( 'WP_ADMIN' ) && WP_ADMIN ) {
			return $plugins;
		}
		// REST can also be reached through ?rest_route= on any URL.
		if ( isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- presence check only.
			return $plugins;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'GET' !== $method ) {
			return $plugins;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( '' === $uri ) {
			return $plugins;
		}

		// Never run for admin, login, REST or cron endpoints. Check the decoded,
		// lowercased URI so encoded or mixed-case spellings are caught too.
		$check       = strtolower( rawurldecode( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared, never output.
		$rest_prefix = function_exists( 'rest_get_url_prefix' ) ? strtolower( rest_get_url_prefix() ) : 'wp-json';
		$check_path  = wp_parse_url( $check, PHP_URL_PATH );
		$check_path  = is_string( $check_path ) ? $check_path . '/' : $check;
		if ( false !== strpos( $check, '/wp-admin/' )
			|| false !== strpos( $check, 'wp-login.php' )
			|| false !== strpos( $check, '/' . $rest_prefix . '/' )
			|| false !== strpos( $check_path, '/' . $rest_prefix . '/' )
			|| false !== strpos( $check, 'wp-cron.php' ) ) {
			return $plugins;
		}

		if ( '1' !== get_option( 'loadgateforge_enabled', '1' ) ) {
			return $plugins;
		}

		$rules = get_option( 'loadgateforge_rules', array() );
		if ( empty( $rules ) || ! is_array( $rules ) ) {
			return $plugins;
		}

		$path = wp_parse_url( $uri, PHP_URL_PATH );
		if ( ! is_string( $path ) ) {
			$path = $uri;
		}

		$is_mobile = loadgateforge_mu_is_mobile();

		$disable = array();
		// "Load only" rules: plugin file => whether any of its rules matched.
		$only = array();
		foreach ( $rules as $rule ) {
			if ( empty( $rule['path'] ) || empty( $rule['plugins'] ) || ! is_array( $rule['plugins'] ) ) {
				continue;
			}

			$mode = ( isset( $rule['mode'] ) && 'only' === $rule['mode'] ) ? 'only' : 'exclude';

			// Device gate: a rule aimed at the other device does not match.
			$device = isset( $rule['device'] ) ? $rule['device'] : 'any';
			$hit    = true;
			if ( 'mobile' === $device && ! $is_mobile ) {
				$hit = false;
			}
			if ( 'desktop' === $device && $is_mobile ) {
				$hit = false;
			}

			if ( $hit ) {
				$needle = $rule['path'];
				$match  = isset( $rule['match'] ) ? $rule['match'] : 'contains';

				if ( 'exact' === $match ) {
					$hit = ( rtrim( $path, '/' ) === rtrim( $needle, '/' ) );
				} elseif ( 'prefix' === $match ) {
					$hit = ( 0 === strpos( $path, $needle ) );
				} else {
					$hit = ( false !== strpos( $path, $needle ) );
				}
			}

			foreach ( $rule['plugins'] as $plugin_file ) {
				if ( 'only' === $mode ) {
					$only[ $plugin_file ] = ! empty( $only[ $plugin_file ] ) || $hit;
				} elseif ( $hit ) {
					$disable[ $plugin_file ] = true;
				}
			}
		}

		// A plugin with "load only" rules sits out unless one of them matched.
		// Exclude rules still win, so a matching exclude rule drops it anyway.
		foreach ( $only as $plugin_file => $matched ) {
			if ( ! $matched ) {
				$disable[ $plugin_file ] = true;
			}
		}

		if ( empty( $disable ) ) {
			return $plugins;
		}

		// LoadGate Forge must never disable itself. The plugin records its own
		// path on activation, so this works whatever folder it is installed in.
		$self = get_option( 'loadgateforge_self' );
		if ( $self ) {
			unset( $disable[ $self ] );
		}

		$kept = array();
		foreach ( $plugins as $plugin_file ) {
			if ( isset( $disable[ $plugin_file ] ) ) {
				continue;
			}
			$kept[] = $plugin_file;
		}

		return array_values( $kept );
	}
}

add_filter( 'option_active_plugins', 'loadgateforge_mu_filter_active_plugins' );
