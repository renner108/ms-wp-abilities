<?php
/**
 * Read-only mode: what the MSWPA_READ_ONLY constant leaves registered.
 *
 * Every test runs in its own process, because a constant cannot be undefined.
 *
 * @package MS_WP_Abilities
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
class AbilityReadOnlyModeTest extends TestCase {

	/**
	 * The abilities that stay, spelled out so that adding one is a deliberate edit.
	 */
	private const KEPT = array(
		'ms-wp-abilities/get-available-updates',
		'ms-wp-abilities/get-categories',
		'ms-wp-abilities/get-custom-css',
		'ms-wp-abilities/get-media',
		'ms-wp-abilities/get-menus',
		'ms-wp-abilities/get-pages',
		'ms-wp-abilities/get-plugins',
		'ms-wp-abilities/get-post-meta',
		'ms-wp-abilities/get-post-types',
		'ms-wp-abilities/get-posts',
		'ms-wp-abilities/get-site-settings',
		'ms-wp-abilities/get-tags',
		'ms-wp-abilities/get-themes',
		'ms-wp-abilities/get-users',
	);

	/**
	 * The abilities that go, spelled out for the same reason.
	 */
	private const REMOVED = array(
		'ms-wp-abilities/activate-plugin',
		'ms-wp-abilities/apply-post-update',
		'ms-wp-abilities/create-post',
		'ms-wp-abilities/create-term',
		'ms-wp-abilities/install-plugin',
		'ms-wp-abilities/patch-post-content',
		'ms-wp-abilities/preview-post-update',
		'ms-wp-abilities/request-media-upload',
		'ms-wp-abilities/rest-get',
		'ms-wp-abilities/rest-write',
		'ms-wp-abilities/trash-post',
		'ms-wp-abilities/update-custom-css',
		'ms-wp-abilities/update-media-meta',
		'ms-wp-abilities/update-plugin',
		'ms-wp-abilities/update-theme',
	);

	/**
	 * Load the plugin, build the registry the way WordPress does, and return its names.
	 *
	 * The callbacks come from the recorded add_action() calls, in hook order, so a
	 * missing or misplaced hook fails the test.
	 *
	 * @param string[] $extra Names other code registers on the same hook.
	 * @return string[] Registered names, sorted.
	 */
	private function registeredNames( array $extra = array() ): array {
		require __DIR__ . '/namespace-wordpress-stubs.php';
		require __DIR__ . '/../ms-wp-abilities/ms-wp-abilities.php';

		$callbacks = array();
		foreach ( $GLOBALS['mswpa_namespace_test']['actions'] as $action ) {
			if ( 'wp_abilities_api_init' === $action[0] ) {
				$callbacks[ $action[2] ?? 10 ][] = $action[1];
			}
		}
		$callbacks[50][] = static function () use ( $extra ) {
			foreach ( $extra as $name ) {
				wp_register_ability( $name, array() );
			}
		};
		ksort( $callbacks );
		foreach ( array_merge( ...$callbacks ) as $callback ) {
			$callback();
		}

		$names = array_keys( $GLOBALS['mswpa_namespace_test']['abilities'] );
		sort( $names );
		return $names;
	}

	public function testEverythingIsRegisteredWithoutTheConstant(): void {
		$names = $this->registeredNames();
		$this->assertFalse( mswpa_is_read_only_mode() );
		$this->assertCount( 29, $names );
		$this->assertEqualsCanonicalizing( array_merge( self::KEPT, self::REMOVED ), $names );
	}

	/**
	 * Values that leave the mode off.
	 *
	 * @return array<string, array{mixed}>
	 */
	public static function offValues(): array {
		return array(
			'false'        => array( false ),
			'zero'         => array( 0 ),
			'empty string' => array( '' ),
			'null'         => array( null ),
		);
	}

	#[DataProvider( 'offValues' )]
	public function testAnOffValueChangesNothing( mixed $value ): void {
		define( 'MSWPA_READ_ONLY', $value );
		$this->assertCount( 29, $this->registeredNames() );
		mswpa_register_upload_route();
		$this->assertCount( 1, $GLOBALS['mswpa_namespace_test']['routes'] );
	}

	/**
	 * Values that turn the mode on, including a mistyped "off".
	 *
	 * @return array<string, array{mixed}>
	 */
	public static function onValues(): array {
		return array(
			'true'               => array( true ),
			'one'                => array( 1 ),
			'the string "true"'  => array( 'true' ),
			'the string "false"' => array( 'false' ),
		);
	}

	#[DataProvider( 'onValues' )]
	public function testOnlyTheReadsStayRegistered( mixed $value ): void {
		define( 'MSWPA_READ_ONLY', $value );
		$names = $this->registeredNames();
		$this->assertTrue( mswpa_is_read_only_mode() );
		$this->assertSame( self::KEPT, $names );
	}

	public function testNoWriteOfThePolicyTableCanStay(): void {
		define( 'MSWPA_READ_ONLY', true );
		$names  = $this->registeredNames();
		$writes = array_keys( array_filter( mswpa_ability_policy(), static fn( $entry ) => $entry['write'] ) );
		$this->assertCount( 13, $writes );
		$this->assertSame( array(), array_values( array_intersect( $writes, $names ) ) );
		foreach ( $writes as $name ) {
			$this->assertFalse( mswpa_is_allowed_in_read_only_mode( $name ), $name );
		}
	}

	public function testAnUnreviewedOwnAbilityIsLeftOutAndForeignOnesStay(): void {
		define( 'MSWPA_READ_ONLY', true );
		$foreign = array( 'core/get-site-info', 'miriamschwab/get-posts', 'ms-wp-abilities-other/update-post' );
		$names   = $this->registeredNames( array_merge( array( 'ms-wp-abilities/get-something-new' ), $foreign ) );
		$this->assertNotContains( 'ms-wp-abilities/get-something-new', $names );
		$this->assertEqualsCanonicalizing( array_merge( self::KEPT, $foreign ), $names );
	}

	public function testUploadLinksAreOffInReadOnlyMode(): void {
		define( 'MSWPA_READ_ONLY', true );
		$this->registeredNames();
		mswpa_register_upload_route();
		$this->assertArrayNotHasKey( 'routes', $GLOBALS['mswpa_namespace_test'] );
	}

	public function testTheReadsKeepTheirPermissionChecks(): void {
		define( 'MSWPA_READ_ONLY', true );
		$this->registeredNames();
		$state = &$GLOBALS['mswpa_namespace_test'];
		foreach ( self::KEPT as $name ) {
			$state['caps'] = array();
			$this->assertFalse( $state['abilities'][ $name ]['permission_callback'](), $name );
			$state['caps'] = array( mswpa_required_capability_for( $name ) => true );
			$this->assertTrue( $state['abilities'][ $name ]['permission_callback'](), $name );
		}
	}
}
