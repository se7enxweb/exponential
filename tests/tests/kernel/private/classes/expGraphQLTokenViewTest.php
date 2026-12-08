<?php
/**
 * graphql/token (kernel/private/classes/views/graphql/token.php): the session's form token for a server that draws a
 * page for the session, then posts to graphql/query with it. GET only, nothing while the API is off, a null token
 * where none is needed; the view is registered with the policy graphql/query. No database, no session.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/../../../../../kernel/private/classes/views/graphql/token.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLTokenViewTest extends PHPUnit\Framework\TestCase
{
    public function testAGetAnswersTheSessionsTokenAndItsField()
    {
        $this->assertSame( array( 200, array( 'token' => 'abc123', 'field' => 'ezxform_token' ) ),
                           \Exponential\View\Kernel\GraphQL\Token::answer( 'GET', true, function () { return 'abc123'; }, 'ezxform_token' ) );
        $this->assertSame( 200, \Exponential\View\Kernel\GraphQL\Token::answer( 'HEAD', true, function () { return 'abc123'; }, 'ezxform_token' )[0] );
    }

    public function testNoTokenIsNullForASessionThatNeedsNone()
    {
        foreach ( array( null, '' ) as $none )
            $this->assertSame( array( 200, array( 'token' => null, 'field' => 'ezxform_token' ) ),
                               \Exponential\View\Kernel\GraphQL\Token::answer( 'GET', true, function () use ( $none ) { return $none; }, 'ezxform_token' ) );
    }

    public function testOnlyGetAndNothingWhileTheApiIsOff()
    {
        $asked = 0;
        $token = function () use ( &$asked ) { $asked++; return 'abc123'; };
        foreach ( array( 'POST', 'PUT', 'DELETE', 'OPTIONS' ) as $method )
            $this->assertSame( 400, \Exponential\View\Kernel\GraphQL\Token::answer( $method, true, $token, 'ezxform_token' )[0], $method );
        $this->assertSame( 404, \Exponential\View\Kernel\GraphQL\Token::answer( 'GET', false, $token, 'ezxform_token' )[0] );
        $this->assertSame( 0, $asked, 'the token is never read for a refusal' );
    }

    public function testTheViewIsRegisteredWithThePolicyOfTheSessionEndPoint()
    {
        $Module = $ViewList = $FunctionList = null;
        include __DIR__ . '/../../../../../kernel/graphql/module.php';
        $this->assertSame( array( 'query' ), $ViewList['token']['functions'] );
        $this->assertSame( 'token.php', $ViewList['token']['script'] );
        $this->assertSame( array(), $ViewList['token']['params'] );
    }
}
