<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowWebhookPayloadTest extends TestCase
{
    private function snapshot( bool $share ): array
    {
        $instance = new expWorkflowInstance();
        $instance->uuid = 'u-1';
        $instance->objectId = 100;
        $instance->version = 2;
        $instance->language = 'ger-DE';
        $entry = new expWorkflowHistoryEntry();
        $entry->transition = 'approve';
        $entry->fromStage = 'review';
        $entry->toStage = 'published';
        $entry->firedBy = 'person';
        $entry->userId = 14;
        $entry->note = 'Looks good / ä';
        $entry->created = 1767225600;
        $data = array( 'identifier' => 'news_article' );
        if ( $share )
            $data['share_notes'] = true;
        return expWorkflowWebhookPayload::snapshot( $instance, new expWorkflowDefinition( $data ), 3, $entry );
    }

    public function testBodyHasEverySpecKey(): void
    {
        $body = json_decode( expWorkflowWebhookPayload::body( $this->snapshot( false ), 'job-1' ), true );
        foreach ( array( 'instance', 'definition', 'definition_version', 'transition', 'from', 'to', 'fired_by', 'user_id', 'object_id', 'version', 'language', 'time', 'delivery' ) as $key )
            self::assertArrayHasKey( $key, $body );
        self::assertSame( 'job-1', $body['delivery'] );
        self::assertSame( '2026-01-01T00:00:00+00:00', $body['time'] );
        self::assertSame( 3, $body['definition_version'] );
    }

    public function testCommentNotShared(): void
    {
        $snapshot = $this->snapshot( false );
        self::assertArrayNotHasKey( 'note', $snapshot );
        self::assertArrayNotHasKey( 'note', json_decode( expWorkflowWebhookPayload::body( $snapshot, 'j' ), true ) );
        self::assertSame( '{"n":null}', expWorkflowWebhookPayload::render( '{"n":{{note}}}', $snapshot, 'j' ) );
    }

    public function testSharedNotePresentAndUnescaped(): void
    {
        $snapshot = $this->snapshot( true );
        $body = expWorkflowWebhookPayload::body( $snapshot, 'j' );
        self::assertStringContainsString( '"note":"Looks good / ä"', $body );
        self::assertSame( '{"n":"Looks good / ä"}', expWorkflowWebhookPayload::render( '{"n":{{note}}}', $snapshot, 'j' ) );
    }

    public function testTemplateResultEqualsExpectedJson(): void
    {
        $out = expWorkflowWebhookPayload::render( '{"i":{{instance}},"d":{{definition}},"v":{{definition_version}},"t":{{transition}},"f":{{from}},"to":{{to}},"by":{{fired_by}},"u":{{user_id}},"o":{{object_id}},"ver":{{version}},"l":{{language}},"time":{{time}},"x":{{delivery}}}', $this->snapshot( false ), 'job-1' );
        self::assertSame( '{"i":"u-1","d":"news_article","v":3,"t":"approve","f":"review","to":"published","by":"person","u":14,"o":100,"ver":2,"l":"ger-DE","time":"2026-01-01T00:00:00+00:00","x":"job-1"}', $out );
    }

    public function testCallbacksInBodyAndPlaceholder(): void
    {
        $snapshot = $this->snapshot( false );
        self::assertArrayNotHasKey( 'callbacks', json_decode( expWorkflowWebhookPayload::body( $snapshot, 'j' ), true ) );
        self::assertSame( '{"c":null}', expWorkflowWebhookPayload::render( '{"c":{{callbacks}}}', $snapshot, 'j' ) );

        $snapshot['callbacks'] = array( array( 'transition' => 'delivered', 'url' => 'https://a.example/expworkflow/callback/u-1', 'token' => 't', 'expires_at' => 9 ) );
        $body = json_decode( expWorkflowWebhookPayload::body( $snapshot, 'j' ), true );
        self::assertSame( $snapshot['callbacks'], $body['callbacks'] );
        self::assertSame( '{"c":' . json_encode( $snapshot['callbacks'], JSON_UNESCAPED_SLASHES ) . '}',
            expWorkflowWebhookPayload::render( '{"c":{{callbacks}}}', $snapshot, 'j' ) );
    }
}
