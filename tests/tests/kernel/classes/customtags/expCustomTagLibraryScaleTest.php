<?php
/**
 * The performance smoke test of the custom tag library at its planned size: 45,000 synthetic library tag sections
 * (each with a label, a description, a family and four typed attributes), compiled, written as the cache and read
 * back the way a page view reads it. It guards the design (a request reads the index and only the shards of the
 * tags it uses), not the exact speed of a machine: the budgets are several times the times measured on a quiet
 * server (doc/eng-us/features/6.0/custom-tag-library.md, "Performance"), so a slow CI runner passes and a change that
 * makes a step grow with the library fails.
 *
 * In the group customtag-scale, which phpunit.xml leaves out of the usual run; CI runs it in
 * .github/workflows/customtags.yml with memory_limit=2G. CUSTOMTAG_SCALE_TAGS changes the count (for a quick run),
 * CUSTOMTAG_SCALE_INI=1 also writes the sections as a content.ini and parses it with eZINI (the first request
 * after a settings change; about 25 MB and 1 GB of memory at 45,000 tags). Each step's time and memory go to
 * CUSTOMTAG_SCALE_REPORT (a JSON file) when it is set.
 *
 *   php -d memory_limit=2G vendor/bin/phpunit --group customtag-scale tests/tests/kernel/classes/customtags/expCustomTagLibraryScaleTest.php
 *
 *  CS-01  compile: every tag compiled, 512 shards, within the time and memory budget
 *  CS-02  cache: index and every shard written, the index small, no shard much larger than the average
 *  CS-03  page view: a fresh registry resolves 100 tags (and an alias) reading at most one shard per tag, and
 *         never every shard; the offered set comes from the index alone
 *  CS-04  settings: the synthetic content.ini parses with eZINI within the budget (CUSTOMTAG_SCALE_INI=1)
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group customtag-scale
 */

class expCustomTagLibraryScaleTestRegistry extends expCustomTagRegistry
{
    public static function write( $directory, array $compiled )
    {
        return static::writeCache( $directory, $compiled );
    }

    public static function fromDirectory( $directory )
    {
        return new static( include $directory . '/index.php', $directory );
    }
}

#[PHPUnit\Framework\Attributes\Group( 'customtag-scale' )]
class expCustomTagLibraryScaleTest extends PHPUnit\Framework\TestCase
{
    /** Budgets in seconds and bytes; each is several times what a quiet server measures */
    const BUDGET_COMPILE = 30.0;
    const BUDGET_WRITE = 30.0;
    const BUDGET_LOOKUPS = 5.0;
    const BUDGET_INI = 40.0;
    const BUDGET_COMPILE_MEMORY = 1024 * 1024 * 1024;
    const BUDGET_INDEX_BYTES = 1024 * 1024;
    const BUDGET_SHARD_BYTES = 1024 * 1024;

    const FAMILIES = array( 'layout', 'text', 'media', 'data', 'content', 'commerce', 'marketing', 'navigation', 'social', 'form' );

    /** @var array step => figures, written to CUSTOMTAG_SCALE_REPORT */
    private static $report = array();

    private static function tagCount()
    {
        $count = (int)getenv( 'CUSTOMTAG_SCALE_TAGS' );
        return $count > 0 ? $count : 45000;
    }

    private static function tagName( $n )
    {
        return 'scale_tag_' . $n;
    }

    /** The synthetic settings: [CustomTagSettings] and one section per tag, as eZINI::groups() gives them */
    private static function blocks( $count )
    {
        $names = array();
        $blocks = array();
        for ( $n = 0; $n < $count; $n++ )
        {
            $name = self::tagName( $n );
            $names[] = $name;
            $blocks[$name] = array(
                'Label' => 'Scale tag ' . $n,
                'Description' => 'A synthetic tag of the performance smoke test, number ' . $n . '.',
                'Family' => self::FAMILIES[$n % count( self::FAMILIES )],
                'Since' => '6.0.15',
                'InDefaultSet' => $n % 50 === 0 ? 'true' : 'false',
                'CustomAttributes' => array( 'title', 'url', 'size', 'variant' ),
                'AttributeType' => array( 'title' => 'text', 'url' => 'url', 'size' => 'number', 'variant' => 'select' ),
                'AttributeMax' => array( 'title' => '120', 'size' => '12' ),
                'AttributeMin' => array( 'size' => '1' ),
                'AttributeOptions' => array( 'variant' => 'info;tip;warning' ),
                'AttributeDefault' => array( 'variant' => 'info' ),
                'AttributeLabel' => array( 'title' => 'Title', 'url' => 'Address', 'size' => 'Size', 'variant' => 'Kind' ),
                'Aliases' => $n % 100 === 0 ? array( 'scale_alias_' . $n ) : array(),
                'Contains' => 'block',
                'SearchText' => array( 'title' ),
            );
        }
        return array( 'CustomTagSettings' => array( 'AvailableCustomTags' => $names, 'LibraryTagSet' => 'default' ) ) + $blocks;
    }

    private static function directory()
    {
        return dirname( __DIR__, 5 ) . '/var/tmp/customtag-scale-' . getmypid() . '-' . bin2hex( random_bytes( 4 ) );
    }

    private static function removeDirectory( $directory )
    {
        foreach ( (array)glob( $directory . '/*' ) as $file )
            is_dir( $file ) ? self::removeDirectory( $file ) : unlink( $file );
        if ( is_dir( $directory ) )
            rmdir( $directory );
    }

    public static function tearDownAfterClass(): void
    {
        $file = (string)getenv( 'CUSTOMTAG_SCALE_REPORT' );
        if ( $file !== '' && self::$report )
            file_put_contents( $file, json_encode( self::$report, JSON_PRETTY_PRINT ) . "\n" );
    }

    /** CS-01 to CS-03 */
    public function testCompileCacheAndPageView()
    {
        $count = self::tagCount();
        $blocks = self::blocks( $count );
        gc_collect_cycles();
        $memoryBefore = memory_get_usage();
        if ( function_exists( 'memory_reset_peak_usage' ) )
            memory_reset_peak_usage();

        $start = microtime( true );
        $compiled = expCustomTagCompiler::compile( $blocks );
        $compileTime = microtime( true ) - $start;
        $compileMemory = memory_get_peak_usage() - $memoryBefore;
        unset( $blocks );
        self::$report['compile'] = array( 'tags' => $count, 'seconds' => round( $compileTime, 3 ), 'peak_bytes' => $compileMemory, 'shards' => $compiled['index']['shards'] );

        $this->assertSame( $count, $compiled['index']['tag_count'] );
        $this->assertSame( $count, $compiled['index']['library_count'] );
        if ( $count === 45000 )
            $this->assertSame( 512, $compiled['index']['shards'], '45,000 tags at 128 per shard: 512 shards' );
        $this->assertLessThan( self::BUDGET_COMPILE, $compileTime, sprintf( 'compiling %d tags took %.1f s', $count, $compileTime ) );
        $this->assertLessThan( self::BUDGET_COMPILE_MEMORY, $compileMemory, sprintf( 'compiling %d tags took %d MB', $count, $compileMemory >> 20 ) );

        $directory = self::directory();
        try
        {
            $start = microtime( true );
            $this->assertTrue( expCustomTagLibraryScaleTestRegistry::write( $directory, $compiled ) );
            $writeTime = microtime( true ) - $start;
            $shardCount = $compiled['index']['shards'];
            unset( $compiled );
            $indexBytes = filesize( $directory . '/index.php' );
            $shardBytes = array();
            for ( $n = 0; $n < $shardCount; $n++ )
            {
                $this->assertFileExists( $directory . '/shard-' . $n . '.php' );
                $shardBytes[] = filesize( $directory . '/shard-' . $n . '.php' );
            }
            $average = array_sum( $shardBytes ) / count( $shardBytes );
            self::$report['cache'] = array( 'seconds' => round( $writeTime, 3 ), 'index_bytes' => $indexBytes, 'shard_bytes_max' => max( $shardBytes ), 'shard_bytes_average' => (int)$average );
            $this->assertLessThan( self::BUDGET_WRITE, $writeTime, sprintf( 'writing the cache took %.1f s', $writeTime ) );
            $this->assertLessThan( self::BUDGET_INDEX_BYTES, $indexBytes, 'the index holds no definitions' );
            $this->assertLessThan( self::BUDGET_SHARD_BYTES, max( $shardBytes ) );
            if ( $shardCount > 1 )
                $this->assertLessThan( 3 * $average, max( $shardBytes ), 'the tags spread over the shards' );

            // a page view: a fresh registry, the tags of one page
            $start = microtime( true );
            $registry = expCustomTagLibraryScaleTestRegistry::fromDirectory( $directory );
            $offered = $registry->offeredLibraryTags();
            $this->assertSame( 0, $registry->stats()['shard_reads'], 'the offered set comes from the index' );
            $this->assertCount( (int)ceil( $count / 50 ), $offered );
            mt_srand( 4500 );
            $lookups = min( 100, $count );
            for ( $i = 0; $i < $lookups; $i++ )
            {
                $name = self::tagName( mt_rand( 0, $count - 1 ) );
                $definition = $registry->definition( $name );
                $this->assertNotNull( $definition, $name );
                $this->assertTrue( $definition->isLibrary() );
                $this->assertCount( 4, $definition->attributes() );
            }
            if ( $count > 100 )
                $this->assertSame( 'scale_tag_100', $registry->canonicalName( 'scale_alias_100' ) );
            $lookupTime = microtime( true ) - $start;
            $reads = $registry->stats()['shard_reads'];
            self::$report['page_view'] = array( 'lookups' => $lookups, 'seconds' => round( $lookupTime, 3 ), 'shard_reads' => $reads );
            $this->assertLessThanOrEqual( $lookups + 1, $reads, 'at most one shard per tag' );
            if ( $shardCount > 2 * ( $lookups + 1 ) )
                $this->assertLessThan( $shardCount, $reads, 'a page view never reads every shard' );
            $this->assertLessThan( self::BUDGET_LOOKUPS, $lookupTime, sprintf( '%d lookups took %.2f s', $lookups, $lookupTime ) );
        }
        finally
        {
            self::removeDirectory( $directory );
        }
    }

    /** CS-04 */
    public function testSettingsParse()
    {
        if ( getenv( 'CUSTOMTAG_SCALE_INI' ) !== '1' )
            $this->markTestSkipped( 'CUSTOMTAG_SCALE_INI is not 1' );
        $count = self::tagCount();
        $directory = self::directory();
        mkdir( $directory, 0777, true );
        try
        {
            $handle = fopen( $directory . '/content.ini', 'w' );
            fwrite( $handle, "[CustomTagSettings]\nAvailableCustomTags[]\n" );
            for ( $n = 0; $n < $count; $n++ )
                fwrite( $handle, 'AvailableCustomTags[]=' . self::tagName( $n ) . "\n" );
            foreach ( self::blocks( $count ) as $section => $values )
            {
                if ( $section === 'CustomTagSettings' )
                    continue;
                fwrite( $handle, "\n[" . $section . "]\n" );
                foreach ( $values as $key => $value )
                {
                    if ( !is_array( $value ) )
                    {
                        fwrite( $handle, $key . '=' . $value . "\n" );
                        continue;
                    }
                    fwrite( $handle, $key . "[]\n" );
                    foreach ( $value as $k => $v )
                        fwrite( $handle, $key . ( is_int( $k ) ? '[]' : '[' . $k . ']' ) . '=' . $v . "\n" );
                }
            }
            fclose( $handle );
            $bytes = filesize( $directory . '/content.ini' );

            gc_collect_cycles();
            $memoryBefore = memory_get_usage();
            if ( function_exists( 'memory_reset_peak_usage' ) )
                memory_reset_peak_usage();
            $start = microtime( true );
            // the file itself, no INI cache and no overrides: what the first request after a change parses
            $ini = new eZINI( 'content.ini', 'settings', null, false, false, true, false, false );
            $ini->parse( array( $directory . '/content.ini' ), $directory . '/content.ini' );
            $time = microtime( true ) - $start;
            $memory = memory_get_peak_usage() - $memoryBefore;
            self::$report['settings'] = array( 'bytes' => $bytes, 'seconds' => round( $time, 3 ), 'peak_bytes' => $memory );

            $this->assertTrue( $ini->hasGroup( self::tagName( $count - 1 ) ) );
            $this->assertCount( $count, $ini->variable( 'CustomTagSettings', 'AvailableCustomTags' ) );
            $this->assertLessThan( self::BUDGET_INI, $time, sprintf( 'parsing %d MB of settings took %.1f s', $bytes >> 20, $time ) );
            $compiled = expCustomTagCompiler::compile( $ini->groups() );
            $this->assertSame( $count, $compiled['index']['library_count'], 'the parsed settings compile to the same library' );
        }
        finally
        {
            self::removeDirectory( $directory );
        }
    }
}
