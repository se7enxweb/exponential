<?php
/**
 * The encryption/shop view (Shop encryption, doc/eng-us/guides/encryption): the shop encryption of each shop
 * siteaccess, one switch and its choices (fields, e-mail search, order mails, retention, key), written into the
 * siteaccess's shop.ini.append.php. Saving asks for the user's password again ("verify it's you") unless it was given
 * within the last minutes; switching on or off rewrites the existing orders (in the background with expqueue). Policy
 * encryption/manage. The siteaccess is a view parameter: encryption/shop/(siteaccess)/<name>.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Encryption
{

class Shop extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        $Params = $scope['Params'];
        $http = \eZHTTPTool::instance();
        $isPost = strtoupper( (string)\eZSys::serverVariable( 'REQUEST_METHOD', true ) ) === 'POST';
        $siteaccesses = \expEncryptionShop::siteaccesses();
        $selected = isset( $Params['SiteAccess'] ) && in_array( (string)$Params['SiteAccess'], $siteaccesses, true ) ? (string)$Params['SiteAccess'] : '';
        $messages = array();
        $user = \eZUser::currentUser();
        $fresh = class_exists( 'expAuditReauth' ) && \expAuditReauth::isFresh( $user );

        if ( $isPost && $selected !== '' && $http->hasPostVariable( 'SaveShopEncryptionButton' ) )
        {
            $password = (string)$http->postVariable( 'ConfirmPassword', '' );
            if ( !$fresh && !( class_exists( 'expAuditReauth' ) && \expAuditReauth::confirm( $user, $password, 'encryption/shop: ' . $selected ) ) )
                $messages[] = array( 'kind' => 'bad', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Enter your password to change the shop encryption.' ) );
            else
            {
                $fresh = true;
                $enable = $http->hasPostVariable( 'ShopEncryptionEnabled' );
                $confirmedOff = $http->hasPostVariable( 'ConfirmDisable' );
                $current = \expEncryptionShop::settings( $selected );
                if ( $current['enabled'] && !$enable && !$confirmedOff )
                    $messages[] = array( 'kind' => 'warn', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Switching off decrypts the stored orders of %siteaccess. Tick the confirmation to do it.', null, array( '%siteaccess' => $selected ) ) );
                else
                {
                    try
                    {
                        $result = \expEncryptionShop::saveSettings( $selected, array(
                            'enabled' => $enable,
                            'fields' => $http->hasPostVariable( 'ShopEncryptionFields' ) ? (array)$http->postVariable( 'ShopEncryptionFields' ) : array(),
                            'search' => (string)$http->postVariable( 'ShopEncryptionSearch', 'blind' ),
                            'mail' => (string)$http->postVariable( 'ShopEncryptionMail', 'notice' ),
                            'retention' => (int)$http->postVariable( 'ShopEncryptionRetention', 0 ),
                            'key' => (string)$http->postVariable( 'ShopEncryptionKey', '' ) ) );
                        $messages[] = array( 'kind' => 'ok', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The shop encryption of %siteaccess was saved.', null, array( '%siteaccess' => $selected ) ) );
                        if ( $result['before']['enabled'] !== $result['after']['enabled'] )
                        {
                            $scheduled = \expEncryptionShop::schedule( $selected );
                            if ( $scheduled['queued'] )
                                $messages[] = array( 'kind' => 'ok', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The existing orders are rewritten in the background (Setup > Job queue).' ) );
                            elseif ( isset( $scheduled['pending'] ) )
                                $messages[] = array( 'kind' => 'warn', 'text' => \ezpI18n::tr( 'design/admin/encryption', '%count orders wait: ./console exp:encryption:shop:reencrypt --shop=%siteaccess --apply', null,
                                                                                                array( '%count' => $scheduled['pending'], '%siteaccess' => $selected ) ) );
                            else
                                $messages[] = array( 'kind' => 'ok', 'text' => \ezpI18n::tr( 'design/admin/encryption', '%count orders were rewritten.', null, array( '%count' => $scheduled['report']['changed'] ) ) );
                        }
                    }
                    catch ( \Throwable $e )
                    {
                        $messages[] = array( 'kind' => 'bad', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The settings could not be written: %reason', null, array( '%reason' => $e->getMessage() ) ) );
                    }
                }
            }
            unset( $password );
        }

        $rows = array();
        foreach ( $siteaccesses as $siteaccess )
            $rows[] = array( 'name' => $siteaccess, 'settings' => \expEncryptionShop::settings( $siteaccess ) );
        $keys = array();
        foreach ( \expEncryption::instance()->keyStore()->installed() ? \expEncryption::instance()->keyStore()->all() : array() as $key )
        {
            if ( $key->kind === \expEncryptionKey::KIND_SECRET && $key->isActive() )
                $keys[] = $key->describe();
        }
        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'rows', $rows );
        $tpl->setVariable( 'selected', $selected );
        $tpl->setVariable( 'settings', $selected !== '' ? \expEncryptionShop::settings( $selected ) : array() );
        $tpl->setVariable( 'fields', array_keys( \expEncryptionShop::FIELDS ) );
        $tpl->setVariable( 'field_columns', \expEncryptionShop::FIELDS );
        $tpl->setVariable( 'keys', $keys );
        $tpl->setVariable( 'messages', $messages );
        $tpl->setVariable( 'needs_password', !$fresh );
        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:encryption/shop.tpl' );
        $Result['path'] = array( array( 'url' => 'setup/menu', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Setup' ) ),
                                 array( 'url' => 'encryption/setup', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Encryption' ) ),
                                 array( 'url' => false, 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Shop encryption' ) ) );
        return $Result;
    }
}

}
?>
