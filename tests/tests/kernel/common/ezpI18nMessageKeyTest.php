<?php
/**
 * ezpI18n::isMessageKey(): a source written as a message key (lower-case words joined by underscores, as
 * expworkflow writes approval_mail_subject or mail_link_expired) is looked up in eng-GB as well, because its English
 * is in the eng-GB catalogue of the extension; a text is its own English and is not. Before, an eng-GB site, the
 * default locale, showed the key itself (an approval mail without its links, the mail link page with keys for texts).
 * The lookup itself runs in expworkflow's database tests (expWorkflowApprovalMailDeliveryTest, the mail link page).
 * No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

use PHPUnit\Framework\Attributes\DataProvider;

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class ezpI18nMessageKeyTest extends PHPUnit\Framework\TestCase
{
    public static function sources()
    {
        return array(
            'key'                    => array( 'approval_mail_subject', true ),
            'key with digits'        => array( 'step2_of_3', true ),
            'two words'              => array( 'mail_link', true ),
            'one word'               => array( 'remove', false ),
            'text'                   => array( 'Remove selected versions', false ),
            'capital'                => array( 'Approval_mail', false ),
            'placeholder'            => array( 'approval_%name', false ),
            'leading underscore'     => array( '_private_key', false ),
            'trailing underscore'    => array( 'mail_link_', false ),
            'double underscore'      => array( 'mail__link', false ),
            'dotted'                 => array( 'mail.link_title', false ),
            'empty'                  => array( '', false ),
            'not a string'           => array( null, false ),
        );
    }

    #[DataProvider( 'sources' )]
    public function testIsMessageKey( $source, $expected )
    {
        $this->assertSame( $expected, ezpI18n::isMessageKey( $source ) );
    }
}
