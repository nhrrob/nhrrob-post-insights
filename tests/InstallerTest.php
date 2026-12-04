<?php
namespace NHRRob\PostInsights\Tests;

use NHRRob\PostInsights\Installer;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * The layout version is kept only when the table was created and the old
 * tables were copied into it.
 */
class InstallerTest extends TestCase {

	/**
	 * The arguments of each update_option() call.
	 *
	 * @var array
	 */
	private $saved = [];

	protected function setUp(): void {
		WP_Mock::setUp();
		$GLOBALS['wpdb'] = new class() {
			public $prefix = 'wp_';
			public $tables  = [];
			public $queries = [];
			public $fail    = false;
			public function get_charset_collate() {
				return '';
			}
			public function esc_like( $text ) {
				return $text;
			}
			public function prepare( $query, ...$args ) {
				return vsprintf( str_replace( '%i', '%s', $query ), $args );
			}
			public function get_var( $query ) {
				$table = str_replace( 'SHOW TABLES LIKE ', '', $query );
				return in_array( $table, $this->tables, true ) ? $table : null;
			}
			public function query( $query ) {
				$this->queries[] = $query;
				return $this->fail ? false : 0;
			}
		};
		WP_Mock::userFunction( 'dbDelta' );
		WP_Mock::userFunction(
			'update_option',
			[
				'return' => function ( ...$args ) {
					$this->saved[] = $args;
					return true;
				},
			]
		);
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		WP_Mock::tearDown();
	}

	public function test_a_failed_create_keeps_no_version() {
		Installer::install();

		$this->assertSame( [], $this->saved );
	}

	public function test_a_created_table_keeps_the_version() {
		$GLOBALS['wpdb']->tables = [ 'wp_nhrrob_post_insights' ];

		Installer::install();

		$this->assertSame( [ [ Installer::OPTION, Installer::DB_VERSION, true ] ], $this->saved );
	}

	public function test_old_tables_are_copied_and_dropped() {
		$GLOBALS['wpdb']->tables = [ 'wp_nhrrob_post_insights', 'wp_nhrrob_post_insights_daily', 'wp_nhrrob_post_insights_referrers' ];

		Installer::install();

		$queries = $GLOBALS['wpdb']->queries;
		$this->assertCount( 4, $queries );
		$this->assertStringContainsString( 'FROM wp_nhrrob_post_insights_daily', $queries[0] );
		$this->assertSame( 'DROP TABLE wp_nhrrob_post_insights_daily', $queries[1] );
		$this->assertStringContainsString( 'FROM wp_nhrrob_post_insights_referrers', $queries[2] );
		$this->assertSame( 'DROP TABLE wp_nhrrob_post_insights_referrers', $queries[3] );
		$this->assertSame( [ [ Installer::OPTION, Installer::DB_VERSION, true ] ], $this->saved );
	}

	public function test_a_failed_copy_keeps_the_old_table_and_no_version() {
		$GLOBALS['wpdb']->tables = [ 'wp_nhrrob_post_insights', 'wp_nhrrob_post_insights_daily' ];
		$GLOBALS['wpdb']->fail   = true;

		Installer::install();

		$this->assertCount( 1, $GLOBALS['wpdb']->queries );
		$this->assertStringStartsWith( 'INSERT', $GLOBALS['wpdb']->queries[0] );
		$this->assertSame( [], $this->saved );
	}
}
