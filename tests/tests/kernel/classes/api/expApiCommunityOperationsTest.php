<?php
/**
 * The set community (expApiCommunityOperations, doc/eng-us/headless/community.md) without a database: the set is valid
 * and off by default with its policies, the stars of reviews, and the values a comment takes (text fields of the class
 * only, booleans, rich text as escaped paragraphs).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiCommunityOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheSetIsValidAndOff()
    {
        $this->assertNotContains( 'community', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiCommunityOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiCommunityOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $policies = array();
        foreach ( $catalogue->operations() as $operation )
            $policies[$operation['id']] = $operation['policy'];
        $this->assertSame( 'public', $policies['community.comments.list'] );
        $this->assertSame( array( 'content', 'create' ), $policies['community.comments.add'] );
        $this->assertSame( array( 'content', 'hide' ), $policies['community.comments.moderate'] );
        $this->assertSame( 'public', $policies['community.polls.results'] );
    }

    public function testStars()
    {
        $summary = expApiCommunityOperations::stars( array( array( 'fields' => array( 'rating' => '5' ) ), array( 'fields' => array( 'rating' => '4' ) ),
                                                            array( 'fields' => array( 'rating' => '9' ) ), array( 'fields' => array() ) ) );
        $this->assertSame( array( 'average' => 4.5, 'count' => 2, 'stars' => array( 0, 0, 0, 1, 1 ) ), $summary );
        $this->assertNull( expApiCommunityOperations::stars( array() )['average'] );
    }

    public function testValues()
    {
        $types = array( 'subject' => 'ezstring', 'message' => 'ezxmltext', 'notify' => 'ezboolean' );
        list( $values, $errors ) = expApiCommunityOperations::values( array( 'subject' => ' Hi ', 'message' => "One <b>\n\nTwo & three", 'notify' => 'false', 'image' => 'x', 'subject2' => array() ), $types );
        $this->assertSame( 'Hi', $values['subject'] );
        $this->assertSame( '0', $values['notify'] );
        $this->assertStringContainsString( '<paragraph>One &lt;b&gt;</paragraph><paragraph>Two &amp; three</paragraph>', $values['message'] );
        $this->assertSame( array( 'image', 'subject2' ), array_column( $errors, 'field' ) );
    }
}
