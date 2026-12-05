<?php
/**
 * File containing the expAccountDeletion class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A user's own request to delete their account (the right to erasure), with a cooling-off period: the request is
 * remembered, the account keeps working until the request is due, the user can cancel it until then, and the cronjob
 * accountdeletions.php carries out the due requests. Nothing here removes or moves an account itself: a due request
 * goes through the kernel's own paths, as the administration does them:
 *
 * - rest.ini [AccountApiSettings] SelfDeletion=deactivate: "Deactivate and move" (expUserDeactivation; needs
 *   site.ini [UserSettings] DeactivateAndMove=enabled and the group for deactivated accounts), which an administrator
 *   can undo;
 * - SelfDeletion=remove: the removal of an account (expUserManager::delete(), audited as access.user.remove), for good;
 * - SelfDeletion=disabled (the default): no request is taken.
 *
 * The cronjob acts as the user of [UserSettings] UserCreatorID (expUserManager::actAs()), so the refusals of those
 * paths apply as they do in the administration: a protected account (anonymous, the creator, the administrator
 * account) and the last administrator are never removed.
 *
 * A request is one row of ezsite_data (eZSiteData) per account, named SITE_DATA_PREFIX . user id, holding JSON: when
 * it was asked, when it is due, how it was asked (via). No new table. The set account of the API takes requests
 * (doc/eng-us/headless/accounts.md).
 */
class expAccountDeletion
{
    /** The name of the ezsite_data row of a request, followed by the user id */
    const SITE_DATA_PREFIX = 'exp_account_deletion_';

    /** The modes of rest.ini [AccountApiSettings] SelfDeletion */
    const MODES = array( 'disabled', 'deactivate', 'remove' );

    /** The longest cooling-off period in days */
    const MAX_DAYS = 365;

    /** The most due requests one run of the cronjob carries out */
    const MAX_PER_RUN = 100;

    /**
     * @param eZINI|null $ini rest.ini
     * @return string one of MODES; anything else, a missing setting included, is disabled
     */
    public static function mode( $ini = null )
    {
        $ini = $ini ?: eZINI::instance( 'rest.ini' );
        $value = $ini->hasVariable( 'AccountApiSettings', 'SelfDeletion' ) ? trim( (string)$ini->variable( 'AccountApiSettings', 'SelfDeletion' ) ) : '';
        return self::normaliseMode( $value );
    }

    /**
     * @param mixed $value
     * @return string one of MODES (pure)
     */
    public static function normaliseMode( $value )
    {
        return is_string( $value ) && in_array( $value, self::MODES, true ) ? $value : 'disabled';
    }

    /**
     * @param eZINI|null $ini rest.ini
     * @return int the days of [AccountApiSettings] DeletionCoolingOffDays, 0 to MAX_DAYS (14 when not set)
     */
    public static function coolingOffDays( $ini = null )
    {
        $ini = $ini ?: eZINI::instance( 'rest.ini' );
        $value = $ini->hasVariable( 'AccountApiSettings', 'DeletionCoolingOffDays' ) ? $ini->variable( 'AccountApiSettings', 'DeletionCoolingOffDays' ) : 14;
        return self::normaliseDays( $value );
    }

    /**
     * @param mixed $value
     * @return int 0 to MAX_DAYS, 14 for a value that is no whole number (pure)
     */
    public static function normaliseDays( $value )
    {
        $value = trim( (string)$value );
        return ctype_digit( $value ) ? min( self::MAX_DAYS, (int)$value ) : 14;
    }

    /**
     * @param int $userID
     * @return string the name of the ezsite_data row
     */
    public static function recordName( $userID )
    {
        return self::SITE_DATA_PREFIX . (int)$userID;
    }

    /**
     * A record (pure): requested and due (times), via (how it was asked: api, page, console).
     *
     * @param int $now
     * @param int $days
     * @param string $via
     * @return array
     */
    public static function newRecord( $now, $days, $via )
    {
        $now = (int)$now;
        return array( 'v' => 1, 'requested' => $now, 'due' => $now + 86400 * max( 0, (int)$days ),
                      'via' => preg_match( '/^[a-z]{1,20}$/', (string)$via ) ? (string)$via : 'api' );
    }

    /**
     * @param mixed $json
     * @return array|null the record, null when it is not one (pure)
     */
    public static function decodeRecord( $json )
    {
        $data = is_string( $json ) ? json_decode( $json, true ) : null;
        if ( !is_array( $data ) || !isset( $data['requested'], $data['due'] ) || (int)$data['requested'] <= 0 || (int)$data['due'] < (int)$data['requested'] )
            return null;
        return array( 'v' => 1, 'requested' => (int)$data['requested'], 'due' => (int)$data['due'],
                      'via' => isset( $data['via'] ) && preg_match( '/^[a-z]{1,20}$/', (string)$data['via'] ) ? (string)$data['via'] : 'api' );
    }

    /**
     * @param array $record
     * @param int $now
     * @return bool the request is due (pure)
     */
    public static function isDue( array $record, $now )
    {
        return (int)$record['due'] <= (int)$now;
    }

    /**
     * @param int $userID
     * @return array|null the request of an account, null when there is none
     */
    public static function pending( $userID )
    {
        $row = eZSiteData::fetchByName( self::recordName( $userID ) );
        return $row instanceof eZSiteData ? self::decodeRecord( (string)$row->attribute( 'value' ) ) : null;
    }

    /**
     * Remembers a request (an earlier one of the account is kept: asking again does not move its date).
     *
     * @param int $userID
     * @param string $via
     * @param int|null $now
     * @return array the record
     */
    public static function request( $userID, $via = 'api', $now = null )
    {
        $existing = self::pending( $userID );
        if ( $existing !== null )
            return $existing;
        $record = self::newRecord( $now === null ? time() : (int)$now, self::coolingOffDays(), $via );
        eZSiteData::createNew( self::recordName( $userID ), json_encode( $record ) );
        self::audit( 'access.user.deletion.request', $userID, array( 'due' => gmdate( 'Y-m-d\TH:i:s\Z', $record['due'] ), 'mode' => self::mode(), 'via' => $record['via'] ) );
        return $record;
    }

    /**
     * Forgets the request of an account.
     *
     * @param int $userID
     * @param string $reason cancelled (by the user), done (carried out), gone (the account no longer exists)
     * @return bool there was one
     */
    public static function forget( $userID, $reason = 'cancelled' )
    {
        $row = eZSiteData::fetchByName( self::recordName( $userID ) );
        if ( !$row instanceof eZSiteData )
            return false;
        $row->remove();
        if ( $reason === 'cancelled' )
            self::audit( 'access.user.deletion.cancel', $userID, array( 'reason' => $reason ) );
        return true;
    }

    /**
     * @return array user id => record of every request, oldest first
     */
    public static function all()
    {
        $out = array();
        foreach ( (array)eZSiteData::fetchList( self::SITE_DATA_PREFIX . '*', 0, 10000 ) as $row )
        {
            $name = (string)$row->attribute( 'name' );
            $id = substr( $name, strlen( self::SITE_DATA_PREFIX ) );
            $record = self::decodeRecord( (string)$row->attribute( 'value' ) );
            if ( ctype_digit( $id ) && $record !== null )
                $out[(int)$id] = $record;
        }
        uasort( $out, function ( $a, $b ) { return $a['requested'] - $b['requested']; } );
        return $out;
    }

    /**
     * Why a request of an account cannot be taken now, '' when it can: disabled (the mode), protected (an account
     * the administration never removes: anonymous, the creator, the administrator account, the last administrator),
     * not_configured (deactivate without DeactivateAndMove=enabled).
     *
     * @param int $userID
     * @param string|null $mode null: mode()
     * @return string
     */
    public static function refusal( $userID, $mode = null )
    {
        $mode = $mode === null ? self::mode() : $mode;
        if ( $mode === 'disabled' )
            return 'disabled';
        if ( $mode === 'deactivate' && !expUserDeactivation::isEnabled() )
            return 'not_configured';
        $creator = (int)eZINI::instance()->variable( 'UserSettings', 'UserCreatorID' );
        return expUserManager::refusal( (int)$userID, $creator ) !== '' ? 'protected' : '';
    }

    /**
     * Carries out the due requests through the kernel's own paths (see the class), acting as the current user (the
     * cronjob signs in as UserCreatorID first). A request whose account is gone is forgotten; one that is refused or
     * fails stays and is tried again on the next run.
     *
     * @param int|null $now
     * @param string|null $mode null: mode()
     * @return array done, refused (id => reason), failed (id => reason), waiting (not due yet), skipped (why nothing ran, '' when it did)
     */
    public static function runDue( $now = null, $mode = null )
    {
        $now = $now === null ? time() : (int)$now;
        $mode = $mode === null ? self::mode() : $mode;
        $out = array( 'done' => array(), 'refused' => array(), 'failed' => array(), 'waiting' => 0, 'skipped' => '' );
        if ( $mode === 'disabled' )
        {
            $out['skipped'] = 'rest.ini [AccountApiSettings] SelfDeletion is disabled';
            return $out;
        }
        $actor = eZUser::currentUser();
        $actorID = (int)$actor->attribute( 'contentobject_id' );
        $group = null;
        if ( $mode === 'deactivate' )
        {
            if ( !expUserDeactivation::isEnabled() )
            {
                $out['skipped'] = 'SelfDeletion=deactivate needs site.ini [UserSettings] DeactivateAndMove=enabled';
                return $out;
            }
            $group = expUserDeactivation::groupNode();
            if ( !$group || expUserDeactivation::groupHasRoles( $group ) )
            {
                $out['skipped'] = 'the group for deactivated accounts is missing or has roles (bin/php/ezcreatedeactivatedusergroup.php)';
                return $out;
            }
        }
        foreach ( self::all() as $userID => $record )
        {
            if ( !self::isDue( $record, $now ) )
            {
                $out['waiting']++;
                continue;
            }
            if ( count( $out['done'] ) + count( $out['refused'] ) + count( $out['failed'] ) >= self::MAX_PER_RUN )
                break;
            $user = eZUser::fetch( $userID );
            if ( !$user instanceof eZUser )
            {
                self::forget( $userID, 'gone' );
                continue;
            }
            if ( $mode === 'remove' )
            {
                $r = expUserManager::delete( $user, $actorID, true );
                if ( !empty( $r['applied'] ) )
                    $out['done'][] = $userID;
                else if ( !empty( $r['refusal'] ) )
                    $out['refused'][$userID] = (string)$r['refusal'];
                else
                    $out['failed'][$userID] = implode( '; ', (array)$r['errors'] );
            }
            else
            {
                $r = expUserDeactivation::applyWith( 'deactivate_move', array( $userID ),
                    function ( $id ) use ( $group ) { return expUserDeactivation::accountState( $id, $group, false ); },
                    function ( $action, $id ) use ( $group ) { return expUserDeactivation::deactivate( $id, $group ); },
                    expUserHygiene::protectedIDs( $actorID ) );
                if ( $r['done'] )
                    $out['done'][] = $userID;
                else if ( $r['skipped'] )
                    $out['refused'][$userID] = (string)key( $r['skipped'] );
                else
                    $out['failed'][$userID] = 'see the debug log';
            }
            if ( in_array( $userID, $out['done'], true ) )
                self::forget( $userID, 'done' );
            eZContentObject::clearCache( array( $userID ) );
        }
        return $out;
    }

    /**
     * @param string $name
     * @param int $userID
     * @param array $data
     */
    protected static function audit( $name, $userID, array $data )
    {
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( $name, array( 'object' => expAuditHook::user( (int)$userID ) ) + $data );
    }
}

?>
