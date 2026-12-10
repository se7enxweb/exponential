<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Token parsing of expWorkflowRecipients (kernel-free). D:add-workflow-integrations/2
 */
use PHPUnit\Framework\TestCase;

class expWorkflowRecipientsParseTest extends TestCase
{
    public function testKnownTokens(): void
    {
        foreach ( array( 'author', 'owner', 'assignees', 'user:5', 'group:12', ' owner ' ) as $t )
            self::assertTrue( expWorkflowRecipients::isKnownToken( $t ), $t );
    }

    public function testUnknownTokens(): void
    {
        foreach ( array( '', 'Author', 'user:', 'user:0', 'user:-1', 'user:1x', 'group:abc', 'users', 5, null, array() ) as $t )
            self::assertFalse( expWorkflowRecipients::isKnownToken( $t ), var_export( $t, true ) );
    }

    public function testParseCollectsAndDeduplicates(): void
    {
        $p = expWorkflowRecipients::parse( array( 'author', 'user:5', 'user:5', 'group:2', 'assignees', 'bogus', 7 ) );
        self::assertTrue( $p['author'] );
        self::assertFalse( $p['owner'] );
        self::assertTrue( $p['assignees'] );
        self::assertSame( array( 5 ), $p['users'] );
        self::assertSame( array( 2 ), $p['groups'] );
        self::assertSame( array( 'bogus', 7 ), $p['unknown'] );
    }

    public function testClassifyRefusesATrailingNewline(): void
    {
        // The public entry points trim; classify() itself must not rely on that.
        $probe = new class extends expWorkflowRecipients {
            public static function probe( $token ) { return static::classify( $token ); }
        };
        self::assertSame( array( 'user', 14 ), $probe::probe( 'user:14' ) );
        self::assertNull( $probe::probe( "user:14\n" ) );
        self::assertNull( $probe::probe( "group:3\n" ) );
    }
}
