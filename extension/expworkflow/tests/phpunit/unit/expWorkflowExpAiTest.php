<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

declare( strict_types=1 );

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * D:add-workflow-integrations/6. Separate processes: stand-in classes persist, and the root autoloader may load the
 * real expai classes (kernel-free they report not available).
 */
class expWorkflowExpAiTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testNotAvailableWithoutExpAi(): void
    {
        // A generated extension autoload makes the real expai loadable, and then the kernel decides, not its absence.
        $map = dirname( __DIR__, 5 ) . '/var/autoload/ezp_extension.php';
        if ( is_file( $map ) && isset( ( require $map )['expAiQueue'] ) )
            $this->markTestSkipped( 'var/autoload/ezp_extension.php lists expai; the case runs without it (CI)' );
        $this->assertFalse( expWorkflowExpAi::available() );
        $this->assertFalse( expWorkflowExpAi::translationAvailable() );
        $this->assertSame( 'expai_not_active', ( new expWorkflowExpAiDraftAction() )->validate( array(), array() ) );
        $this->assertSame( 'expai_not_active', ( new expWorkflowTranslationCheckAction() )->validate( array(), array() ) );
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testAvailableWithStandIns(): void
    {
        if ( !class_exists( 'expAiQueue', false ) )
        {
            eval( 'class expAiQueue { public static function available() { return true; } }' );
        }
        $this->assertTrue( expWorkflowExpAi::available() );
        $this->assertNull( ( new expWorkflowExpAiDraftAction() )->validate( array( 'prompt' => 'x' ), array() ) );
        if ( !class_exists( 'expAiTranslationSync', false ) )
            eval( 'class expAiTranslationSync {}' );
        $this->assertTrue( expWorkflowExpAi::translationAvailable() );
        $this->assertNull( ( new expWorkflowTranslationCheckAction() )->validate( array(), array() ) );
    }

    public function testJobFlags(): void
    {
        $this->assertTrue( ( new expWorkflowExpAiDraftAction() )->isJob() );
        $this->assertFalse( ( new expWorkflowTranslationCheckAction() )->isJob() );
    }
}
