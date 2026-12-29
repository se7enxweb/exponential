<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The pure parts of the kernel import source. D:add-workflow-webhooks-and-importers/11 */
class expWorkflowKernelImportSourceLogicTest extends TestCase
{
    public function testCandidatesRunFromExtensionsToOverride(): void
    {
        $files = expWorkflowKernelImportSource::iniCandidates( 'settings/x.ini', '/r', array( '/r/extension/a', '/r/extension/b/' ), 'lernapp' );
        $this->assertSame( '/r/extension/a/settings/x.ini', $files[0] );
        $this->assertSame( '/r/extension/b/settings/x.ini.append.php', $files[4] );
        $this->assertSame( '/r/settings/siteaccess/lernapp/x.ini', $files[6] );
        $this->assertSame( '/r/settings/override/x.ini.append', end( $files ) );
        $this->assertCount( 12, $files );
    }

    public function testLaterWinsPerKey(): void
    {
        $merged = expWorkflowKernelImportSource::mergeIni(
            array( 'S' => array( 'a' => '1', 'b' => array( 'x' ) ), 'T' => array( 'k' => 'v' ) ),
            array( 'S' => array( 'b' => array( 'y' ), 'c' => '3' ), 'U' => array( 'n' => '1' ) ) );
        $this->assertSame( array( 'S' => array( 'a' => '1', 'b' => array( 'y' ), 'c' => '3' ), 'T' => array( 'k' => 'v' ), 'U' => array( 'n' => '1' ) ), $merged );
    }

    public function testMultiplexerConditions(): void
    {
        $row = array( 'data_text1' => '1,2', 'data_text2' => ' ', 'data_text5' => '5', 'data_int2' => 3 );
        $this->assertSame( array( 'section', 'class', 'language' ), expWorkflowKernelImportSource::multiplexerConditions( $row ) );
        $this->assertSame( array(), expWorkflowKernelImportSource::multiplexerConditions( array( 'data_int2' => 1 ) ) );
        // languages the mask cannot hold are codes behind the classes
        $this->assertSame( array( 'language' ), expWorkflowKernelImportSource::multiplexerConditions( array( 'data_text5' => 'gsw-CH,ita-IT' ) ) );
        $this->assertSame( array( 'class', 'language' ), expWorkflowKernelImportSource::multiplexerConditions( array( 'data_text5' => '5,gsw-CH' ) ) );
        $this->assertSame( array( 'gsw-CH' ), expWorkflowKernelImportSource::languageCodes( array( 'data_text5' => '-1,5,gsw-CH' ) ) );
    }
}
