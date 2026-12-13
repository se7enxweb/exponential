<?php
/**
 * File containing the eZRSSExportItemObjectNameTitleTest class.
 *
 * An RSS export item can map the title of its entries to the object's own name
 * (eZRSSExportItem::TITLE_OBJECT_NAME) instead of one class attribute. A class
 * whose name pattern joins several attributes ("<name> <version>") has no single
 * attribute that holds the whole name, so every entry of such a feed carried the
 * same title. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

class eZRSSExportItemObjectNameTitleTest extends PHPUnit\Framework\TestCase
{
    public function testObjectNameMappingGivesTheObjectName()
    {
        $this->assertSame( 'Exponential Basic 2.4.0.10',
                           eZRSSExportItem::objectNameTitle( eZRSSExportItem::TITLE_OBJECT_NAME, 'Exponential Basic 2.4.0.10' ) );
    }

    public function testTrailingSpaceOfAnEmptyNamePatternPartIsRemoved()
    {
        // "<name> <version> <subversion>" without a subversion
        $this->assertSame( 'Exponential Basic 2.4.0.10',
                           eZRSSExportItem::objectNameTitle( eZRSSExportItem::TITLE_OBJECT_NAME, 'Exponential Basic 2.4.0.10 ' ) );
    }

    public function testAttributeMappingIsLeftToTheAttribute()
    {
        $this->assertNull( eZRSSExportItem::objectNameTitle( 'name', 'Exponential Basic 2.4.0.10' ) );
        $this->assertNull( eZRSSExportItem::objectNameTitle( '', 'Exponential Basic 2.4.0.10' ) );
    }

    public function testMappingValueCanNeverBeAClassAttributeIdentifier()
    {
        // eZContentClassAttribute identifiers are lowercase letters, digits and underscores
        $this->assertSame( 0, preg_match( '/^[a-z0-9_]+$/', eZRSSExportItem::TITLE_OBJECT_NAME ) );
    }

    public function testEditTemplatesOfferTheObjectName()
    {
        $root = dirname( __DIR__, 4 );
        foreach ( array( 'admin4', 'admin', 'standard' ) as $design )
        {
            $template = file_get_contents( "$root/design/$design/templates/rss/edit_export.tpl" );
            $this->assertStringContainsString( 'value="' . eZRSSExportItem::TITLE_OBJECT_NAME . '"', $template, $design );
        }
    }

    public function testExportEditAcceptsTheObjectNameMapping()
    {
        $root = dirname( __DIR__, 4 );
        $code = file_get_contents( "$root/kernel/rss/edit_functions.php" );
        $this->assertStringContainsString( '!== eZRSSExportItem::TITLE_OBJECT_NAME', $code );
    }

    public function testAtomFeedIsSentAsAtomMediaType()
    {
        $root = dirname( __DIR__, 4 );
        $code = file_get_contents( "$root/kernel/private/classes/views/rss/feed.php" );
        $this->assertStringContainsString( "header( 'Content-Type: application/atom+xml; charset='", $code );
    }
}
