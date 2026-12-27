<?php
/**
 * The day an editor enters in a date attribute of a library tag is the day the page shows, whatever the site's time
 * zone. The timestamp a template gets was midnight UTC, which is still the day before west of UTC. No database.
 *
 *  CZ-01  normalize(): the timestamp is in the entered day in zones west and east of UTC, and on a day whose midnight
 *         the change to summer time leaves out
 *  CZ-02  every library tag with a date attribute renders the same in a zone west and in one east of UTC as in UTC
 *  CZ-03  dateline, outdated_notice, date_calendar and elapsed_time show the entered day, month and number of days
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/xmltext/eZXMLTextTestFixtures.php';

class expCustomTagDateZoneTest extends eZXMLTextTestCase
{
    const ROOT = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';
    const WEST = 'America/Los_Angeles';
    const EAST = 'Pacific/Auckland';

    /** @var string */
    private $zone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->zone = date_default_timezone_get();
        expCustomTagRegistry::resetInstances();
        $schema = $GLOBALS['eZXMLSchemaGlobalInstance'];
        foreach ( self::dateTags() as $name => $dates )
        {
            $definition = expCustomTagRegistry::instance()->definition( $name );
            if ( !in_array( $name, $schema->Schema['custom']['tagList'], true ) )
                $schema->Schema['custom']['tagList'][] = $name;
            $schema->Schema['custom']['customAttributes'][$name] = $definition->storableAttributeNames();
            if ( $definition->inline() === true )
                $schema->Schema['custom']['isInline'][$name] = 'true';
        }
    }

    protected function tearDown(): void
    {
        date_default_timezone_set( $this->zone );
        parent::tearDown();
    }

    /** tag => its date attributes */
    private static function dateTags()
    {
        $tags = array();
        foreach ( expCustomTagRegistry::instance()->libraryDefinitions() as $definition )
        {
            foreach ( $definition->attributes() as $name => $attribute )
            {
                if ( $attribute->type === 'date' )
                    $tags[$definition->name()][] = $name;
            }
        }
        return $tags;
    }

    /** A tag with its sample values and the given ones, rendered in a time zone. */
    private function render( $name, array $values, $zone )
    {
        date_default_timezone_set( $zone );
        $definition = expCustomTagRegistry::instance()->definition( $name );
        $attributes = '';
        foreach ( $definition->attributes() as $attributeName => $attribute )
        {
            $value = isset( $values[$attributeName] ) ? $values[$attributeName] : ( $attribute->default !== null ? $attribute->default : '' );
            if ( $value === '' && $attribute->required )
                $value = $attribute->type === 'number' ? (string)max( 1, (float)$attribute->min ) : ( $attribute->type === 'url' ? 'https://www.example.org/' : 'Sample' );
            if ( $value !== '' )
                $attributes .= ' custom:' . $attributeName . '="' . htmlspecialchars( $value, ENT_QUOTES ) . '"';
        }
        $tag = '<custom name="' . $name . '"' . $attributes . '>' . ( $definition->get( 'contains' ) === 'none' ? '' : ( $definition->inline() ? 'Inside' : '<paragraph>Inside</paragraph>' ) ) . '</custom>';
        $body = '<paragraph>' . $tag . '</paragraph>';
        return expCustomTagContext::run( 'web', function () use ( $body ) {
            $handler = new eZXHTMLXMLOutput( self::ROOT . $body . '</section>', false );
            return (string)$handler->outputText();
        } );
    }

    /** CZ-01 */
    public function testTimestampIsInTheEnteredDay()
    {
        $attribute = new expCustomTagAttribute( 'd', array( 'type' => 'date' ) );
        foreach ( array( 'UTC', self::WEST, self::EAST, 'Pacific/Honolulu', 'Europe/Berlin', 'America/Sao_Paulo' ) as $zone )
        {
            date_default_timezone_set( $zone );
            // in Sao Paulo 2018-11-04 began at 01:00
            foreach ( array( '2026-12-26', '2026-01-01', '2024-02-29', '2018-11-04', '1969-07-20' ) as $day )
            {
                $value = $attribute->normalize( $day );
                $this->assertSame( $day, $value['iso'], $zone );
                $this->assertSame( $day, date( 'Y-m-d', $value['timestamp'] ), $zone );
                $this->assertSame( $day, $attribute->canonical( $day ), $zone );
            }
        }
    }

    /** CZ-01: the range of a date does not depend on the zone */
    public function testRangeIsTheSameInEveryZone()
    {
        $attribute = new expCustomTagAttribute( 'd', array( 'type' => 'date', 'min' => gmmktime( 0, 0, 0, 1, 1, 2020 ), 'max' => gmmktime( 0, 0, 0, 12, 31, 2020 ) ) );
        foreach ( array( 'UTC', self::WEST, self::EAST ) as $zone )
        {
            date_default_timezone_set( $zone );
            $this->assertNull( $attribute->validate( '2020-01-01' ), $zone );
            $this->assertNull( $attribute->validate( '2020-12-31' ), $zone );
            $this->assertNotNull( $attribute->validate( '2019-12-31' ), $zone );
            $this->assertNotNull( $attribute->validate( '2021-01-01' ), $zone );
        }
    }

    /** CZ-02 */
    public function testEveryDateTagShowsTheSameInEveryZone()
    {
        $tags = self::dateTags();
        $this->assertGreaterThan( 50, count( $tags ), 'the library tags with a date were read' );
        // their output is a point in time or a number of days until now, which does depend on the zone (CZ-03)
        unset( $tags['rate_counter'], $tags['elapsed_time'] );
        $different = array();
        foreach ( $tags as $name => $dates )
        {
            $values = array_fill_keys( $dates, '2020-03-01' );
            $utc = $this->render( $name, $values, 'UTC' );
            $this->assertStringContainsString( 'data-exp-tag="' . $name . '"', $utc );
            foreach ( array( self::WEST, self::EAST ) as $zone )
            {
                if ( $this->render( $name, $values, $zone ) !== $utc )
                    $different[] = "$name in $zone";
            }
        }
        $this->assertSame( array(), $different );
    }

    /** CZ-03 */
    public function testShownDay()
    {
        foreach ( array( 'UTC', self::WEST, self::EAST ) as $zone )
        {
            date_default_timezone_set( $zone );
            $day = eZLocale::instance()->formatShortDate( mktime( 12, 0, 0, 3, 1, 2020 ) );
            $this->assertStringContainsString( $day, $this->render( 'dateline', array( 'date' => '2020-03-01' ), $zone ), $zone );
            $this->assertStringContainsString( $day, $this->render( 'outdated_notice', array( 'date' => '2020-03-01', 'years' => '1' ), $zone ), $zone );
            $this->assertStringContainsString( date( 'F Y', mktime( 12, 0, 0, 3, 1, 2020 ) ), $this->render( 'date_calendar', array( 'month' => '2020-03-01' ), $zone ), $zone );
            // half a year ago: on the other side of a change to or from summer time
            $start = date( 'Y-m-d', mktime( 12, 0, 0, (int)date( 'n' ), (int)date( 'j' ) - 180, (int)date( 'Y' ) ) );
            $this->assertMatchesRegularExpression( '/>180 /', $this->render( 'elapsed_time', array( 'date' => $start, 'unit_kind' => 'days' ), $zone ), $zone );
        }
    }
}
