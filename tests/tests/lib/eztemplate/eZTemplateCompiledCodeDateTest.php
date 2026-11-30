<?php
/**
 * The code date of the template compiler is part of the name of a compiled template, so a compiled file written by
 * an older compiler is never found (and never run) after an update:
 *   - the name depends on the code date, in both name forms (shared and not shared compiled templates)
 *   - the code date is optional and defaults to eZTemplateCompiler::CODE_DATE
 *   - the code date constant was raised past the compiler fixes that change the generated code
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group lib
 * @group eztemplate
 */
class eZTemplateCompiledCodeDateTest extends PHPUnit\Framework\TestCase
{
    private $savedShare;

    protected function setUp(): void
    {
        $ini = eZINI::instance();
        $this->savedShare = $ini->hasVariable( 'TemplateSettings', 'ShareCompiledTemplates' )
            ? array( $ini->variable( 'TemplateSettings', 'ShareCompiledTemplates' ) ) : null;
    }

    protected function tearDown(): void
    {
        $ini = eZINI::instance();
        $ini->setVariable( 'TemplateSettings', 'ShareCompiledTemplates', $this->savedShare === null ? 'disabled' : $this->savedShare[0] );
    }

    public static function shareProvider()
    {
        return array( 'not shared' => array( 'disabled' ), 'shared' => array( 'enabled' ) );
    }

    private function compiledName( $share, $codeDate = null )
    {
        eZINI::instance()->setVariable( 'TemplateSettings', 'ShareCompiledTemplates', $share );
        $resourceData = array( 'template-filename' => 'design/standard/templates/page.tpl' );
        return $codeDate === null
            ? eZTemplateCompiler::compilationFilename( 'some-key', $resourceData )
            : eZTemplateCompiler::compilationFilename( 'some-key', $resourceData, $codeDate );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('shareProvider')]
    public function testACompiledFileOfAnOlderCodeDateHasAnotherName( $share )
    {
        $current = $this->compiledName( $share );
        $older = $this->compiledName( $share, eZTemplateCompiler::CODE_DATE - 1 );
        $this->assertNotSame( $current, $older );
        $this->assertStringStartsWith( 'page-', $older, 'the template name stays readable' );
        $this->assertStringEndsWith( '.php', $older );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('shareProvider')]
    public function testTheCodeDateDefaultsToTheCompilersCodeDate( $share )
    {
        $this->assertSame( $this->compiledName( $share, eZTemplateCompiler::CODE_DATE ), $this->compiledName( $share ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('shareProvider')]
    public function testTheNameIsStableForOneCodeDate( $share )
    {
        $this->assertSame( $this->compiledName( $share, 1234567890 ), $this->compiledName( $share, 1234567890 ) );
    }

    public function testTheCodeDateWasRaisedPastTheFixesToTheGeneratedCode()
    {
        // Unix time of the compiler fixes ({default}/{let} null, fetch_alias constants, include fallback)
        $this->assertGreaterThanOrEqual( 1795976806, eZTemplateCompiler::CODE_DATE );
    }
}
