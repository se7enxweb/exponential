<?php
/**
 * A cache clear is noted as a GraphQL event with the user who did it. Before there is an installation it is noted
 * without one: asking for the user would open a database with the settings Exponential ships with.
 *
 * No database, no GraphQL library.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/graphql/expGraphQLEventClearWithoutInstallationTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLEventClearWithoutInstallationTest extends PHPUnit\Framework\TestCase
{
    private $user;

    protected function setUp(): void
    {
        $this->user = isset( $GLOBALS['eZUserGlobalInstance_'] ) ? $GLOBALS['eZUserGlobalInstance_'] : null;
        // the anonymous user: nothing is read to find out whether the account is enabled
        $GLOBALS['eZUserGlobalInstance_'] = new eZUser( array( 'contentobject_id' => eZUser::anonymousId() ) );
    }

    protected function tearDown(): void
    {
        if ( $this->user === null )
            unset( $GLOBALS['eZUserGlobalInstance_'] );
        else
            $GLOBALS['eZUserGlobalInstance_'] = $this->user;
    }

    public function testACacheClearBeforeTheInstallationAsksForNoUser()
    {
        expGraphQLEventClearTestListener::$installed = false;
        $this->assertSame( 0, expGraphQLEventClearTestListener::described( expGraphQLEvents::CLEAR )['userId'] );
    }

    public function testACacheClearOfAnInstallationNamesTheUser()
    {
        expGraphQLEventClearTestListener::$installed = true;
        $this->assertSame( (int)eZUser::anonymousId(), expGraphQLEventClearTestListener::described( expGraphQLEvents::CLEAR )['userId'] );
    }

    public function testEveryOtherEventNamesTheUser()
    {
        expGraphQLEventClearTestListener::$installed = false;
        $this->assertSame( (int)eZUser::anonymousId(), expGraphQLEventClearTestListener::described( expGraphQLEvents::MUTATION )['userId'] );
    }
}

class expGraphQLEventClearTestListener extends expGraphQLEventListener
{
    public static $installed = true;

    public static function described( $event )
    {
        return static::complete( array( 'event' => $event ) );
    }

    protected static function isInstalled()
    {
        return self::$installed;
    }
}
