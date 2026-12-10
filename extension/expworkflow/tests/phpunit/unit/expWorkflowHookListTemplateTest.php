<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The webhook list words a held-back last attempt by its outcome instead of "no answer".
 * D:fix-workflow-security-hardening/6
 */

use PHPUnit\Framework\TestCase;

class expWorkflowHookListTemplateTest extends TestCase
{
    public function testOffAndSuppressedLastAttemptsAreTranslatedSentences(): void
    {
        $tpl = (string) file_get_contents( dirname( __DIR__, 3 ) . '/design/admin4/templates/expworkflow/hooks/list.tpl' );
        $this->assertStringContainsString( "{if \$row.last.outcome|eq( 'off' )}{'Not sent: outward delivery is switched off.'|i18n( 'extension/expworkflow' )}", $tpl );
        $this->assertStringContainsString( "{elseif \$row.last.outcome|eq( 'suppressed' )}{'Not sent: suppressed (%reason).'|i18n( 'extension/expworkflow',, hash( '%reason', \$row.last.responseExcerpt|extract( 14 ) ) )|wash}", $tpl );
        $this->assertStringContainsString( "{elseif \$row.last.statusCode}{\$row.last.statusCode|int}{else}{'no answer'|i18n( 'extension/expworkflow' )}{/if}", $tpl );
    }

    public function testListReusesTheLogStringsWithoutNewOnes(): void
    {
        $tpl = (string) file_get_contents( dirname( __DIR__, 3 ) . '/design/admin4/templates/expworkflow/hooks/list.tpl' );
        $ts = (string) file_get_contents( dirname( __DIR__, 3 ) . '/translations/ger-DE/translation.ts' );
        foreach ( array( 'Not sent: outward delivery is switched off.', 'Not sent: suppressed (%reason).' ) as $source )
        {
            $this->assertStringContainsString( "'" . $source . "'", $tpl );
            $this->assertStringContainsString( '<source>' . $source . '</source>', $ts );
        }
    }
}
