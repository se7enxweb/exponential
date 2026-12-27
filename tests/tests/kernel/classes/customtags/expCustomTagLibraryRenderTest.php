<?php
/**
 * Every library tag of the kernel's settings/content.ini, generated: it compiles, its defaults are valid, and it
 * renders with its defaults and with hostile values in each output it has, with the real templates. No database.
 * Shard with CUSTOMTAG_SHARD=<n>/<count> (for example 1/4) to split a large library over CI jobs, and choose
 * families with CUSTOMTAG_FAMILY=<family>[,<family>...] (empty or "all": every family). The class is in the group
 * customtag-library, which phpunit.xml leaves out of the usual run: the library grows to thousands of tags, so CI
 * runs it in its own workflow (.github/workflows/customtags.yml), sharded. Run it by hand with
 *   php vendor/bin/phpunit --group customtag-library tests/tests/kernel/classes/customtags/expCustomTagLibraryRenderTest.php
 *
 *  CL-01  the definition: Label, Description, Family and Since set; ids and attribute names in the format; defaults
 *         valid for their types; consent and schema keys known
 *  CL-02  web: renders, root element carries data-exp-tag, no hostile value reaches the HTML unescaped
 *  CL-03  e-mail, print and each output of Outputs[]: renders, no script, no style sheet link
 *  CL-04  the preview with sample values (expCustomTagAdmin::sampleValues()): every sample is valid, the tag shows no
 *         error, no empty-data message and no refused address, and nothing outside is read
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group customtag-library
 */

require_once dirname( __DIR__ ) . '/xmltext/eZXMLTextTestFixtures.php';

#[PHPUnit\Framework\Attributes\Group( 'customtag-library' )]
class expCustomTagLibraryRenderTest extends eZXMLTextTestCase
{
    const ROOT = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';
    const HOSTILE = '"><script>alert(1)</script>';

    public static function libraryTags()
    {
        $registry = expCustomTagRegistry::fromBlocks( eZINI::instance( 'content.ini' )->groups() );
        $families = array_filter( array_map( 'trim', explode( ',', strtolower( (string)getenv( 'CUSTOMTAG_FAMILY' ) ) ) ) );
        if ( in_array( 'all', $families, true ) )
            $families = array();
        $names = array();
        foreach ( $registry->libraryDefinitions() as $definition )
        {
            if ( !$families || in_array( (string)$definition->get( 'family' ), $families, true ) )
                $names[] = $definition->name();
        }
        sort( $names );
        $shard = getenv( 'CUSTOMTAG_SHARD' );
        if ( $shard && preg_match( '#^(\d+)/(\d+)$#', $shard, $m ) && (int)$m[2] > 0 )
            $names = array_values( array_filter( $names, function ( $name ) use ( $m ) {
                return crc32( $name ) % (int)$m[2] === (int)$m[1] - 1;
            } ) );
        $data = array();
        foreach ( $names as $name )
            $data[$name] = array( $name );
        return $data;
    }

    protected function setUp(): void
    {
        parent::setUp();
        expCustomTagRegistry::resetInstances();
        $schema = $GLOBALS['eZXMLSchemaGlobalInstance'];
        foreach ( expCustomTagRegistry::instance()->libraryDefinitions() as $definition )
        {
            if ( !in_array( $definition->name(), $schema->Schema['custom']['tagList'], true ) )
                $schema->Schema['custom']['tagList'][] = $definition->name();
            $schema->Schema['custom']['customAttributes'][$definition->name()] = $definition->storableAttributeNames();
            // inline tags render inside their paragraph, as with the installation's IsInline[] settings
            if ( $definition->inline() === true )
                $schema->Schema['custom']['isInline'][$definition->name()] = 'true';
        }
    }

    private static function definition( $name )
    {
        return expCustomTagRegistry::instance()->definition( $name );
    }

    /** A value of each attribute: the default, or a valid one; $hostile puts HOSTILE into every text-like value. */
    public static function tagBody( expCustomTagDefinition $definition, $hostile )
    {
        $attributes = '';
        foreach ( $definition->attributes() as $name => $attribute )
        {
            $value = $attribute->default;
            if ( $value === null || $value === '' )
            {
                switch ( $attribute->type )
                {
                    case 'number': $value = $attribute->min !== null ? (string)$attribute->min : '1'; break;
                    case 'url': $value = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'; break;
                    case 'color': $value = 'accent'; break;
                    case 'node': case 'image': $value = '2'; break;
                    case 'select': $value = $attribute->options ? $attribute->options[0] : ''; break;
                    case 'boolean': $value = 'true'; break;
                    case 'date': $value = '2026-12-26'; break;
                    default: $value = 'Value';
                }
            }
            if ( $hostile )
            {
                if ( in_array( $attribute->type, array( 'text', 'textarea', 'html' ), true ) )
                    $value = self::HOSTILE;
                else if ( $attribute->type === 'url' )
                    $value = 'javascript:alert(1)';
            }
            $attributes .= ' custom:' . $name . '="' . htmlspecialchars( (string)$value, ENT_QUOTES ) . '"';
        }
        $inside = $definition->inline() ? 'inline' : ( in_array( $definition->get( 'contains' ), array( 'none' ), true ) ? '' : '<paragraph>Inside</paragraph>' );
        if ( $definition->get( 'contains' ) === 'text' || $definition->get( 'contains' ) === 'inline' )
            $inside = 'Inside';
        $tag = '<custom name="' . $definition->name() . '"' . $attributes . '>' . $inside . '</custom>';
        return $definition->inline() ? '<paragraph>a ' . $tag . ' b</paragraph>' : '<paragraph>' . $tag . '</paragraph>';
    }

    private function render( $name, $hostile, $context )
    {
        $body = self::tagBody( self::definition( $name ), $hostile );
        return expCustomTagContext::run( $context, function () use ( $body ) {
            $handler = new eZXHTMLXMLOutput( self::ROOT . $body . '</section>', false );
            return (string)$handler->outputText();
        } );
    }

    /**
     * Two families that define the same tag would mix their settings without a word: the INI parser joins sections of
     * one name. Read from the file, because the parsed settings no longer show it.
     */
    public function testNamesAreUnique()
    {
        $sections = $offered = $aliases = array();
        $section = '';
        foreach ( file( 'settings/content.ini', FILE_IGNORE_NEW_LINES ) as $line )
        {
            if ( preg_match( '/^\[([^\]]+)\]\s*$/', $line, $m ) )
            {
                $section = $m[1];
                $sections[] = $section;
            }
            else if ( preg_match( '/^AvailableCustomTags\[\]=(\S+)/', $line, $m ) )
                $offered[] = $m[1];
            else if ( preg_match( '/^Aliases\[\]=(\S+)/', $line, $m ) )
                $aliases[] = array( $m[1], $section );
        }
        $twice = function ( array $names ) {
            return array_keys( array_filter( array_count_values( $names ), function ( $count ) { return $count > 1; } ) );
        };
        $this->assertGreaterThan( 5, count( $offered ), 'the tags of content.ini were read' );
        $this->assertSame( array(), $twice( $sections ), 'sections of settings/content.ini that occur more than once' );
        $this->assertSame( array(), $twice( $offered ), 'AvailableCustomTags[] entries that occur more than once' );
        $this->assertSame( array(), $twice( array_column( $aliases, 0 ) ), 'aliases of more than one tag' );
        $ids = array_merge( $sections, $offered );
        $clashes = array();
        foreach ( $aliases as list( $alias, $tag ) )
        {
            if ( in_array( $alias, $ids, true ) )
                $clashes[] = "$alias (alias of $tag)";
        }
        $this->assertSame( array(), $clashes, 'aliases that are also the id of a tag' );
    }

    /**
     * align and class belong to the <custom> element itself, the compiler leaves them out of a tag's attributes. A
     * library tag that declares one would offer editors nothing and print an empty value.
     */
    public function testNoLibraryTagDeclaresAReservedAttribute()
    {
        $section = '';
        $family = $declared = array();
        foreach ( file( 'settings/content.ini', FILE_IGNORE_NEW_LINES ) as $line )
        {
            if ( preg_match( '/^\[([^\]]+)\]\s*$/', $line, $m ) )
                $section = $m[1];
            else if ( preg_match( '/^Family=\S/', $line ) )
                $family[$section] = true;
            else if ( preg_match( '/^(?:CustomAttributes\[\]=|AttributeType\[)([^\]\s]+)/', $line, $m ) && in_array( $m[1], expCustomTagCompiler::RESERVED_ATTRIBUTES, true ) )
                $declared[$section] = $section . ': ' . $m[1];
        }
        $this->assertGreaterThan( 5, count( $family ), 'the library tags of content.ini were read' );
        $this->assertSame( array(), array_values( array_intersect_key( $declared, $family ) ) );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'libraryTags' )]
    public function testDefinition( $name )
    {
        $this->assertMatchesRegularExpression( '/^[a-z][a-z0-9_]{1,63}$/', $name );
        $definition = self::definition( $name );
        foreach ( array( 'label', 'description', 'family', 'since' ) as $key )
            $this->assertNotSame( '', (string)$definition->get( $key ), "$name: $key" );
        foreach ( $definition->attributes() as $attributeName => $attribute )
        {
            $this->assertMatchesRegularExpression( '/^[a-z][a-z0-9_]{0,63}$/', $attributeName, "$name: attribute name" );
            if ( $attribute->default !== null )
                $this->assertNull( $attribute->validate( $attribute->default ), "$name: the default of $attributeName" );
        }
        if ( $definition->get( 'consent' ) !== '' )
            $this->assertNotNull( expCustomTagConsent::handlerClass( $definition->get( 'consent' ) ), "$name: consent kind" );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'libraryTags' )]
    public function testWeb( $name )
    {
        $html = $this->render( $name, false, 'web' );
        $this->assertStringContainsString( 'data-exp-tag="' . $name . '"', $html, "$name: root element" );
        $hostile = $this->render( $name, true, 'web' );
        $this->assertStringNotContainsString( '<script>alert(1)', $hostile, "$name: unescaped value" );
        $this->assertStringNotContainsString( 'href="javascript:', $hostile, "$name: unsafe address" );
        $this->assertStringNotContainsString( 'style="', $hostile, "$name: inline style" );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'libraryTags' )]
    public function testPreviewSample( $name )
    {
        $definition = self::definition( $name );
        $sample = expCustomTagAdmin::sampleValues( $definition );
        $this->assertSame( array(), $sample['errors'], $name );
        foreach ( $definition->attributes() as $attributeName => $attribute )
            $this->assertNull( $attribute->validate( $sample['values'][$attributeName] ), "$name: the sample of $attributeName" );

        // the module repositories, as index.php sets them, so that fetch( 'customtag', ... ) finds its definitions
        $pathList = isset( $GLOBALS['eZModuleGlobalPathList'] ) ? $GLOBALS['eZModuleGlobalPathList'] : null;
        $reads = array();
        eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        unset( $GLOBALS['eZGlobalModuleFunctionList']['customtag'] );
        expCustomTagDataSource::$reader = function ( $url ) use ( &$reads ) {
            $reads[] = $url;
            return false;
        };
        try
        {
            $html = expCustomTagAdmin::render( expCustomTagAdmin::sampleXml( $definition, $sample['values'] ) );
        }
        finally
        {
            expCustomTagDataSource::$reader = null;
            unset( $GLOBALS['eZGlobalModuleFunctionList']['customtag'] );
            if ( $pathList === null )
                unset( $GLOBALS['eZModuleGlobalPathList'] );
            else
                eZModule::setGlobalPathList( $pathList );
        }
        $this->assertSame( array(), $reads, "$name: an address was read for a sample" );
        $this->assertStringContainsString( 'data-exp-tag="' . $name . '"', $html, "$name: root element" );
        $this->assertDoesNotMatchRegularExpression( '/class="[^"]*__(?:empty|error|missing|unavailable)[ "]/', $html, "$name: a message instead of the tag" );
        $this->assertStringNotContainsString( 'cannot be shown', $html, $name );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'libraryTags' )]
    public function testOtherOutputs( $name )
    {
        $definition = self::definition( $name );
        $contexts = array_unique( array_merge( array( 'email', 'print' ), $definition->get( 'outputs' ) ) );
        foreach ( $contexts as $context )
        {
            foreach ( array( false, true ) as $hostile )
            {
                $html = $this->render( $name, $hostile, $context );
                $this->assertStringNotContainsString( '<script', $html, "$name in $context: script" );
                $this->assertStringNotContainsString( '<link', $html, "$name in $context: style sheet link" );
                $this->assertStringNotContainsString( '<iframe', $html, "$name in $context: frame" );
            }
        }
    }
}
