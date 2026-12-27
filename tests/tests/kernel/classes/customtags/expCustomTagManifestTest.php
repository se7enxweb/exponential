<?php
/**
 * The manifest of the custom tag library (expCustomTagManifest, exp:customtag:export, exp:customtag:parity). No database.
 *
 *  CM-01  only library tags, sorted, schema and kernel version, no timestamp: the same library gives the same bytes
 *  CM-02  attributes in their compiled form (type, required, default, min, max, options, pattern, schemes, label,
 *         option_labels)
 *  CM-03  parity with a Platform library: PASS when equal; FAIL for a missing tag, an alias, inline, an attribute,
 *         a type, options, required; text and textarea are compatible; exceptions are SKIP; trusted tags FAIL
 *  CM-04  labels from .ts files: only finished translations of the label context; DOCTYPE is not loaded
 *  CM-05  share/customtags/manifest.json is the manifest of the kernel's content.ini (re-export after a change)
 *  CM-06  the exceptions reader of exp:customtag:parity reads the Platform bundle's parity-exceptions.yaml
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagManifestTest extends PHPUnit\Framework\TestCase
{
    private static function blocks()
    {
        return array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'factbox', 'zeta', 'box' ), 'IsInline' => array( 'zeta' => 'true' ) ),
            'factbox' => array( 'CustomAttributes' => array( 'title' ) ),
            'zeta' => array( 'Label' => 'Zeta', 'Family' => 'text', 'Since' => '6.0.15', 'CustomAttributes' => array( 'kind' ),
                             'AttributeType' => array( 'kind' => 'select' ), 'AttributeOptions' => array( 'kind' => 'a;b' ) ),
            'box' => array( 'Label' => 'Box', 'Description' => 'A box.', 'Family' => 'layout', 'InDefaultSet' => 'true',
                            'CustomAttributes' => array( 'title', 'size' ), 'AttributeType' => array( 'title' => 'text', 'size' => 'number' ),
                            'AttributeRequired' => array( 'title' => 'true' ), 'AttributeMax' => array( 'title' => '80', 'size' => '9' ),
                            'AttributeMin' => array( 'size' => '1' ), 'AttributeLabel' => array( 'title' => 'Heading' ),
                            'Aliases' => array( 'Kiste' ), 'Contains' => 'block' ),
        );
    }

    private static function manifest( array $labels = array() )
    {
        return expCustomTagManifest::fromRegistry( expCustomTagRegistry::fromBlocks( self::blocks() ), '6.0.15', $labels );
    }

    /** CM-01 */
    public function testLibraryTagsOnlySortedAndByteStable()
    {
        $data = self::manifest()->toArray();
        $this->assertSame( expCustomTagManifest::SCHEMA, $data['schema'] );
        $this->assertSame( '6.0.15', $data['kernel_version'] );
        $this->assertSame( array( 'box', 'zeta' ), array_keys( $data['tags'] ), 'factbox is not a library tag' );
        $this->assertSame( 2, $data['tag_count'] );
        $this->assertArrayNotHasKey( 'labels', $data );
        $this->assertSame( self::manifest()->json(), self::manifest()->json() );
        $this->assertStringNotContainsString( date( 'Y-m-d' ), self::manifest()->json() );
        $this->assertSame( "\n", substr( self::manifest()->json(), -1 ) );
        $this->assertTrue( $data['tags']['zeta']['inline'] );
        $this->assertFalse( $data['tags']['box']['inline'] );
        $this->assertSame( array( 'Kiste' ), $data['tags']['box']['aliases'] );
        $this->assertSame( 'block', $data['tags']['box']['contains'] );
        $this->assertTrue( $data['tags']['box']['in_default_set'] );
    }

    /** CM-02 */
    public function testAttributesInCompiledForm()
    {
        $tags = self::manifest()->tags();
        $title = $tags['box']['attributes']['title'];
        $this->assertSame( 'text', $title['type'] );
        $this->assertTrue( $title['required'] );
        $this->assertEquals( 80, $title['max'] );
        $this->assertSame( 'Heading', $title['label'] );
        $this->assertSame( array( 'type', 'required', 'default', 'min', 'max', 'options', 'pattern', 'schemes', 'label', 'option_labels' ), array_keys( $title ) );
        $this->assertSame( array( 'a', 'b' ), $tags['zeta']['attributes']['kind']['options'] );
        $this->assertSame( 'select', $tags['zeta']['attributes']['kind']['type'] );
    }

    /** CM-03 */
    public function testParity()
    {
        $manifest = self::manifest();
        $platform = $manifest->tags();
        $statuses = function ( array $results )
        {
            $out = array();
            foreach ( $results as $result )
            {
                $out[$result['tag']] = $result['status'];
            }
            return $out;
        };
        $this->assertSame( array( 'box' => 'PASS', 'zeta' => 'PASS' ), $statuses( $manifest->parity( $platform ) ) );

        $changed = $platform;
        $changed['box']['attributes']['title']['type'] = 'textarea';
        $this->assertSame( 'PASS', $statuses( $manifest->parity( $changed ) )['box'], 'text and textarea store the same way' );

        $cases = array(
            'alias' => function ( $p ) { $p['box']['aliases'] = array(); return $p; },
            'inline' => function ( $p ) { $p['box']['inline'] = true; return $p; },
            'attribute' => function ( $p ) { unset( $p['box']['attributes']['size'] ); return $p; },
            'type' => function ( $p ) { $p['box']['attributes']['size']['type'] = 'text'; return $p; },
            'required' => function ( $p ) { $p['box']['attributes']['title']['required'] = false; return $p; },
            'options' => function ( $p ) { $p['zeta']['attributes']['kind']['options'] = array( 'b', 'a' ); return $p; },
        );
        foreach ( $cases as $case => $change )
        {
            $results = $statuses( $manifest->parity( $change( $platform ) ) );
            $this->assertContains( 'FAIL', $results, $case );
        }
        $missing = $platform;
        unset( $missing['zeta'] );
        $results = $manifest->parity( $missing );
        $this->assertSame( 'FAIL', $statuses( $results )['zeta'] );
        $this->assertStringContainsString( 'missing in the Platform library', $results[1]['message'] );
        $extra = $platform + array( 'only_platform' => array( 'inline' => false ) );
        $this->assertSame( 'FAIL', $statuses( $manifest->parity( $extra ) )['only_platform'] );
        $this->assertSame( 'SKIP', $statuses( $manifest->parity( $missing, array( 'zeta' => 'not ported yet' ) ) )['zeta'] );

        $blocks = self::blocks();
        $blocks['box']['Trusted'] = 'true';
        $trusted = expCustomTagManifest::fromRegistry( expCustomTagRegistry::fromBlocks( $blocks ) );
        $this->assertSame( 'FAIL', $statuses( $trusted->parity( $platform ) )['box'] );
    }

    /** CM-04 */
    public function testLabelsFromTsFiles()
    {
        $directory = sys_get_temp_dir() . '/expcustomtagmanifest-' . getmypid();
        @mkdir( $directory );
        $ts = '<?xml version="1.0" encoding="utf-8"?><!DOCTYPE TS><TS version="2.0"><context><name>' . expCustomTagManifest::LABEL_CONTEXT . '</name>'
            . '<message><source>Box</source><translation>Kasten</translation></message>'
            . '<message><source>Heading</source><translation>Überschrift</translation></message>'
            . '<message><source>A box.</source><translation type="unfinished">Ein Kasten.</translation></message>'
            . '<message><source>A</source><translation>Erstens</translation></message>'
            . '</context><context><name>other</name><message><source>Zeta</source><translation>Nein</translation></message></context></TS>';
        file_put_contents( $directory . '/ger-DE.ts', $ts );
        $registry = expCustomTagRegistry::fromBlocks( self::blocks() );
        $labels = expCustomTagManifest::labelsFromTsFiles( $registry->libraryDefinitions(), array( 'ger-DE' => $directory . '/ger-DE.ts', 'nor-NO' => $directory . '/missing.ts' ) );
        unlink( $directory . '/ger-DE.ts' );
        @rmdir( $directory );
        $this->assertSame( array( 'ger-DE' ), array_keys( $labels ) );
        $this->assertSame( 'Kasten', $labels['ger-DE']['box']['label'] );
        $this->assertSame( 'Überschrift', $labels['ger-DE']['box']['attributes']['title'] );
        $this->assertArrayNotHasKey( 'description', $labels['ger-DE']['box'], 'unfinished translations are not taken' );
        $this->assertSame( 'Erstens', $labels['ger-DE']['zeta']['choices']['kind']['a'] );
        $this->assertArrayNotHasKey( 'label', $labels['ger-DE']['zeta'], 'other contexts are not read' );
        $manifest = self::manifest( $labels )->toArray();
        $this->assertSame( 'Kasten', $manifest['labels']['ger-DE']['box']['label'] );
    }

    /** CM-05 */
    public function testCommittedManifestIsCurrent()
    {
        $file = 'share/customtags/manifest.json';
        $this->assertFileExists( $file );
        $committed = json_decode( file_get_contents( $file ), true );
        $this->assertIsArray( $committed );
        $current = expCustomTagManifest::fromRegistry( expCustomTagRegistry::instance( eZINI::instance( 'content.ini' ) ), ExponentialSDK::version( true, false, false ) )->toArray();
        $this->assertSame( $current['tags'], $committed['tags'],
                           "$file is out of date: run ./console exp:customtag:export --output=$file" );
        $this->assertSame( $current['kernel_version'], $committed['kernel_version'] );
    }

    /** CM-06 */
    public function testExceptionsReader()
    {
        $file = sys_get_temp_dir() . '/expcustomtagparity-' . getmypid() . '.yaml';
        file_put_contents( $file, "# comment\nexceptions:\n    raw_html: 'trusted: no raw HTML on Platform'\n    map: needs the Platform map widget\n" );
        $exceptions = \Exponential\Command\Kernel\Expcustomtagparity::exceptions( $file );
        unlink( $file );
        $this->assertSame( array( 'raw_html' => 'trusted: no raw HTML on Platform', 'map' => 'needs the Platform map widget' ), $exceptions );
    }

    /** An attribute a template reads but its tag does not declare is always empty: no editor can set it. */
    public function testTemplatesReadOnlyDeclaredAttributes()
    {
        $root = dirname( __DIR__, 5 );
        $manifest = json_decode( file_get_contents( $root . '/share/customtags/manifest.json' ), true );
        $declared = array();
        foreach ( $manifest['tags'] as $key => $tag )
        {
            $names = array();
            foreach ( $tag['attributes'] as $id => $attribute )
                $names[] = isset( $attribute['name'] ) ? $attribute['name'] : $id;
            $declared[isset( $tag['name'] ) ? $tag['name'] : $key] = $names;
        }
        $directory = $root . '/design/standard/templates/content/datatype/view/ezxmltags';
        $checked = 0;
        $undeclared = array();
        foreach ( array_merge( glob( $directory . '/*.tpl' ), glob( $directory . '/*/*.tpl' ) ) as $file )
        {
            $name = basename( $file, '.tpl' );
            if ( !isset( $declared[$name] ) )
                continue;
            $checked++;
            preg_match_all( '/\$customtag\.value\.([a-z0-9_]+)/', file_get_contents( $file ), $m );
            foreach ( array_diff( array_unique( $m[1] ), $declared[$name] ) as $attribute )
                $undeclared[] = substr( $file, strlen( $directory ) + 1 ) . ': ' . $attribute;
        }
        $this->assertGreaterThan( 900, $checked );
        $this->assertSame( array(), $undeclared );
    }
}
