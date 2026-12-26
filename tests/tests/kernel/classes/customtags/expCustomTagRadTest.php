<?php
/**
 * The RAD tools and the custom tag library: the content extension wizard writes library tags with the shared
 * generator, and the RAD catalogue and survey know every extension point of the library. No database.
 *
 *  CR-R1  the content extension wizard writes the same files and settings as the generator (expCustomTagScaffold)
 *  CR-R2  the RAD catalogue lists every custom tag extension point with a source file that exists
 *  CR-R3  rad.ini declares the custom tag registries and the survey counts the kernel's entries
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagRadTest extends PHPUnit\Framework\TestCase
{
    /** CR-R1 */
    public function testWizardUsesTheGenerator()
    {
        $line = "promo_box: title:text!, outputs=email";
        $settings = expContentExtensionWizard::settings( array( 'name' => 'k1e_tags', 'tags' => $line, 'class' => '', 'attributes' => '',
                                                                'strings' => '', 'parts' => array( 'customtag', 'settings' ) ) );
        $files = expContentExtensionWizard::files( $settings );
        foreach ( expCustomTagScaffold::files( expCustomTagScaffold::parseLines( $line ), 'k1e_tags' ) as $path => $contents )
            $this->assertSame( $contents, $files[$path], $path );
        $ini = $files['settings/content.ini.append.php'];
        $this->assertStringContainsString( expCustomTagScaffold::section( expCustomTagScaffold::parseLine( $line ) ), $ini );
        $this->assertDoesNotMatchRegularExpression( '/^AvailableCustomTags\[\]$/m', $ini, 'never a bare reset of the tag list' );
    }

    /** CR-R2 */
    public function testCatalogue()
    {
        $points = expRADCatalogue::points();
        $root = dirname( __DIR__, 5 );
        foreach ( array( 'customtag', 'customtag_output', 'customtag_base', 'customtag_alias', 'customtag_enabling', 'customtag_consent',
                         'customtag_schema', 'customtag_script' ) as $key )
        {
            $this->assertArrayHasKey( $key, $points, $key );
            $this->assertFileExists( $root . '/' . $points[$key]['source'], $key );
            $this->assertArrayHasKey( $points[$key]['group'], expRADCatalogue::groups(), $key );
            $this->assertArrayHasKey( $points[$key]['mechanism'], expRADCatalogue::mechanisms(), $key );
        }
        $this->assertSame( 'setup/contentextension', $points['customtag']['tool'] );
        $this->assertStringContainsString( 'library tag', $points['customtag']['what'] );
    }

    /** CR-R3 */
    public function testSurveyRegistries()
    {
        // the survey may install an exception handler of its own: put back what was there
        $before = set_exception_handler( null );
        restore_exception_handler();
        try
        {
            $this->checkSurveyRegistries();
        }
        finally
        {
            for ( $i = 0; $i < 10; $i++ )
            {
                $current = set_exception_handler( null );
                restore_exception_handler();
                if ( $current === $before )
                    break;
                restore_exception_handler();
            }
        }
    }

    private function checkSurveyRegistries()
    {
        $descriptors = expRADSurvey::declaredRegistryDescriptors();
        foreach ( array( 'customtags', 'customtagaliases', 'customtagoutputs', 'customtagconsent', 'customtagschema', 'customtagscripts' ) as $key )
        {
            $this->assertArrayHasKey( $key, $descriptors, $key );
            $this->assertSame( array(), $descriptors[$key]['problems'], $key );
            $this->assertSame( 'content.ini', $descriptors[$key]['ini'] );
        }
        $registries = expRADSurvey::registries();
        $names = function ( $key ) use ( $registries ) {
            return isset( $registries[$key] ) ? array_column( $registries[$key]['entries'], 'name' ) : array();
        };
        foreach ( array( 'collapsible_section', 'callout', 'video_player' ) as $sample )
            $this->assertContains( $sample, $names( 'customtags' ), $sample );
        $this->assertNotContains( 'factbox', $names( 'customtags' ) );
        $this->assertContains( 'collapsible_section', $names( 'customtagaliases' ) );
        $this->assertContains( 'video', $names( 'customtagconsent' ) );
        foreach ( array( 'customtags', 'customtagconsent' ) as $key )
            foreach ( $registries[$key]['entries'] as $entry )
                $this->assertTrue( $entry['ok'], $key . ' ' . $entry['name'] );
    }
}
