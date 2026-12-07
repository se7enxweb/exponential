<?php
/**
 * @description Remove the rows that removed user accounts left behind (last visit, role and discount rule assignments, collaboration inbox, user notifications, OAuth and service tokens); a dry run unless --apply
 * @alias exp:user:purge-leftovers
 *
 * File containing the exp:user:purge-leftovers command.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expuserpurgeleftovers extends ExpuserBase
{
    protected function name()
    {
        return 'exp:user:purge-leftovers';
    }

    protected function begin()
    {
        $this->script( array(
            'description' => "Remove the rows that removed user accounts left behind\n" .
                             "An account removed before this version left rows in tables whose classes had no removal by\n" .
                             "user: the last visit, role and discount rule assignments, the collaboration inbox, the user\n" .
                             "notifications, the OAuth tokens of the REST API and the service tokens. A row is left over when\n" .
                             "the id in it names no content object any more. Removing an account now removes them with it.\n" .
                             "History stays: who created a version, an object or an order, and the audit. Without --apply\n" .
                             "nothing is removed.\n" .
                             "\n" .
                             "./console exp:user:purge-leftovers\n" .
                             "./console exp:user:purge-leftovers --apply",
        ) + self::SCRIPT );
        return (array)$this->startup( '[apply][dry-run][as:][format:]', '', array(
            'apply' => 'Make the change; without it the command only lists what it would change (a dry run)',
            'dry-run' => 'The default, kept for scripts that pass it: list what would change, change nothing',
            'as' => 'Act as this user (login, e-mail or id; default the user of [UserSettings] UserCreatorID); the audit records it as who did it',
            'format' => 'text (default) or json (the machine output exp-user/1)',
        ) );
    }

    public function run()
    {
        $options = $this->begin();
        $format = $this->format( $options );
        $apply = $this->apply( $options );
        $db = $this->database( $format );
        $this->actor( $options, $format );
        $result = \expUserRemovalCleanup::purgeLeftovers( $apply, $db );
        $this->finish( array( 'mode' => 'purge-leftovers', 'dry_run' => !$apply, 'user' => null ) + $result, $format );
    }

    protected function lines( array $report )
    {
        $lines = array( sprintf( '%d removed account(s) left rows behind', count( $report['accounts'] ?? array() ) ) );
        if ( empty( $report['changes'] ) )
            $lines[] = 'Nothing to remove.';
        return array_merge( $lines, self::actionLines( $report ) );
    }
}

}
