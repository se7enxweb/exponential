<?php
/**
 * The editor asks for the node ID of a binding's subtree; the resolver compares node path strings.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class expWorkflowBindingSubtreeTest extends TestCase
{
    private function paths(): callable
    {
        return static function ( int $nodeId ) { return $nodeId === 17284 ? '/1/2/17284/' : null; };
    }

    public function testANodeIdBecomesThePathOfTheNode(): void
    {
        self::assertSame( '/1/2/17284/', expWorkflowServerFunctions::subtreePath( '17284', $this->paths() ) );
        self::assertSame( '/1/2/17284/', expWorkflowServerFunctions::subtreePath( ' 17284 ', $this->paths() ) );
    }

    public function testAnUnknownNodeIdIsRefused(): void
    {
        self::assertNull( expWorkflowServerFunctions::subtreePath( '999', $this->paths() ) );
    }

    public function testAPathAndAnEmptyValueStayAsTheyAre(): void
    {
        self::assertSame( '/1/2/61/', expWorkflowServerFunctions::subtreePath( '/1/2/61/', $this->paths() ) );
        self::assertSame( '', expWorkflowServerFunctions::subtreePath( '', $this->paths() ) );
    }

    public function testTheResolvedPathMatchesANodeBelowIt(): void
    {
        $rule = new expWorkflowBinding( array( 'definition' => 'test_review', 'class' => 'article',
            'subtree' => expWorkflowServerFunctions::subtreePath( '17284', $this->paths() ) ) );
        $resolver = new expWorkflowBindingResolver();
        $hit = $resolver->resolve( array( $rule ), array( 'class' => 'article', 'paths' => array( '/1/2/17284/17285/' ), 'section' => 1, 'language' => 'ger-DE' ), array( 'test_review' ) );
        self::assertNotNull( $hit );
    }
}
