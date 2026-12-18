<?php
/**
 * The kernel's contract documents (share/api/exponential-core.openapi.json and exponential-extended.openapi.json) are
 * the same whatever an installation has switched on or installed: expApiOperationCatalogue::kernelReference() lists
 * every operation a provider offers only under a condition. Two checks:
 *
 * - built with every setting that switches operations off, and again with every one on (account deletion requests,
 *   saved search alerts, edit locks, and the session and saved-search tables as the providers see them), the
 *   reference catalogue has the same hash;
 * - no provider of the kernel picks its operations with a condition that does not give way to buildingReference()
 *   (a source check of operations() and the *Operations() helpers it calls), unless the provider stays out of the
 *   kernel contract (inKernelContract()).
 *
 * No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/api/expApiKernelReferenceTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expApiKernelReferenceTest extends PHPUnit\Framework\TestCase
{
    private $saved = array();

    protected function tearDown(): void
    {
        foreach ( $this->saved as $entry )
        {
            list( $ini, $section, $name, $had, $value ) = $entry;
            if ( $had )
                $ini->setVariable( $section, $name, $value );
            else
                $ini->removeSetting( $section, $name );
        }
        $this->saved = array();
        self::setTables( null );
    }

    private function set( $file, $section, $name, $value )
    {
        $ini = eZINI::instance( $file );
        $had = $ini->hasVariable( $section, $name );
        $this->saved[] = array( $ini, $section, $name, $had, $had ? $ini->variable( $section, $name ) : null );
        $ini->setVariable( $section, $name, $value );
    }

    /** The cached answers of the table checks the providers ask: true, false, or null to forget them */
    private static function setTables( $exist )
    {
        if ( class_exists( 'expUserSessionTracker' ) && property_exists( 'expUserSessionTracker', 'tableKnown' ) )
        {
            $property = new ReflectionProperty( 'expUserSessionTracker', 'tableKnown' );
            $property->setValue( null, $exist === null ? null : array( time(), $exist ) );
        }
    }

    private function hash( $on )
    {
        $this->set( 'rest.ini', 'AccountApiSettings', 'SelfDeletion', $on ? 'remove' : 'disabled' );
        $this->set( 'rest.ini', 'SearchApiSettings', 'SavedSearchAlerts', $on ? 'enabled' : 'disabled' );
        $this->set( 'content.ini', 'EditLockSettings', 'Enabled', $on ? 'true' : 'false' );
        self::setTables( $on );
        return expApiOperationCatalogue::kernelReference()->hash();
    }

    public function testEveryConditionOffOrOnGivesTheSameReference()
    {
        $off = $this->hash( false );
        $on = $this->hash( true );
        $this->assertSame( $off, $on, 'the kernel contract must not change with what an installation switched on' );
    }

    public function testTheReferenceCarriesTheDraftWritesAndTheAccessAnswers()
    {
        $reference = expApiOperationCatalogue::kernelReference();
        $update = $reference->operation( 'editorial.drafts.update' );
        $this->assertNotNull( $update, 'a REST operation writes field values into a draft' );
        $this->assertSame( array( 'PATCH', '/editorial/objects/{objectId}/versions/{version}', array( 'content', 'edit' ) ),
                           array( $update['method'], $update['path'], $update['policy'] ) );
        $this->assertTrue( $update['conditional'], 'If-Match and ETag' );
        $publish = $reference->operation( 'editorial.drafts.publish' );
        $this->assertArrayHasKey( 'expectedVersion', $publish['input']['properties'] );
        $this->assertTrue( $publish['conditional'] );
        $this->assertSame( array( 'conflict', 'not_a_draft' ), $publish['problems'][409] );
        $this->assertSame( array( 'precondition_failed' ), $publish['problems'][412] );
        $this->assertTrue( $reference->operation( 'editorial.version' )['conditional'], 'the ETag If-Match compares is the one a read answers' );
        $schemas = $reference->schemas();
        foreach ( array( 'access.capabilities' => 'AccessCapabilities', 'access.check' => 'AccessChecks' ) as $id => $schema )
        {
            $this->assertSame( expApiOperationCatalogue::REF . $schema, $reference->operation( $id )['output']['$ref'], $id );
            $this->assertArrayHasKey( $schema, $schemas, $id );
        }
        foreach ( array( 'AccessCapabilities', 'AccessNode', 'AccessChecks', 'AccessResult' ) as $name )
        {
            $this->assertFalse( $schemas[$name]['additionalProperties'], $name . ' is closed: it is exactly what is answered' );
            $this->assertNotEmpty( $schemas[$name]['description'], $name );
            foreach ( $schemas[$name]['properties'] as $property => $schema )
                $this->assertNotEmpty( $schema['description'], "$name.$property" );
        }
    }

    public function testNoProviderChoosesItsOperationsWithoutGivingWayToTheReference()
    {
        $problems = array();
        foreach ( array_unique( array_merge( array( 'expApiCoreOperations' ), expApiOperationCatalogue::kernelProviderList() ) ) as $class )
        {
            if ( !class_exists( $class ) )
                continue;
            $provider = ( new ReflectionClass( $class ) )->newInstanceWithoutConstructor();
            if ( method_exists( $provider, 'inKernelContract' ) && !$provider->inKernelContract() )
                continue;
            $reflection = new ReflectionClass( $class );
            $lines = file( $reflection->getFileName() );
            $queue = array( 'operations' );
            $seen = array();
            while ( $queue )
            {
                $name = array_shift( $queue );
                if ( isset( $seen[$name] ) || !$reflection->hasMethod( $name ) )
                    continue;
                $seen[$name] = true;
                $method = $reflection->getMethod( $name );
                if ( $method->getDeclaringClass()->getName() !== $class )
                    continue;
                for ( $i = $method->getStartLine() - 1; $i < $method->getEndLine(); $i++ )
                {
                    $line = $lines[$i];
                    // a condition that chooses whether operations are listed: "cond ? array( ..." / "? $this->xOperations()" / "if ( ... )"
                    $chooses = preg_match( '/\)\s*\?\s*(array\(\s*$|\$this->\w+Operations\(|self::\w+Operations\()/', $line )
                               || ( preg_match( '/^\s*if \(/', $line ) && !preg_match( '/\$(input|args|descriptor|row|entry|parts)\b/', $line ) );
                    if ( $chooses && strpos( $line, 'buildingReference' ) === false )
                        $problems[] = "$class::$name line " . ( $i + 1 ) . ': ' . trim( $line );
                    if ( preg_match_all( '/(?:self::|\$this->|static::)(\w+Operations)\(/', $line, $m ) )
                        foreach ( $m[1] as $helper )
                            $queue[] = $helper;
                }
            }
        }
        $this->assertSame( array(), $problems, 'an operation offered under a condition must still be in the kernel contract' );
    }
}
