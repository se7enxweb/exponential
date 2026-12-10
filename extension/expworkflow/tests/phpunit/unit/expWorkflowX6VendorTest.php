<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Vendored AntV X6 carries two recorded patches. A changed hash, a changed hazard count or a patch string that is not
 * found exactly once means the file was edited or replaced by hand: re-run build/x6/fetch.sh and re-measure.
 * D:migrate-workflow-canvas-to-x6/1, /2
 */

use PHPUnit\Framework\TestCase;

class expWorkflowX6VendorTest extends TestCase
{
    private const SCRIPT = 'design/admin4/javascript/vendor/x6/x6.min.js';
    private const STYLE = 'design/admin4/stylesheets/vendor/x6/x6.css';
    private const README = 'design/admin4/javascript/vendor/x6/README.md';

    private const FILES = array(
        self::SCRIPT => 'faf497998dbddf72fcc8a56906e5a1f888675b39f9e3ebabd1cb1d4c10b5410c',
        self::STYLE => 'a471b30573f1741c9827a079d7d7a14c7997f56918e1cdd4a95f294e3aff77b7',
        'design/admin4/javascript/licenses/x6-LICENSE' => 'd23f100d7fdde91467f13cf7ba97ae25191a2b28584f3961aaeea80f51ed30ab',
    );

    private const PATCH1_FROM = '||Dr())){const n=document.createElement("style")';
    private const PATCH1_TO = '||Dr()||!jd.autoInsertCSS)){const n=document.createElement("style")';
    private const PATCH2_FROM = 'snapToGrid(t.clientX,t.clientY),i=e.prepareArrowheadDrag';
    private const PATCH2_TO = 'snapToGrid((t=this.normalizeEvent(t)).clientX,t.clientY),i=e.prepareArrowheadDrag';

    private function path( string $file ): string
    {
        return dirname( __DIR__, 3 ) . '/' . $file;
    }

    private function read( string $file ): string
    {
        $this->assertFileExists( $this->path( $file ) );
        return (string) file_get_contents( $this->path( $file ) );
    }

    public function testTheVendoredFilesHaveTheRecordedHashes(): void
    {
        foreach ( self::FILES as $file => $hash )
        {
            $this->assertFileExists( $this->path( $file ) );
            $this->assertSame( $hash, hash_file( 'sha256', $this->path( $file ) ), "$file differs from the vendored hash" );
        }
    }

    public function testHazardCountsOfThePatchedScript(): void
    {
        $js = $this->read( self::SCRIPT );
        $expected = array(
            'cssText' => 0,
            'setAttribute("style"' => 0,
            'eval(' => 0,
            'new Function' => 0,
            'Function("' => 1,
            'insertAdjacentHTML' => 0,
            'innerHTML' => 6,
            'document.createElement("style")' => 1,
        );
        foreach ( $expected as $needle => $count )
            $this->assertSame( $count, substr_count( $js, $needle ), "count of $needle" );
    }

    public function testBothPatchesAreAppliedExactlyOnce(): void
    {
        $js = $this->read( self::SCRIPT );
        $this->assertSame( 1, substr_count( $js, self::PATCH1_TO ), 'patch 1 (autoInsertCSS) marker' );
        $this->assertSame( 1, substr_count( $js, self::PATCH2_TO ), 'patch 2 (normalizeEvent) marker' );
        $this->assertSame( 0, substr_count( $js, self::PATCH1_FROM ), 'unpatched string of patch 1' );
        $this->assertSame( 0, substr_count( $js, self::PATCH2_FROM ), 'unpatched string of patch 2' );
    }

    public function testStylesheetCarriesTheGraphRules(): void
    {
        $css = $this->read( self::STYLE );
        $this->assertStringContainsString( '.x6-graph', $css );
        $this->assertStringContainsString( 'touch-action: none', $css );
        $this->assertStringNotContainsString( '<style', $css );
    }

    public function testReadmeNamesVersionSourceIntegrityPatchesAndHashes(): void
    {
        $readme = $this->read( self::README );
        $needles = array(
            '3.1.8',
            'registry.npmjs.org/@antv/x6/-/x6-3.1.8.tgz',
            'sha512-JVGxBRmjnqDr7W7Ql5XWc6FUtFcy+QlFaV31cv0pHIeVIJmyYnB5rHmdzz93CY5lCS/XcNBtOnNIIq6JVgfZ5w==',
            'e690310b9b82774cbd824a76667ac506fbfbdb4ff78f5206cafec23882dc004a',
            '0cda942c20b32e3e2b3b8ff11560aefda39008a8c00d43c75295e4a5543593b0',
            'autoInsertCSS',
            'normalizeEvent',
            'build/x6/fetch.sh',
            self::PATCH1_FROM,
            self::PATCH1_TO,
            self::PATCH2_FROM,
            self::PATCH2_TO,
        );
        foreach ( $needles as $needle )
            $this->assertStringContainsString( $needle, $readme );
        foreach ( self::FILES as $hash )
            $this->assertStringContainsString( $hash, $readme );
    }
}
