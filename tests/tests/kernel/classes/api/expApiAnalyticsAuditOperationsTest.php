<?php
/**
 * The sets audit and analytics (doc/eng-us/headless/analytics-and-audit.md): valid descriptors, their policies and
 * never public, the policy function analytics/read, publishing counted per day over a checked period, events answered
 * as the console shows them.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiAnalyticsTestUser extends eZUser
{
    public $grants;

    public function __construct( array $grants )
    {
        parent::__construct( array( 'contentobject_id' => 14 ) );
        $this->grants = $grants;
    }

    public function hasAccessTo( $module, $function = false )
    {
        $key = $module . '/' . $function;
        return array( 'accessWord' => isset( $this->grants[$key] ) ? $this->grants[$key] : 'no' );
    }

    public function isAnonymous()
    {
        return false;
    }

    public function isRegistered()
    {
        return true;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiAnalyticsAuditOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiAuditOperations(), new expApiAnalyticsOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue, $prefix )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) use ( $prefix ) { return strpos( $id, $prefix ) === 0; } ) );
    }

    public function testTheSetsAreValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'audit.chains', 'audit.event', 'audit.events' ), self::ids( $catalogue, 'audit.' ) );
        $this->assertSame( array( 'analytics.popular', 'analytics.publishing', 'analytics.views' ), self::ids( $catalogue, 'analytics.' ) );
        foreach ( array( 'expApiAuditOperations', 'expApiAnalyticsOperations' ) as $class )
            $this->assertContains( $class, expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'audit', expApiOperationCatalogue::listSetting( 'EnabledSetList' ) );
        $this->assertNotContains( 'analytics', expApiOperationCatalogue::listSetting( 'EnabledSetList' ) );
        $FunctionList = null;
        include 'kernel/analytics/module.php';
        $this->assertArrayHasKey( 'read', $FunctionList, 'the policy analytics/read can be granted' );
    }

    public function testPoliciesAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $auditor = new expApiAnalyticsTestUser( array( 'audit/read' => 'yes' ) );
        $analyst = new expApiAnalyticsTestUser( array( 'analytics/read' => 'yes' ) );
        $this->assertSame( array( 'audit.chains', 'audit.event', 'audit.events' ), self::ids( $catalogue->visibleTo( $auditor, false ), 'audit.' ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $auditor, false ), 'analytics.' ) );
        $this->assertCount( 3, self::ids( $catalogue->visibleTo( $analyst, false ), 'analytics.' ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $analyst, true ), 'analytics.' ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $auditor, true ), 'audit.' ) );
    }

    public function testPublishingPerDay()
    {
        list( $from, $to ) = expApiAnalyticsOperations::period( '2026-03-01', '2026-03-03' );
        $answer = expApiAnalyticsOperations::perDay( array(
            array( 'published' => $from + 3600, 'identifier' => 'article' ),
            array( 'published' => $from + 7200, 'identifier' => 'folder' ),
            array( 'published' => $from + 86400 * 2 + 10, 'identifier' => 'article' ),
            array( 'published' => $from + 7300, 'identifier' => 'article' ),
            array( 'published' => $from - 10, 'identifier' => 'article' ),
        ), $from, $to );
        $this->assertSame( 4, $answer['total'] );
        $this->assertSame( array( '2026-03-01', '2026-03-02', '2026-03-03' ), array_column( $answer['days'], 'date' ) );
        $this->assertSame( array( 3, 0, 1 ), array_column( $answer['days'], 'total' ) );
        $this->assertSame( array( array( 'classIdentifier' => 'article', 'count' => 2 ), array( 'classIdentifier' => 'folder', 'count' => 1 ) ), $answer['days'][0]['classes'] );
        $catalogue = self::catalogue();
        $operation = $catalogue->operation( 'analytics.publishing' );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) ) );
        foreach ( array( array( '2026-03-03', '2026-03-01' ), array( '2026-02-30', '2026-03-01' ), array( '2025-01-01', '2026-03-01' ) ) as $bad )
        {
            try
            {
                expApiAnalyticsOperations::period( $bad[0], $bad[1] );
                $this->fail( 'a bad period was taken: ' . implode( ' to ', $bad ) );
            }
            catch ( expApiProblem $problem )
            {
                $this->assertSame( 400, $problem->status );
            }
        }
    }

    public function testAnEventIsAnsweredAsTheConsoleShowsIt()
    {
        $view = array( 'id' => 'a1', 'time_utc' => '2026-12-04T10:00:00.000Z', 'name' => 'access.session.login', 'label' => 'Login', 'channel' => 'access',
                       'severity' => 'info', 'login' => 'admin', 'user_id' => 14, 'ip' => '10.0.0.0', 'object_type' => 'user', 'object_id' => '14',
                       'target_type' => '', 'target_id' => '', 'result' => 'success', 'reason' => '', 'request' => 'r1', 'siteaccess' => 'admin',
                       'actor' => 'admin (14)', 'file' => 'access.log', 'raw_secret_field' => 'never' );
        $answer = expApiAuditOperations::eventAnswer( $view );
        $this->assertArrayNotHasKey( 'file', $answer );
        $this->assertStringNotContainsString( 'never', json_encode( $answer ) );
        $catalogue = self::catalogue();
        $operation = $catalogue->operation( 'audit.event' );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $answer, $catalogue->resolvable( $operation['output'] ) ) );
    }
}

?>
