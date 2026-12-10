<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The delivery log words undelivered rows by their outcome, translated, instead of the stored English excerpt.
 * D:fix-workflow-editor-usability/11
 */

use PHPUnit\Framework\TestCase;

class expWorkflowDeliveryLogTemplateTest extends TestCase
{
    public function testOffAndSuppressedRowsAreTranslatedSentences(): void
    {
        $tpl = (string) file_get_contents( dirname( __DIR__, 3 ) . '/design/admin4/templates/expworkflow/hooks/log.tpl' );
        $this->assertStringContainsString( "{if \$delivery.outcome|eq( 'off' )}{'Not sent: outward delivery is switched off.'|i18n( 'extension/expworkflow' )}", $tpl );
        $this->assertStringContainsString( "{elseif \$delivery.outcome|eq( 'suppressed' )}{'Not sent: suppressed (%reason).'|i18n( 'extension/expworkflow',, hash( '%reason',", $tpl );
        $this->assertStringContainsString( '<code>{$delivery.responseExcerpt|wash}</code>', $tpl );
    }
}
