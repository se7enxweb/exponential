<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowFindingMessagesTest extends TestCase
{
    private function root(): string
    {
        return dirname( __DIR__, 3 );
    }

    /** @return string[] keys of the translation context in one file */
    private function sources( string $locale ): array
    {
        $xml = simplexml_load_file( $this->root() . '/translations/' . $locale . '/translation.ts' );
        self::assertNotFalse( $xml );
        $keys = array();
        foreach ( $xml->context as $context )
        {
            if ( (string) $context->name !== 'extension/expworkflow' )
                continue;
            foreach ( $context->message as $message )
            {
                if ( $locale !== 'untranslated' )
                    self::assertNotSame( '', trim( (string) $message->translation ), $locale . ': ' . $message->source );
                $keys[] = (string) $message->source;
            }
        }
        return $keys;
    }

    public function testKeyListMatchesTheKeysTheValidatorEmits(): void
    {
        $code = file_get_contents( $this->root() . '/classes/expworkflowvalidator.php' );
        preg_match_all( "/new expWorkflowFinding\([^,]+,[^,]+,\s*'([a-z_]+)'\s*[,)]/", $code, $m ); // not 'invalid_' . $flag
        $emitted = $m[1];
        foreach ( array( 'veto', 'reviewers_may_edit' ) as $flag ) // built as 'invalid_' . $flag
            $emitted[] = 'invalid_' . $flag;
        foreach ( array( 'condition_missing', 'condition_too_many', 'condition_unknown_test', 'condition_test_invalid' ) as $key ) // from expWorkflowCondition::findings()
            $emitted[] = $key;
        $emitted = array_unique( $emitted );
        sort( $emitted );
        $listed = expWorkflowValidator::MESSAGE_KEYS;
        sort( $listed );
        self::assertSame( $emitted, $listed );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testEveryKeyHasAMessage( string $locale ): void
    {
        $have = $this->sources( $locale );
        $want = array_merge( expWorkflowValidator::MESSAGE_KEYS, expWorkflowValidator::ACTION_MESSAGE_KEYS, expWorkflowBindingResolver::MESSAGE_KEYS,
            array( expWorkflowOverview::NEVER_RUNS, expWorkflowOverview::GATE_MISSING, expWorkflowOverview::GATE_TWICE, expWorkflowOverview::DOUBLE_APPROVAL ) );
        self::assertSame( array(), array_values( array_diff( $want, $have ) ), 'missing in ' . $locale ); // other keys: expWorkflowUiTextsTest
    }

    /** D:add-workflow-object-state-trigger/9: the start state findings and the save error have texts. */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testStartStateTextsExist( string $locale ): void
    {
        $have = $this->sources( $locale );
        foreach ( array( 'binding_unknown_state', 'binding_state_own_group', 'binding_state_with_operation' ) as $key )
        {
            self::assertContains( $key, $have, $locale );
            self::assertContains( $key, expWorkflowBindingResolver::MESSAGE_KEYS );
        }
        $xml = simplexml_load_file( $this->root() . '/translations/' . $locale . '/translation.ts' );
        $errors = array();
        foreach ( $xml->context as $context )
        {
            if ( (string) $context->name === 'extension/expworkflow/error' )
            {
                foreach ( $context->message as $message )
                    $errors[(string) $message->source] = trim( (string) $message->translation );
            }
        }
        self::assertArrayHasKey( 'The start state is not valid.', $errors, $locale );
        if ( $locale !== 'untranslated' )
            self::assertNotSame( '', $errors['The start state is not valid.'], $locale );
    }

    public static function locales(): array
    {
        return array( 'untranslated' => array( 'untranslated' ), 'eng-GB' => array( 'eng-GB' ), 'ger-DE' => array( 'ger-DE' ) );
    }

    public function testDocumentationNamesEveryKey(): void
    {
        $doc = file_get_contents( $this->root() . '/doc/index.md' );
        foreach ( array_merge( expWorkflowValidator::MESSAGE_KEYS, expWorkflowValidator::ACTION_MESSAGE_KEYS, expWorkflowBindingResolver::MESSAGE_KEYS ) as $key )
            self::assertStringContainsString( '`' . $key . '`', $doc );
    }

    /** D:add-workflow-review-options/5: the refusals of a reviewer choice have a text in every language. */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testReviewerChoiceRefusalsHaveTexts( string $locale ): void
    {
        $xml = simplexml_load_file( $this->root() . '/translations/' . $locale . '/translation.ts' );
        $have = array();
        foreach ( $xml->context as $context )
        {
            if ( (string) $context->name === 'extension/expworkflow/error' )
            {
                foreach ( $context->message as $message )
                    $have[(string) $message->source] = trim( (string) $message->translation );
            }
        }
        foreach ( array( 'reviewers_too_few', 'reviewers_too_many', 'reviewer_not_allowed' ) as $reason )
        {
            $text = expWorkflowRuntimeActions::errorKey( $reason );
            self::assertNotSame( expWorkflowRuntimeActions::errorKey( 'unknown' ), $text, $reason );
            self::assertArrayHasKey( $text, $have, $locale . ': ' . $reason );
            if ( $locale !== 'untranslated' )
                self::assertNotSame( '', $have[$text], $locale . ': ' . $reason );
        }
    }

    /** D:add-workflow-review-options/7: the vote and comment notification texts exist in every language. */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testNotifyEventTextsExist( string $locale ): void
    {
        $have = $this->sources( $locale );
        self::assertContains( 'notify_event_vote', $have );
        self::assertContains( 'notify_event_comment', $have );
    }

    public function testNotifyEventTextsNameUserTransitionAndCount(): void
    {
        $xml = simplexml_load_file( $this->root() . '/translations/eng-GB/translation.ts' );
        $texts = array();
        foreach ( $xml->context as $context )
        {
            if ( (string) $context->name === 'extension/expworkflow' )
            {
                foreach ( $context->message as $message )
                    $texts[(string) $message->source] = (string) $message->translation;
            }
        }
        foreach ( array( '%user', '%transition', '%votes', '%needed' ) as $placeholder )
            self::assertStringContainsString( $placeholder, $texts['notify_event_vote'] );
        self::assertStringContainsString( '%comment', $texts['notify_event_comment'] );
    }

    /** D:add-workflow-registration-approval/2: the operation refusal lists registering an account. */
    public function testOperationRefusalNamesRegistering(): void
    {
        $needles = array( 'eng-GB' => 'registering an account', 'ger-DE' => 'Registrieren eines Kontos' );
        foreach ( $needles as $locale => $needle )
        {
            $xml = simplexml_load_file( $this->root() . '/translations/' . $locale . '/translation.ts' );
            $found = false;
            foreach ( $xml->context as $context )
            {
                foreach ( $context->message as $message )
                {
                    if ( (string) $message->source === 'binding_operation_invalid' )
                    {
                        $found = true;
                        self::assertStringContainsString( $needle, (string) $message->translation, $locale );
                    }
                }
            }
            self::assertTrue( $found, $locale );
        }
    }
}
