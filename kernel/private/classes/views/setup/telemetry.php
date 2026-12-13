<?php
/**
 * Setup > Telemetry: what this installation reports to install.exponential.earth (expSetupTelemetry), exactly and
 * field by field, the last report it sent with its answer, what turns the reports off, and the switch: [SetupSettings]
 * Telemetry=enabled|disabled written to settings/override/site.ini.append.php (an environment variable that turns
 * them off wins and is shown).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Setup
{

class Telemetry extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $module = $Params['Module'];
        $feedback = false;
        $t = function ( $text, array $values = array() ) {
            return \ezpI18n::tr( 'design/admin/setup/telemetry', $text, null, $values );
        };

        if ( $module->isCurrentAction( 'SwitchOn' ) || $module->isCurrentAction( 'SwitchOff' ) )
        {
            $on = $module->isCurrentAction( 'SwitchOn' );
            $ok = self::write( $on ? 'enabled' : 'disabled' );
            $feedback = $ok ? array( true, $on ? $t( 'Reports are on.' ) : $t( 'Reports are off: nothing is sent from this installation.' ) )
                            : array( false, $t( 'The setting could not be written to %file.', array( '%file' => 'settings/override/site.ini.append.php' ) ) );
            \eZDebug::writeNotice( $feedback[1], 'setup/telemetry' );
            if ( $ok )
                \eZINI::resetAllInstances( false );
        }

        $ini = \eZINI::instance();
        $setting = $ini->hasVariable( 'SetupSettings', 'Telemetry' ) ? (string)$ini->variable( 'SetupSettings', 'Telemetry' ) : 'enabled';
        $last = \expSetupTelemetry::lastReport();
        $sample = \expSetupTelemetry::fields( str_repeat( '0', 32 ), array( 'database_info' => array( 'type' => $ini->variable( 'DatabaseSettings', 'DatabaseImplementation' ) ) ),
                                              'new', 'server', array( 'start', 'auto.Welcome', 'auto.Final', 'result.success' ), \expSetupTelemetry::channel( 'cli' ) );

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'feedback', $feedback );
        $tpl->setVariable( 'telemetry', array(
            'enabled' => \expSetupTelemetry::enabled( $ini ),
            'setting' => $setting === 'enabled' ? 'enabled' : 'disabled',
            'env_off' => \expSetupTelemetry::offByEnvironment(),
            'url' => \expSetupTelemetry::url( $ini ),
            'internal' => \expSetupTelemetry::internal(),
            'notice' => \expSetupTelemetry::notice(),
            'sample' => json_encode( $sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
            'last' => $last ? array( 'time' => (int)$last['time'], 'status' => (int)$last['status'],
                                     'json' => json_encode( $last['fields'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) : false,
            'schema' => 'https://install.exponential.earth/schema/telemetry.schema.json',
            'statistics' => 'https://exponential.earth/download/statistics#setup-wizard',
        ) );

        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:setup/telemetry.tpl' );
        $Result['path'] = array( array( 'url' => false, 'text' => \ezpI18n::tr( 'kernel/setup', 'Telemetry' ) ) );
        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }

    /** Writes [SetupSettings] Telemetry to settings/override/site.ini.append.php, as the settings editor does. */
    public static function write( $value )
    {
        try
        {
            $ini = new \eZINI( 'site.ini.append', 'settings/override', null, null, null, true, true );
            $ini->setVariable( 'SetupSettings', 'Telemetry', $value === 'enabled' ? 'enabled' : 'disabled' );
            if ( !$ini->save() )
                return false;
            if ( class_exists( 'expSettingsPage' ) )
                \expSettingsPage::afterWrite( 'saved', 'site.ini', '', array( array( 'block' => 'SetupSettings', 'name' => 'Telemetry',
                                                                                     'path' => 'settings/override/site.ini.append.php' ) ) );
            return true;
        }
        catch ( \Throwable $e )
        {
            return false;
        }
    }
}

}
