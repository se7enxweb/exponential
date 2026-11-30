<?php
/**
 * An override rule without Match conditions is a default match for its source template. With the override cache
 * off (or not writable) handleResource() matches the rules at run time, and a rule without Match had null as its
 * condition list, so PHP 8 stopped on count( null ) with a TypeError and the page failed. The rule's conditions
 * are an empty list now, and the template resolves to the rule's match file.
 *
 * Writes nothing outside a throwaway cache directory.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZTemplateDesignResourceOverrideWithoutMatchTest extends PHPUnit\Framework\TestCase
{
    const SOURCE = 'content/bookmark.tpl';
    const MATCH_FILE = 'tiny_image.tpl';

    private $saved;
    private $dir;

    protected function setUp(): void
    {
        $ini = eZINI::instance( 'site.ini' );
        $this->saved = array(
            'cache' => $ini->hasVariable( 'OverrideSettings', 'Cache' ) ? $ini->variable( 'OverrideSettings', 'Cache' ) : null,
            'cacheDir' => $ini->variable( 'FileSettings', 'CacheDir' ),
            'overrides' => $GLOBALS['eZDesignOverrides'] ?? null,
        );
        $ini->setVariable( 'OverrideSettings', 'Cache', 'disabled' );
        $ini->setVariable( 'FileSettings', 'CacheDir', 'phpunit-override-nomatch-' . getmypid() . '-' . substr( md5( uniqid( '', true ) ), 0, 8 ) );
        $this->dir = eZSys::cacheDirectory();

        $GLOBALS['eZDesignOverrides'] = array(
            'phpunit_no_match' => array( 'Source' => self::SOURCE, 'MatchFile' => self::MATCH_FILE, 'Subdir' => 'templates' ),
        );
        eZTemplateDesignResource::clearInMemoryCache();
    }

    protected function tearDown(): void
    {
        $ini = eZINI::instance( 'site.ini' );
        if ( $this->saved['cache'] === null )
            $ini->removeSetting( 'OverrideSettings', 'Cache' );
        else
            $ini->setVariable( 'OverrideSettings', 'Cache', $this->saved['cache'] );
        $ini->setVariable( 'FileSettings', 'CacheDir', $this->saved['cacheDir'] );
        if ( $this->saved['overrides'] === null )
            unset( $GLOBALS['eZDesignOverrides'] );
        else
            $GLOBALS['eZDesignOverrides'] = $this->saved['overrides'];
        eZTemplateDesignResource::clearInMemoryCache();
        if ( is_dir( $this->dir ) )
            eZDir::recursiveDelete( $this->dir );
    }

    public function testRuleWithoutMatchHasAnEmptyConditionList()
    {
        $overrides = eZTemplateDesignResource::overrideArray();
        $this->assertArrayHasKey( '/' . self::SOURCE, $overrides );
        $rules = array_values( array_filter( $overrides['/' . self::SOURCE]['custom_match'], function ( $rule ) {
            return $rule['override_name'] === 'phpunit_no_match';
        } ) );
        $this->assertCount( 1, $rules );
        $this->assertSame( array(), $rules[0]['conditions'] );
    }

    public function testRuleWithoutMatchResolvesWithTheOverrideCacheOff()
    {
        $resource = new eZTemplateDesignResource();
        $tpl = eZTemplate::factory();
        $resourceData = array( 'template-name' => self::SOURCE );
        $extra = array();
        unset( $GLOBALS['eZOverrideTemplateCacheMap'] );

        $resource->handleResource( $tpl, $resourceData, eZTemplate::RESOURCE_FETCH, $extra );

        $this->assertArrayNotHasKey( 'eZOverrideTemplateCacheMap', $GLOBALS, 'the override cache is off, so the rules are matched at run time' );
        $this->assertArrayHasKey( 'template-filename', $resourceData );
        $this->assertStringEndsWith( '/override/templates/' . self::MATCH_FILE, $resourceData['template-filename'] );
    }
}
