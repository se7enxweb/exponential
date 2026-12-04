<?php
/**
 * @description Show which channels each notification type goes to in one siteaccess, and whether each channel is available
 * @alias exp:usernotification:subscriptions
 *
 * File containing the exp:usernotification:subscriptions command.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Usernotificationsubscriptions extends \Exponential\Runnable\Command
{
    public function run()
    {
        $cli = $this->cli();
        $this->script(
            array(
                'description' => "User notification subscriptions\n" .
                                 "Each notification type with the channels it goes to in the siteaccess given with -s,\n" .
                                 "as that siteaccess resolves them (overrides included), whether each channel is\n" .
                                 "available, the outward switch and the registered guards. Nothing is changed, no\n" .
                                 "other siteaccess is looked at, and no transport address or secret is shown.\n" .
                                 "\n" .
                                 "./console exp:usernotification:subscriptions -s <siteaccess>\n" .
                                 "./console exp:usernotification:subscriptions -s <siteaccess> --json",
                'use-session'    => false,
                'use-modules'    => true,
                'use-extensions' => true
            )
        );
        $options = $this->startup( '[json]', '', array( 'json' => 'One JSON object instead of the text' ) );
        $access = $this->script()->usedSiteAccess();
        $report = self::report( is_string( $access ) ? $access : '' );
        if ( !empty( $options['json'] ) )
            $cli->output( json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        else
        {
            foreach ( self::lines( $report ) as $line )
                $cli->output( $line );
        }
        $this->shutdown( 0 );
    }

    /**
     * Resolves everything from the INI and the registries as the current process sees them.
     *
     * @param string $siteaccess
     * @return array siteaccess, note, types (identifier => channels, skipped, written), default (the same for a
     *               type without a line), channels (name => available, reason, outward), outward (enabled, guards)
     */
    public static function report( $siteaccess )
    {
        $channels = array();
        foreach ( \expUserNotificationChannelRegistry::names() as $name )
        {
            $a = \expUserNotificationChannelRegistry::availability( $name );
            $channels[$name] = array( 'available' => $a['available'], 'reason' => $a['reason'],
                                      'outward' => \expUserNotificationChannelRegistry::isOutward( $name ) );
        }
        $types = array();
        foreach ( \expUserNotificationTypeRegistry::identifiers() as $identifier )
            $types[$identifier] = self::resolved( $identifier );
        return array( 'siteaccess' => (string)$siteaccess,
                      'note' => 'Siteaccess ' . $siteaccess . '; other siteaccesses were not looked at',
                      'types' => $types,
                      'default' => self::resolved( '*' ),
                      'channels' => $channels,
                      'outward' => array( 'enabled' => \expUserNotificationOutward::isEnabled(),
                                          'guards' => array_keys( \expUserNotificationOutward::guards() ) ) );
    }

    /** @return string[] the text of a report, one line each */
    public static function lines( array $report )
    {
        $lines = array( 'Siteaccess: ' . $report['siteaccess'], 'Notification types' );
        if ( !$report['types'] )
            $lines[] = '  none registered';
        foreach ( $report['types'] as $identifier => $r )
            $lines[] = self::typeLine( $identifier, $r );
        $lines[] = self::typeLine( 'default (a type without a line)', $report['default'] );
        $lines[] = 'Channels';
        foreach ( $report['channels'] as $name => $c )
            $lines[] = sprintf( '  %-10s %s%s%s', $name, $c['available'] ? 'available' : 'not available', $c['reason'] !== '' ? ' (' . $c['reason'] . ')' : '', $c['outward'] ? ', outward' : '' );
        $lines[] = 'Outward delivery: ' . ( $report['outward']['enabled'] ? 'enabled' : 'disabled' );
        $lines[] = 'Outward guards: ' . ( $report['outward']['guards'] ? implode( ', ', $report['outward']['guards'] ) : 'none' );
        $lines[] = $report['note'];
        return $lines;
    }

    protected static function resolved( $type )
    {
        $resolved = \expUserNotificationSubscriptions::resolve( $type, false );
        return array( 'written' => \expUserNotificationSubscriptions::names( $type ),
                      'channels' => $resolved['channels'],
                      'skipped' => $resolved['skipped'] );
    }

    protected static function typeLine( $label, array $r )
    {
        $text = '  ' . $label . ': ' . ( $r['channels'] ? implode( ', ', $r['channels'] ) : '(no channel)' );
        $skipped = array();
        foreach ( $r['skipped'] as $name => $reason )
            $skipped[] = $name . ' (' . $reason . ')';
        return $skipped ? $text . '; skipped: ' . implode( ', ', $skipped ) : $text;
    }
}

}
