<?php
/**
 * The set sites (doc/eng-us/headless/multi-site.md): valid descriptors, which siteaccesses a requester sees, and an
 * allowlist that can never open a database, mail or secret setting.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiSiteOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiSiteOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $ids = array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'sites.' ) === 0; } ) );
        $this->assertSame( array( 'sites.config', 'sites.list', 'sites.site' ), $ids );
        $this->assertContains( 'expApiSiteOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'sites', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertSame( array(), expApiSiteOperations::listSetting( 'PublicSiteAccessList' ), 'no public siteaccess by default' );
    }

    public function testWhichSiteaccessesARequesterSees()
    {
        $available = array( 'eng', 'ger', 'admin' );
        $this->assertSame( array( 'eng' ), expApiSiteOperations::visibleNames( $available, array(), 'eng', false ), 'only the one it reached' );
        $this->assertSame( array( 'eng', 'ger' ), expApiSiteOperations::visibleNames( $available, array( 'ger' ), 'eng', false ) );
        $this->assertSame( $available, expApiSiteOperations::visibleNames( $available, array(), 'eng', true ) );
        $this->assertSame( array( 'other', 'ger' ), expApiSiteOperations::visibleNames( $available, array( 'ger' ), 'other', false ), 'the current one first even when not listed' );
    }

    public function testTheAllowlistNeverOpensSecrets()
    {
        $allowed = expApiSiteOperations::allowed( array(
            'site.ini/SiteSettings/SiteName',
            'site.ini/DatabaseSettings/Password',
            'site.ini/DatabaseSettings/Database',
            'site.ini/MailSettings/TransportPassword',
            'site.ini/MailSettings/AdminEmail',
            'expai.ini/Provider_anthropic/ApiKey',
            'rest.ini/ApiKeySettings/Salt',
            'graphql.ini/GraphQLWebhook_front/Secret',
            'site.ini/SiteSettings/SiteURL',
            '../etc/passwd/x/y',
            'site.ini/Bad Group/Key',
        ) );
        $this->assertSame( array( array( 'site.ini', 'SiteSettings', 'SiteName' ), array( 'site.ini', 'SiteSettings', 'SiteURL' ) ), $allowed );
        foreach ( expApiSiteOperations::allowed( expApiSiteOperations::listSetting( 'ExposedSettingList' ) ) as $entry )
            $this->assertDoesNotMatchRegularExpression( expApiSiteOperations::DENIED, implode( '/', $entry ) );
        $this->assertCount( count( expApiSiteOperations::listSetting( 'ExposedSettingList' ) ), expApiSiteOperations::allowed( expApiSiteOperations::listSetting( 'ExposedSettingList' ) ),
                            'every shipped entry is allowed' );
    }
}

?>
