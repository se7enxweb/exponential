<?php
/**
 * File containing the eZURITest class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class eZURITest extends ezpTestCase
{
    private ?string $originalRequestURI;

    public function setUp(): void
    {
        parent::setUp();

        // Set the RequestURI to a known value so that eZSys::requestURI()
        // returns something known and useful.
        $ezsys = eZSys::instance();
        $this->originalRequestURI = $ezsys->RequestURI;
        $ezsys->RequestURI = "/all/work/and/no/sleep/makes/(ole)/a/(dull)/boy";
    }

    public function tearDown(): void
    {
        // Make sure to restore the RequestURI in case other tests depends on
        // on the RequestURI variable.
        $ezsys = eZSys::instance();
        $ezsys->RequestURI = $this->originalRequestURI;
        parent::tearDown();
    }

    public function testInstanceRepeatedCallsWithoutUri()
    {
        $docstring = "Calling eZURI::instance() twice with eZSys::requestURI()"
                     . " as the URI should return the same instance of eZURI.";

        $ezuri = eZURI::instance();
        $ezuri2 = eZURI::instance();

        $this->assertSame( $ezuri2, $ezuri, $docstring );
    }

    public function testInstanceRepeatCallsWithSameUri()
    {
        $docstring = "Calling eZURI::instance( \$uri ) twice should return two seperate"
                     . " instances of eZURI when \$uri is not equal eZSys::requestURI()."
                     . " No caching in \$_GLOBALS should be done.";

        $uri = "/lorem/ipsum/dolor/(sit)/amet";

        $ezuri = eZURI::instance( $uri );
        $ezuri2 = eZURI::instance( $uri );

        $this->assertNotSame( $ezuri, $ezuri2, $docstring );
    }

    public function testInstanceRepeatCallsWithDifferentUri()
    {
        $docstring = "Calling eZURI::instance( \$uri ) with different \$uri"
                     . " each time should return seperate instances of eZURI"
                     . " when \$uri is not equal eZSys::requestURI(). No caching"
                     . " in \$_GLOBALS should be done.";

        $uri1 = "/i/have/(no)/imageination";
        $uri2 = "/lorem/ipsum/dolor/(sit)/amet";

        $ezuri = eZURI::instance();
        $ezuri1 = eZURI::instance( $uri1 );
        $ezuri2 = eZURI::instance( $uri2 );

        $this->assertNotSame( $ezuri, $ezuri1, $docstring );
        $this->assertNotSame( $ezuri, $ezuri2, $docstring );
        $this->assertNotSame( $ezuri1, $ezuri2, $docstring );
    }

    public function testSegmentWithTrailingTextIsNoUserParameter()
    {
        $uri = new eZURI( 'content/view/full/2/(offset)x/10' );

        $this->assertSame( array(), $uri->userParameters() );
        $this->assertSame( '(offset)x/10', implode( '/', array_slice( $uri->elements( false ), -2 ) ) );
    }

    public function testWholeSegmentInParenthesesIsAUserParameter()
    {
        $uri = new eZURI( 'content/view/full/2/(offset)/10' );

        $this->assertSame( array( 'offset' => '10' ), $uri->userParameters() );
    }

    public function testEncodeIRIKeepsTextAfterParentheses()
    {
        $this->assertSame( 'a/%282019%29report/b', eZURI::encodeIRI( 'a/(2019)report/b' ) );
        $this->assertSame( 'a/(offset)/b', eZURI::encodeIRI( 'a/(offset)/b' ) );
    }
}

?>
