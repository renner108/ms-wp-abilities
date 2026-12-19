<?php
/**
 * Registration, authorization and namespace boundaries.
 *
 * @package MS_WP_Abilities
 */

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
class AbilityNamespaceTest extends TestCase {

	protected function setUp(): void {
		require __DIR__ . '/namespace-wordpress-stubs.php';
		require __DIR__ . '/../ms-wp-abilities/ms-wp-abilities.php';
		mswpa_register_abilities();
	}

	/**
	 * An ability instance for the floor's fourth argument, which it ignores.
	 */
	private function ability(): WP_Ability {
		return ( new ReflectionClass( WP_Ability::class ) )->newInstanceWithoutConstructor();
	}

	public function testOnlyCanonicalAbilitiesAreRegistered(): void {
		$registered = $GLOBALS['mswpa_namespace_test']['abilities'];
		$this->assertCount( 29, $registered );
		$this->assertEqualsCanonicalizing( array_keys( mswpa_ability_policy() ), array_keys( $registered ) );
		foreach ( $registered as $name => $args ) {
			$this->assertStringStartsWith( 'ms-wp-abilities/', $name );
			$this->assertIsCallable( $args['execute_callback'] );
			$this->assertFalse( mswpa_force_no_rest_exposure( $args, $name )['meta']['show_in_rest'] );
		}
	}

	public function testCapabilityChecksAgreeWithTheForkPolicy(): void {
		// Independent expectations for all 29 operations, including unchanged writes.
		$expected = array(
			'read_private_posts'      => array( 'get-posts', 'get-post-meta', 'get-post-types', 'get-categories', 'get-tags', 'get-media', 'get-menus' ),
			'read_private_pages'      => array( 'get-pages' ),
			'janrenn_read_users'      => array( 'get-users' ),
			'janrenn_read_settings'   => array( 'get-custom-css', 'get-site-settings' ),
			'janrenn_read_components' => array( 'get-plugins', 'get-themes', 'get-available-updates' ),
			'edit_posts'              => array( 'rest-get', 'preview-post-update', 'create-post', 'patch-post-content', 'apply-post-update', 'rest-write' ),
			'delete_posts'            => array( 'trash-post' ),
			'manage_categories'       => array( 'create-term' ),
			'upload_files'            => array( 'update-media-meta', 'request-media-upload' ),
			'edit_css'                => array( 'update-custom-css' ),
			'install_plugins'         => array( 'install-plugin' ),
			'activate_plugins'        => array( 'activate-plugin' ),
			'update_plugins'          => array( 'update-plugin' ),
			'update_themes'           => array( 'update-theme' ),
		);
		$state  = &$GLOBALS['mswpa_namespace_test'];
		$denied = new WP_Error( 'denied' );
		$all    = array_fill_keys( array_merge( array_keys( $expected ), array( 'read', 'edit_pages', 'edit_theme_options', 'list_users', 'manage_options', 'switch_themes' ) ), true );
		$tested = array();
		foreach ( $expected as $cap => $slugs ) {
			foreach ( $slugs as $slug ) {
				$name     = 'ms-wp-abilities/' . $slug;
				$tested[] = $name;
				$args     = $state['abilities'][ $name ];
				$declared = mswpa_declare_required_capabilities( $args, $name );
				$this->assertSame( array( $cap ), $declared['required_capabilities'], $name );
				$this->assertSame( $args, mswpa_add_required_capabilities( $args, $name, false ), $name );

				$state['caps'] = array( $cap => true );
				$this->assertTrue( $args['permission_callback'](), $name );
				$this->assertTrue( mswpa_enforce_capability_floor( true, $name, array(), $this->ability() ), $name );
				$this->assertFalse( mswpa_enforce_capability_floor( false, $name, array(), $this->ability() ), $name );
				$this->assertSame( $denied, mswpa_enforce_capability_floor( $denied, $name, array(), $this->ability() ), $name );

				// Even a successful replacement callback cannot override the policy floor.
				$state['caps'] = $all;
				unset( $state['caps'][ $cap ] );
				$this->assertFalse( $args['permission_callback'](), $name );
				$this->assertFalse( mswpa_enforce_capability_floor( true, $name, array(), $this->ability() ), $name );
			}
		}
		$this->assertEqualsCanonicalizing( array_keys( $state['abilities'] ), $tested );
	}

	public function testPrivilegedPostMetaReadPreservesBothResponseFormats(): void {
		$state                  = &$GLOBALS['mswpa_namespace_test'];
		$state['post_meta'][42] = array(
			'_author_note' => array( 'Editorial review' ),
			'topic'        => array( 'Music', 'Art' ),
		);
		$args = $state['abilities']['ms-wp-abilities/get-post-meta'];
		foreach ( array( 'read', 'edit_posts', 'read_private_pages' ) as $cap ) {
			$state['caps'] = array( $cap => true );
			$this->assertFalse( $args['permission_callback'](), $cap );
		}
		$state['caps'] = array( 'read_private_posts' => true );
		$this->assertTrue( $args['permission_callback']() );
		$this->assertFalse( $state['abilities']['ms-wp-abilities/patch-post-content']['permission_callback']() );

		$read = $args['execute_callback'];
		$this->assertSame(
			array( '_author_note' => 'Editorial review', 'topic' => array( 'Music', 'Art' ) ),
			$read( array( 'post_id' => 42 ) )
		);
		$this->assertSame(
			array( '_author_note' => 'Editorial review', 'topic' => 'Music', 'missing' => '' ),
			$read( array( 'post_id' => 42, 'keys' => array( '_author_note', 'topic', 'missing' ) ) )
		);
	}

	public function testPostMetaDoesNotReadPostPasswordsOrUserAuthenticationData(): void {
		// Use the same ID for the post and the user to verify storage separation.
		$state                  = &$GLOBALS['mswpa_namespace_test'];
		$state['caps']          = array( 'read_private_posts' => true );
		$state['posts'][42]     = (object) array( 'ID' => 42, 'post_password' => 'synthetic-only' );
		$state['user_meta'][42] = array( 'session_tokens' => 'synthetic-only', '_application_passwords' => 'synthetic-only' );
		$state['post_meta'][42] = array( 'summary' => array( 'Example' ) );
		$args                   = $state['abilities']['ms-wp-abilities/get-post-meta'];
		$this->assertTrue( $args['permission_callback']() );
		$this->assertFalse( $state['abilities']['ms-wp-abilities/get-users']['permission_callback']() );
		$this->assertSame( array( 'summary' => 'Example' ), $args['execute_callback']( array( 'post_id' => 42 ) ) );
		$keys = array( 'post_password', 'session_tokens', '_application_passwords' );
		$this->assertSame(
			array_fill_keys( $keys, '' ),
			$args['execute_callback']( array( 'post_id' => 42, 'keys' => $keys ) )
		);
	}

	public function testPostOperationsStillRequireObjectPermission(): void {
		$state         = &$GLOBALS['mswpa_namespace_test'];
		$state['caps'] = array( 'edit_posts' => true, 'delete_posts' => true );
		$input         = array( 'post_id' => 42, 'find' => 'example', 'replace' => 'text' );
		$state['user_meta'][ get_current_user_id() ]['_mswpa_pending_update_42'] = array( 'expires' => time() + 600 );
		foreach ( array( 'patch-post-content', 'preview-post-update', 'apply-post-update', 'trash-post' ) as $slug ) {
			$args = $state['abilities'][ 'ms-wp-abilities/' . $slug ];
			$this->assertTrue( $args['permission_callback']() );
			$this->assertSame( 'permission_denied', $args['execute_callback']( $input )->get_error_code() );
		}
	}

	public function testUserListingReturnsOnlyTheExpectedFields(): void {
		$state          = &$GLOBALS['mswpa_namespace_test'];
		$state['caps']  = array( 'janrenn_read_users' => true );
		$state['users'] = array(
			(object) array(
				'ID'                  => 7,
				'display_name'        => 'Example',
				'user_email'          => 'user@example.invalid',
				'user_login'          => 'example',
				'roles'               => array( 'subscriber' ),
				'user_registered'     => '2026-01-01 10:00:00',
				'user_pass'           => 'synthetic-only',
				'user_activation_key' => 'synthetic-only',
			),
		);
		$args = $state['abilities']['ms-wp-abilities/get-users'];
		$this->assertTrue( $args['permission_callback']() );
		$rows = $args['execute_callback']( array() );
		$this->assertSame( array( 'ID', 'display_name', 'user_email', 'user_login', 'roles', 'registered' ), array_keys( $rows[0] ) );
		$this->assertStringNotContainsString( 'synthetic-only', wp_json_encode_compat( $rows ) );
	}

	public function testOnlyUnclassifiedOwnNamesFailClosed(): void {
		$this->assertFalse( mswpa_enforce_capability_floor( true, 'ms-wp-abilities/unknown', array(), $this->ability() ) );
		$this->assertTrue( mswpa_enforce_capability_floor( true, 'miriamschwab/create-post', array(), $this->ability() ) );
		$this->assertNull( mswpa_required_capability_for( 'miriamschwab/create-post' ) );
	}

	public function testRestWriteHardBlocksApplyToTheRegisteredNameOnly(): void {
		$input  = array( 'route' => '/wp/v2/users/3', 'method' => 'POST' );
		$result = mswpa_validate_ability_input( true, $input, 'ms-wp-abilities/rest-write' );
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'rest_write_blocked', $result->get_error_code() );
		$this->assertTrue( mswpa_validate_ability_input( true, $input, 'miriamschwab/rest-write' ) );
		$this->assertTrue( mswpa_validate_ability_input( true, array( 'route' => '/wp/v2/posts/3', 'method' => 'POST' ), 'ms-wp-abilities/rest-write' ) );
	}

	public function testAuditRecordsOnlyOwnWritesAndExcludesContent(): void {
		foreach ( array( 'ms-wp-abilities/create-post', 'miriamschwab/create-post', 'ms-wp-abilities/get-posts' ) as $name ) {
			mswpa_record_ability_invocation( $name, array( 'author' => 3, 'content' => 'private content' ) );
		}
		$log = $GLOBALS['mswpa_namespace_test']['options'][ MSWPA_AUDIT_LOG_OPTION ];
		$this->assertCount( 1, $log );
		$this->assertSame( 'ms-wp-abilities/create-post', $log[0]['ability'] );
		$this->assertStringNotContainsString( 'private content', wp_json_encode_compat( $log ) );
	}

	public function testCatalogRecommendsCanonicalNamesWithoutRepeatingAliases(): void {
		$rows = array();
		foreach ( $GLOBALS['mswpa_namespace_test']['abilities'] as $name => $args ) {
			$rows[] = array( 'name' => $name, 'label' => $args['label'], 'description' => $args['description'] );
		}
		$catalog = mswpa_build_ability_catalog( $rows );
		$this->assertStringContainsString( 'ms-wp-abilities/create-post', $catalog );
		$this->assertStringNotContainsString( 'miriamschwab/', $catalog );
	}

	public function testForeignNamesRemainUnchanged(): void {
		$this->assertFalse( mswpa_is_own_ability( 'miriamschwab/get-posts' ) );
		$this->assertFalse( mswpa_is_own_ability( 'ms-wp-abilities-other/get-posts' ) );
		$this->assertFalse( mswpa_is_own_ability( 'miriamschwab-other/get-posts' ) );
		$catalog = mswpa_build_ability_catalog( array( array( 'name' => 'miriamschwab/third-party', 'description' => 'Existing extension.' ) ) );
		$this->assertStringContainsString( 'miriamschwab/third-party', $catalog );
	}
}
