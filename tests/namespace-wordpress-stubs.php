<?php
/**
 * WordPress spies loaded only in the namespace tests' isolated PHP processes.
 *
 * @package MS_WP_Abilities
 */

$GLOBALS['mswpa_namespace_test'] = array( 'abilities' => array(), 'caps' => array(), 'options' => array() );

function plugin_dir_path( $file ) {
	return dirname( $file ) . '/';
}

function plugin_basename( $file ) {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

function add_action( ...$args ) {
	$GLOBALS['mswpa_namespace_test']['actions'][] = $args;
}
function add_filter( ...$args ) {}
function register_deactivation_hook( $file, $callback ) {}

function wp_register_ability( $name, $args ) {
	if ( isset( $GLOBALS['mswpa_namespace_test']['abilities'][ $name ] ) ) {
		throw new LogicException( 'Duplicate registration: ' . $name );
	}
	$GLOBALS['mswpa_namespace_test']['abilities'][ $name ] = $args;
}

function wp_get_abilities() {
	return array_map(
		static fn( $name ) => new Mswpa_Test_Ability_Stand_In( $name ),
		array_keys( $GLOBALS['mswpa_namespace_test']['abilities'] )
	);
}

function wp_unregister_ability( $name ) {
	if ( ! isset( $GLOBALS['mswpa_namespace_test']['abilities'][ $name ] ) ) {
		throw new LogicException( 'Not registered: ' . $name );
	}
	unset( $GLOBALS['mswpa_namespace_test']['abilities'][ $name ] );
}

function register_rest_route( $route_namespace, $route, $args ) {
	$GLOBALS['mswpa_namespace_test']['routes'][] = $route_namespace . $route;
}

function current_user_can( $cap, ...$args ) {
	return ! empty( $GLOBALS['mswpa_namespace_test']['caps'][ $cap ] );
}

function absint( $value ) {
	return abs( (int) $value );
}

function get_post( $id ) {
	return $GLOBALS['mswpa_namespace_test']['posts'][ $id ] ?? (object) array( 'ID' => $id );
}

function get_post_meta( $id, $key = '', $single = false ) {
	$meta = $GLOBALS['mswpa_namespace_test']['post_meta'][ $id ] ?? array();
	if ( '' === $key ) {
		return $meta;
	}
	return $single ? ( $meta[ $key ][0] ?? '' ) : ( $meta[ $key ] ?? array() );
}

function get_user_meta( $id, $key, $single ) {
	return $GLOBALS['mswpa_namespace_test']['user_meta'][ $id ][ $key ] ?? null;
}

function get_users( $args ) {
	return $GLOBALS['mswpa_namespace_test']['users'];
}

function sanitize_text_field( $text ) {
	return trim( strip_tags( $text ) );
}

class WP_Error {
	private string $code;
	private string $message;
	/** @var mixed */
	private $data;

	public function __construct( $code, $message = '', $data = null ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}

	public function get_error_message() {
		return $this->message;
	}

	public function get_error_data() {
		return $this->data;
	}

	public function get_error_code() {
		return $this->code;
	}
}

/**
 * The registration filter detects WordPress 7.2 by the presence of the getter.
 *
 * Aliased at runtime rather than declared as WP_Ability, because the audit's PHPStan code pass
 * scans tests/ for symbols, and a second, empty WP_Ability would hide the real class's methods.
 */
final class Mswpa_Test_Ability_Stand_In {
	private string $name;

	public function __construct( string $name = '' ) {
		$this->name = $name;
	}

	public function get_name(): string {
		return $this->name;
	}

	public function get_required_capabilities(): array {
		return array();
	}
}
class_alias( 'Mswpa_Test_Ability_Stand_In', 'WP_Ability' );

/** The one REST constant the upload route needs, aliased for the same reason. */
final class Mswpa_Test_Rest_Server_Stand_In {
	public const CREATABLE = 'POST';
}
class_alias( 'Mswpa_Test_Rest_Server_Stand_In', 'WP_REST_Server' );

function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

function get_option( $name, $default = false ) {
	return $GLOBALS['mswpa_namespace_test']['options'][ $name ] ?? $default;
}

function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['mswpa_namespace_test']['options'][ $name ] = $value;
}

function get_current_user_id() {
	return 3;
}
