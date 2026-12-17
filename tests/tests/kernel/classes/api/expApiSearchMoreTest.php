<?php
/**
 * The later parts of the set search (doc/eng-us/headless/search.md) without a database: spelling (the engine's spell
 * checker, a no-op with the kernel's engine), similar content (the telling words of a location, weighted by rarity) and
 * the alerts for saved searches (expSearchAlert: settings, records, the per-user rate, what a run does; offered only
 * when switched on; the recipient event never reaches a webhook).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiSearchMoreTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiSearchOperations::$speller = null;
        expApiSearchOperations::$wordFrequency = null;
    }

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiSearchOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function call( $id )
    {
        return new expApiOperationCall( array( 'id' => $id ), new eZUser( array( 'contentobject_id' => 10 ) ), null, true );
    }

    public function testTheNewOperationsNameTheirProblems()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 400 => array( 'bad_request' ), 404 => array( 'not_found' ) ), $catalogue->operation( 'search.similar' )['problems'] );
        $this->assertSame( array( 400 => array( 'bad_request' ) ), $catalogue->operation( 'search.spell' )['problems'] );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'searchSpell', $document['paths']['/search/spell']['get']['operationId'] );
        $this->assertSame( 'searchSimilar', $document['paths']['/search/similar']['get']['operationId'] );
    }

    public function testSpellingIsTheEnginesOrANoOp()
    {
        $catalogue = self::catalogue();
        $schema = $catalogue->resolvable( $catalogue->operation( 'search.spell' )['output'] );
        expApiSearchOperations::$speller = function ( $text ) { return array( 'supported' => true, 'suggestion' => 'cookie policy', 'engine' => 'solr' ); };
        $answer = expApiSearchOperations::spell( array( 'q' => 'cokie policy' ), self::call( 'search.spell' ) );
        $this->assertTrue( $answer['supported'] );
        $this->assertSame( 'solr', $answer['engine'] );
        $this->assertSame( 'cookie policy', $answer['suggestion'] );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $answer, $schema ) );

        expApiSearchOperations::$speller = function ( $text ) { return array( 'supported' => false, 'suggestion' => null ); };
        $answer = expApiSearchOperations::spell( array( 'q' => 'cokie' ), self::call( 'search.spell' ) );
        $this->assertFalse( $answer['supported'] );
        $this->assertNull( $answer['suggestion'], 'the kernel engine has no spell checker: a documented no-op' );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $answer, $schema ) );

        $this->assertNull( expApiSearchOperations::correction( 'Cookie', 'cookie' ), 'the same text is no suggestion' );
        $this->assertNull( expApiSearchOperations::correction( 'x', '  ' ) );
        $this->assertSame( 'cookie', expApiSearchOperations::correction( 'cokie', ' cookie ' ) );
    }

    public function testSimilarTakesTheTellingWords()
    {
        $counts = expApiSearchOperations::wordCounts( array( 'Fit and Healthy: Running' ), array( 'Running every morning keeps you healthy. 2026 was the year of running.' ) );
        $this->assertSame( 5, $counts['running'], 'three for the name, two in the text' );
        $this->assertSame( 4, $counts['healthy'] );
        $this->assertArrayNotHasKey( 'and', $counts, 'short words' );
        $this->assertArrayNotHasKey( 'with', $counts );
        $this->assertArrayNotHasKey( '2026', $counts, 'numbers' );

        // without a word list: by count
        $this->assertSame( array( 'running', 'healthy' ), array_keys( expApiSearchOperations::termWeights( $counts, null, 2 ) ) );
        // with one: a rare word weighs more; a word in no object is dropped
        $frequencies = array( '' => 1000, 'running' => 500, 'healthy' => 5, 'morning' => 0, 'keeps' => 300, 'year' => 400 );
        $weights = expApiSearchOperations::termWeights( $counts, $frequencies, 3 );
        $this->assertSame( 'healthy', array_keys( $weights )[0] );
        $this->assertArrayNotHasKey( 'morning', $weights );
        $this->assertCount( 3, $weights );
    }

    public function testTheTextsOfSimilarRespectTheFieldRules()
    {
        $source = file_get_contents( dirname( __DIR__, 5 ) . '/kernel/classes/api/sets/expapisearchoperations.php' );
        $this->assertMatchesRegularExpression( '/function similar\(.*?self::texts\( \$source, \$call \)/s', $source, 'the words come from the fields the request may be answered' );
        $this->assertMatchesRegularExpression( '/function similar\(.*?->canRead\(\)/s', $source, 'the location is read with the requester\'s rights' );
    }

    public function testAlertSettingsAndRecords()
    {
        $this->assertSame( array( 'enabled' => false, 'interval' => 3600, 'perUser' => 10, 'perDay' => 5 ),
                           expSearchAlert::normaliseSettings( 'disabled', 3600, 10, 5 ) );
        $this->assertSame( array( 'enabled' => true, 'interval' => 60, 'perUser' => 100, 'perDay' => 1 ),
                           expSearchAlert::normaliseSettings( 'Enabled', 5, 500, 0 ) );
        $this->assertFalse( expSearchAlert::settings()['enabled'], 'off by default' );
        $this->assertSame( 'exp.search.alert.7', expSearchAlert::recordName( 7 ) );
        $record = expSearchAlert::newRecord( 14, 1000 );
        $this->assertSame( $record, expSearchAlert::decodeRecord( json_encode( $record ) ) );
        $this->assertNull( expSearchAlert::decodeRecord( '{"since":1}' ) );
        $this->assertNull( expSearchAlert::decodeRecord( 'x' ) );
        $this->assertTrue( expSearchAlert::isDue( $record, 1000, 3600 ), 'never checked' );
        $this->assertFalse( expSearchAlert::isDue( array( 'checked' => 2000 ) + $record, 3000, 3600 ) );
        $this->assertTrue( expSearchAlert::isDue( array( 'checked' => 2000 ) + $record, 5600, 3600 ) );
        $this->assertSame( 2, expSearchAlert::sentToday( array( array( 'sent' => array( 100, 90000 ) ) + $record, array( 'sent' => array( 95000 ) ) + $record ), 100000 ) );
    }

    public function testARunTellsNewHitsWithinTheRate()
    {
        $record = expSearchAlert::newRecord( 14, 1000 );
        $results = array( 'total' => 3, 'hits' => array( array( 'nodeId' => 61, 'published' => gmdate( 'c', 1500 ) ),
                                                         array( 'nodeId' => 60, 'published' => gmdate( 'c', 1200 ) ) ) );
        $run = expSearchAlert::afterRun( $record, $results, 2000, true );
        $this->assertTrue( $run['notify'] );
        $this->assertSame( 3, $run['count'] );
        $this->assertSame( array( 61, 60 ), $run['nodeIds'] );
        $this->assertSame( 1500, $run['record']['since'], 'the next run starts after the newest hit told' );
        $this->assertSame( array( 2000 ), $run['record']['sent'] );

        $limited = expSearchAlert::afterRun( $record, $results, 2000, false );
        $this->assertFalse( $limited['notify'], 'over the rate' );
        $this->assertSame( 1000, $limited['record']['since'], 'the hits wait for a later run' );
        $this->assertSame( 2000, $limited['record']['checked'] );

        $none = expSearchAlert::afterRun( $record, array( 'total' => 0, 'hits' => array() ), 2000, true );
        $this->assertFalse( $none['notify'] );
        $this->assertSame( 1000, $none['record']['since'] );
    }

    public function testAlertsAreOfferedOnlyWhenSwitchedOnAndTheEventIsForItsUser()
    {
        $ids = array_keys( self::catalogue()->operations() );
        $this->assertNotContains( 'search.saved.alert.set', $ids, 'off by default' );
        $kinds = ( new expApiSearchOperations() )->eventKinds();
        $this->assertTrue( $kinds['search.saved.matched']['recipient'], 'a recipient event: never a webhook' );
        $this->assertSame( array( 'savedId' => 'int', 'count' => 'int' ), $kinds['search.saved.matched']['fields'], 'ids and a number, no text' );
        $type = new expSearchAlertNotificationType();
        $this->assertStringNotContainsString( 'name', $type->outwardText( array( 'count' => 2, 'name' => 'secret' ) ) );
        $this->assertStringContainsString( '2', $type->outwardText( array( 'count' => 2 ) ) );
    }
}

?>
