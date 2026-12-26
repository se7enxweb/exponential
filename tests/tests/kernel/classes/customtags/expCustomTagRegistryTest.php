<?php
/**
 * The custom tag registry and its compiled cache (expCustomTagRegistry, expCustomTagCompiler). No database.
 *
 *  CR-01  a tag is a library tag only when its section has a Label; any other tag is compiled as before
 *  CR-02  aliases follow to their tag, never hide a tag the site defines itself, and map attribute names
 *  CR-03  shards: thousands of tags are split so a lookup reads one shard; every tag is found in its shard
 *  CR-04  the compiled cache on disk: written once, read by the next registry without compiling, one shard per lookup
 *  CR-05  enabling: default set, all, none, enabled and disabled lists, class attribute lists; tags that are not
 *         library tags are always offered; hiddenTags() lists only library tags
 *  CR-06  nesting rules (Contains=, AllowedChildren[])
 *  CR-07  structure(): every custom tag of a text, typed, nested, aliases resolved; searchText() only SearchText[]
 *  CR-08  the kernel's content.ini: the three sample tags are library tags, the alias of the starter content, the
 *         existing tags (factbox, quote, strike, sub, sup) are not library tags
 *  CR-09  settings changed in memory (setVariable) are never written to or read from the compiled cache
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagRegistryTestRegistry extends expCustomTagRegistry
{
    public static function writeTo( $directory, array $blocks )
    {
        return static::writeCache( $directory, expCustomTagCompiler::compile( $blocks ) );
    }

    public static function fromDirectory( $directory )
    {
        return new static( include $directory . '/index.php', $directory );
    }
}

class expCustomTagRegistryTest extends PHPUnit\Framework\TestCase
{
    const NS = '<?xml version="1.0" encoding="utf-8"?><section xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';

    private static function blocks( array $settings = array() )
    {
        return array(
            'CustomTagSettings' => $settings + array(
                'AvailableCustomTags' => array( 'factbox', 'box', 'note', 'old_style', 'Alte_Box' ),
                'IsInline' => array( 'note' => 'true' ),
            ),
            'factbox' => array( 'CustomAttributes' => array( 'title' ) ),
            'box' => array( 'Label' => 'Box', 'Family' => 'layout', 'InDefaultSet' => 'true', 'CustomAttributes' => array( 'title', 'open' ),
                            'AttributeType' => array( 'title' => 'text', 'open' => 'boolean' ), 'AttributeRequired' => array( 'title' => 'true' ),
                            'Aliases' => array( 'Kiste', 'Alte_Box' ), 'AttributeAliases' => array( 'Name' => 'title' ),
                            'Contains' => 'block', 'AllowedChildren' => array( 'note' ), 'SearchText' => array( 'title' ) ),
            'note' => array( 'Label' => 'Note', 'CustomAttributes' => array( 'kind' ), 'AttributeType' => array( 'kind' => 'select' ),
                             'AttributeOptions' => array( 'kind' => 'a;b' ), 'Contains' => 'inline' ),
            'old_style' => array(),
            'Alte_Box' => array( 'CustomAttributes' => array( 'x' ) ),
        );
    }

    /** CR-01 */
    public function testLibraryTagsNeedALabel()
    {
        $registry = expCustomTagRegistry::fromBlocks( self::blocks() );
        $this->assertFalse( $registry->definition( 'factbox' )->isLibrary() );
        $this->assertSame( array( 'name' => 'factbox', 'library' => false, 'inline' => false, 'custom_attributes' => array( 'title' ) ),
                           $registry->definition( 'factbox' )->toArray() );
        $this->assertTrue( $registry->definition( 'box' )->isLibrary() );
        $this->assertSame( 'boolean', $registry->definition( 'box' )->attribute( 'open' )->type );
        $this->assertTrue( $registry->definition( 'box' )->attribute( 'title' )->required );
        $this->assertSame( array( 'a', 'b' ), $registry->definition( 'note' )->attribute( 'kind' )->options );
        $this->assertTrue( $registry->definition( 'note' )->inline() );
        $this->assertNull( $registry->definition( 'nothing' ) );
        $this->assertSame( array( 'tags' => 5, 'library' => 2 ), array_intersect_key( $registry->stats(), array( 'tags' => 1, 'library' => 1 ) ) );
    }

    /** CR-02 */
    public function testAliases()
    {
        $registry = expCustomTagRegistry::fromBlocks( self::blocks() );
        $this->assertSame( array( 'Kiste' => 'box' ), $registry->aliases(), 'Alte_Box is defined by the site, so it is not an alias' );
        $this->assertSame( 'box', $registry->canonicalName( 'Kiste' ) );
        $this->assertSame( 'box', $registry->resolve( 'Kiste' )->name() );
        $this->assertSame( 'Alte_Box', $registry->canonicalName( 'Alte_Box' ) );
        $this->assertNull( $registry->canonicalName( 'nothing' ) );
        $box = $registry->definition( 'box' );
        $this->assertSame( array( 'title' => 'T' ), $box->storedValues( array( 'Name' => 'T' ) ) );
        $this->assertSame( array( 'title' => 'new' ), $box->storedValues( array( 'Name' => 'old', 'title' => 'new' ) ) );
        $this->assertContains( 'Name', $box->storableAttributeNames() );
    }

    /** CR-03 */
    public function testShards()
    {
        $blocks = array( 'CustomTagSettings' => array( 'AvailableCustomTags' => array() ) );
        for ( $i = 0; $i < 3000; $i++ )
        {
            $blocks['CustomTagSettings']['AvailableCustomTags'][] = 't' . $i;
            $blocks['t' . $i] = array( 'Label' => 'T' . $i, 'CustomAttributes' => array( 'a' ) );
        }
        $compiled = expCustomTagCompiler::compile( $blocks );
        $this->assertSame( 32, $compiled['index']['shards'] );
        $this->assertLessThanOrEqual( 32, count( $compiled['shards'] ) );
        foreach ( array( 't0', 't1234', 't2999' ) as $name )
            $this->assertArrayHasKey( $name, $compiled['shards'][expCustomTagCompiler::shardOf( $name, 32 )] );
        $this->assertArrayNotHasKey( 'shards', array_diff_key( $compiled['index'], array( 'shards' => 1 ) ) );
        $this->assertArrayNotHasKey( 't0', $compiled['index'], 'the index holds no definitions' );
    }

    /** CR-04 */
    public function testCompiledCacheOnDisk()
    {
        $directory = sys_get_temp_dir() . '/exp-customtags-' . bin2hex( random_bytes( 6 ) );
        $this->assertTrue( expCustomTagRegistryTestRegistry::writeTo( $directory, self::blocks() ) );
        $registry = expCustomTagRegistryTestRegistry::fromDirectory( $directory );
        $this->assertSame( 0, $registry->stats()['shards_loaded'] );
        $this->assertTrue( $registry->definition( 'box' )->isLibrary() );
        $this->assertSame( 1, $registry->stats()['shard_reads'] );
        $registry->definition( 'box' );
        $this->assertSame( 1, $registry->stats()['shard_reads'], 'a definition is read once' );
        $this->assertFalse( $registry->stats()['compiled'] );
        array_map( 'unlink', glob( $directory . '/*.php' ) );
        rmdir( $directory );
    }

    /** CR-05 */
    public function testEnabling()
    {
        $registry = expCustomTagRegistry::fromBlocks( self::blocks() );
        $this->assertSame( array( 'box' ), $registry->offeredLibraryTags() );
        $this->assertTrue( $registry->isOffered( 'factbox', null, false ), 'not a library tag: always offered' );
        $this->assertFalse( $registry->isOffered( 'note', null, false ) );
        $this->assertSame( array( 'note' ), $registry->hiddenTags( array( 'factbox', 'box', 'note', 'old_style' ), null, false ) );

        $all = expCustomTagRegistry::fromBlocks( self::blocks( array( 'LibraryTagSet' => 'all', 'DisabledLibraryTags' => array( 'box' ) ) ) );
        $this->assertSame( array( 'note' ), $all->offeredLibraryTags() );
        $none = expCustomTagRegistry::fromBlocks( self::blocks( array( 'LibraryTagSet' => 'none', 'EnabledLibraryTags' => array( 'note' ) ) ) );
        $this->assertSame( array(), $none->offeredLibraryTags() );
        $this->assertTrue( $none->isOffered( 'factbox', null, false ) );
        $more = expCustomTagRegistry::fromBlocks( self::blocks( array( 'EnabledLibraryTags' => array( 'note', 'factbox', 'missing' ) ) ) );
        $this->assertSame( array( 'box', 'note' ), $more->offeredLibraryTags() );

        $perAttribute = expCustomTagRegistry::fromBlocks( self::blocks( array( 'EnabledLibraryTags' => array( 'note' ),
                                                                               'ClassAttributeLibraryTags' => array( 'article/body' => 'note' ) ) ) );
        $this->assertFalse( $perAttribute->isOffered( 'box', 'article/body', false ) );
        $this->assertTrue( $perAttribute->isOffered( 'note', 'article/body', false ) );
        $this->assertTrue( $perAttribute->isOffered( 'box', 'folder/text', false ) );
        $this->assertFalse( $registry->settings()['role_policy'] );
        $this->assertTrue( expCustomTagRegistry::fromBlocks( self::blocks( array( 'LibraryRolePolicy' => 'enabled' ) ) )->settings()['role_policy'] );
        // a tag that is not trusted may always be stored
        $this->assertTrue( $registry->mayStore( 'box' ) );
        $this->assertTrue( $registry->mayStore( 'factbox' ) );
    }

    /** CR-06 */
    public function testNesting()
    {
        $registry = expCustomTagRegistry::fromBlocks( self::blocks() );
        $box = $registry->definition( 'box' );
        $this->assertTrue( $box->mayContain( 'paragraph', false ) );
        $this->assertTrue( $box->mayContain( 'custom:note', true ) );
        $this->assertFalse( $box->mayContain( 'custom:box', false ) );
        $note = $registry->definition( 'note' );
        $this->assertTrue( $note->mayContain( '#text', true ) );
        $this->assertFalse( $note->mayContain( 'paragraph', false ) );
        $text = new expCustomTagDefinition( array( 'name' => 'x', 'library' => true, 'contains' => 'text' ) );
        $this->assertFalse( $text->mayContain( 'strong', true ) );
        $none = new expCustomTagDefinition( array( 'name' => 'x', 'library' => true, 'contains' => 'none' ) );
        $this->assertFalse( $none->mayContain( '#text', true ) );
    }

    /** CR-07 */
    public function testStructureAndSearchText()
    {
        $registry = expCustomTagRegistry::fromBlocks( self::blocks() );
        $xml = self::NS . '<paragraph>a<custom name="Kiste" custom:Name="Lid &lt;b&gt;" custom:open="yes"><paragraph>in <custom name="note" custom:kind="z">n</custom></paragraph></custom>'
             . '<custom name="factbox" custom:title="F">f</custom></paragraph></section>';
        $structure = $registry->structure( $xml );
        $this->assertCount( 2, $structure );
        $this->assertSame( 'Kiste', $structure[0]['name'] );
        $this->assertSame( 'box', $structure[0]['tag'] );
        $this->assertSame( array( 'type' => 'text', 'value' => 'Lid <b>' ), $structure[0]['attributes']['title'] );
        $this->assertSame( array( 'type' => 'boolean', 'value' => true ), $structure[0]['attributes']['open'] );
        $this->assertSame( 'note', $structure[0]['children'][0]['tag'] );
        $this->assertTrue( $structure[0]['children'][0]['inline'] );
        $this->assertNull( $structure[0]['children'][0]['attributes']['kind']['value'], 'invalid and no default' );
        $this->assertNotEmpty( $structure[0]['children'][0]['errors'] );
        $this->assertFalse( $structure[1]['library'] );
        $this->assertSame( array( 'title' => array( 'type' => 'text', 'value' => 'F' ) ), $structure[1]['attributes'] );
        $this->assertSame( 'Lid', $registry->searchText( $xml ), 'only SearchText[] attributes, as plain text' );
        $this->assertSame( '', $registry->searchText( self::NS . '<paragraph>x</paragraph></section>' ) );
        $this->assertSame( array(), $registry->structure( 'not xml' ) );
    }

    /** CR-09: settings changed in memory never reach the cache other processes read */
    public function testChangedSettingsAreNotCached()
    {
        eZINI::resetInstance( 'content.ini' );
        expCustomTagRegistry::resetInstances();
        $ini = eZINI::instance( 'content.ini' );
        $ini->setVariable( 'CustomTagSettings', 'AvailableCustomTags', array( 'only_in_memory' ) );
        $ini->setVariable( 'only_in_memory', 'CustomAttributes', array( 'x' ) );
        try
        {
            $registry = expCustomTagRegistry::instance( $ini );
            $this->assertNotNull( $registry->definition( 'only_in_memory' ) );
            $this->assertNull( $registry->definition( 'factbox' ) );
        }
        finally
        {
            eZINI::resetInstance( 'content.ini' );
            expCustomTagRegistry::resetInstances();
        }
        $registry = expCustomTagRegistry::instance( eZINI::instance( 'content.ini' ) );
        $this->assertNull( $registry->definition( 'only_in_memory' ) );
        $this->assertNotNull( $registry->definition( 'factbox' ) );
    }

    /** A tag list changed in memory is compiled apart: the files' cache keeps the full list */
    public function testListChangedInMemoryDoesNotReplaceTheFilesCache()
    {
        $ini = eZINI::instance( 'content.ini' );
        $saved = $ini->variable( 'CustomTagSettings', 'AvailableCustomTags' );
        try
        {
            $ini->setVariable( 'CustomTagSettings', 'AvailableCustomTags', array( 'underline' ) );
            expCustomTagRegistry::resetInstances();
            $this->assertNull( expCustomTagRegistry::instance( $ini )->definition( 'factbox' ), 'not listed in memory' );
        }
        finally
        {
            $ini->setVariable( 'CustomTagSettings', 'AvailableCustomTags', $saved );
            expCustomTagRegistry::resetInstances();
        }
        $this->assertNotNull( expCustomTagRegistry::instance( $ini )->definition( 'factbox' ), 'the list of the files again' );
        $this->assertNotNull( expCustomTagRegistry::instance( $ini )->definition( 'callout' ) );
    }

    /** CR-08 */
    public function testKernelSettings()
    {
        expCustomTagRegistry::resetInstances();
        $registry = expCustomTagRegistry::instance( eZINI::instance( 'content.ini' ) );
        foreach ( array( 'factbox', 'quote', 'strike', 'sub', 'sup' ) as $existing )
        {
            $definition = $registry->definition( $existing );
            $this->assertNotNull( $definition, $existing );
            $this->assertFalse( $definition->isLibrary(), $existing . ' is rendered exactly as before' );
        }
        foreach ( array( 'collapsible_section', 'callout', 'video_player' ) as $sample )
        {
            $this->assertTrue( $registry->definition( $sample )->isLibrary(), $sample );
            $this->assertSame( '6.0.15', $registry->definition( $sample )->get( 'since' ) );
            $this->assertContains( $sample, $registry->offeredLibraryTags() );
        }
        $this->assertSame( 'collapsible_section', $registry->aliasTarget( 'Ausklappbarer_Textabschnitt' ) );
        $this->assertSame( 'video', $registry->definition( 'video_player' )->get( 'consent' ) );
        $this->assertSame( 'VideoObject', $registry->definition( 'video_player' )->get( 'schema_type' ) );
        $this->assertSame( array( 'email' ), $registry->definition( 'collapsible_section' )->get( 'outputs' ) );
        $values = expCustomTagRegistry::limitationValues();
        $this->assertContains( 'callout', array_column( $values, 'id' ) );
        $this->assertNotContains( 'factbox', array_column( $values, 'id' ) );
    }
}
