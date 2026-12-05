<?php
/**
 * The set mailpreferences (doc/eng-us/headless/mail-preferences.md): a person's e-mail preferences and consent
 * (kernel/classes/mailpreferences/), for a front end's own preference page and for the links in mails.
 *
 *   GET  /api/content/v1/mailpreferences/preferences    mailpreferencesGet             the categories with their state
 *   POST /api/content/v1/mailpreferences/preferences    mailpreferencesSet             switch categories, frequencies, all optional mail
 *   POST /api/content/v1/mailpreferences/unsubscribe    mailpreferencesUnsubscribeAll  no optional mail any more, the address suppressed
 *   POST /api/content/v1/mailpreferences/link           mailpreferencesRequestLink     "send me a link" to the preferences
 *
 * The person is the signed-in user, or the holder of a link of a mail (token: an expMailToken of purpose manage or
 * unsubscribe, as the mailpreferences views take it). Without either the preferences answer 401. Every change goes
 * through expMailPreferences as on the preference page: double opt-in categories become pending and their
 * confirmation mail goes out, the consent log records each change with the source page (signed in) or link (token)
 * and the wording "Exponential API". The address is answered masked; essential categories are always on.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiMailPreferenceOperations implements expApiOperationProvider
{
    /** The wording of the consent log */
    const WORDING = 'Exponential API';

    public function set()
    {
        return 'mailpreferences';
    }

    public function description()
    {
        return 'A person\'s e-mail preferences and consent: categories, frequencies, unsubscribe, a link by mail.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expMailPreferences' ) && class_exists( 'expMailRecipient' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $bool = array( 'type' => 'boolean' );
        return array(
            'MailpreferencesCategory' => array( 'type' => 'object',
                                                'required' => array( 'identifier', 'name', 'description', 'essential', 'state', 'frequency', 'frequencies', 'doubleOptIn' ),
                                                'properties' => array( 'identifier' => $string, 'name' => $string, 'description' => $string,
                                                                       'essential' => array( 'type' => 'boolean', 'description' => 'Always on (security, orders ...).' ),
                                                                       'state' => array( 'type' => 'string', 'enum' => array( 'on', 'off', 'pending' ),
                                                                                         'description' => 'pending: a double opt-in waits for its confirmation mail.' ),
                                                                       'frequency' => $string,
                                                                       'frequencies' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => array( 'immediate', 'daily', 'weekly' ) ) ),
                                                                       'doubleOptIn' => $bool ) ),
            'MailpreferencesPreferences' => array( 'type' => 'object', 'required' => array( 'email', 'account', 'master', 'suppressed', 'categories', 'changes' ),
                                                   'properties' => array(
                                                       'email' => array( 'type' => 'string', 'description' => 'The address, masked.' ),
                                                       'account' => array( 'type' => 'boolean', 'description' => 'The address belongs to a user account.' ),
                                                       'master' => array( 'type' => 'boolean', 'description' => 'Optional mail at all.' ),
                                                       'suppressed' => array( 'type' => 'boolean', 'description' => 'The address is on the suppression list: no optional mail.' ),
                                                       'categories' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/MailpreferencesCategory' ) ),
                                                       'changes' => array( 'type' => 'object', 'description' => 'After a change: category => on, off or pending_confirmation.' ) ) ),
            'MailpreferencesLink' => array( 'type' => 'object', 'required' => array( 'message' ),
                                            'properties' => array( 'message' => array( 'type' => 'string', 'description' => 'The same for every address: nobody learns whether one is known.' ) ) ),
        );
    }

    public function operations()
    {
        $token = array( 'type' => 'string', 'minLength' => 10, 'maxLength' => 2000, 'description' => 'The token of a link from a mail, for a person who is not signed in.' );
        $preferences = array( '$ref' => '#/components/schemas/MailpreferencesPreferences' );
        return array(
            array( 'id' => 'mailpreferences.get', 'http' => array( 'GET', '/preferences' ), 'summary' => 'The person\'s mail categories with their state and frequency.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array( 'token' => $token ) ),
                   'output' => $preferences, 'policy' => 'public', 'handler' => array( __CLASS__, 'getPreferences' ) ),
            array( 'id' => 'mailpreferences.set', 'kind' => 'mutation', 'http' => array( 'POST', '/preferences' ),
                   'summary' => 'Switches categories on or off (double opt-in: pending until confirmed), sets frequencies, or switches all optional mail.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'token' => $token,
                       'master' => array( 'type' => 'boolean', 'description' => 'Optional mail at all (the categories keep their state).' ),
                       'categories' => array( 'type' => 'object', 'description' => 'Category identifier => true (on) or false (off).' ),
                       'frequencies' => array( 'type' => 'object', 'description' => 'Category identifier => immediate, daily or weekly.' ) ) ),
                   'output' => $preferences, 'policy' => 'public', 'scope' => 'read', 'handler' => array( __CLASS__, 'setPreferences' ) ),
            array( 'id' => 'mailpreferences.unsubscribeAll', 'kind' => 'mutation', 'http' => array( 'POST', '/unsubscribe' ),
                   'summary' => 'No optional mail any more: the master switch off and the address on the suppression list.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array( 'token' => $token ) ),
                   'output' => $preferences, 'policy' => 'public', 'scope' => 'read', 'handler' => array( __CLASS__, 'unsubscribeAll' ) ),
            array( 'id' => 'mailpreferences.requestLink', 'kind' => 'mutation', 'http' => array( 'POST', '/link' ),
                   'summary' => 'Sends a link to the preferences to an address; the answer is the same for every address.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'email' ), 'properties' => array(
                       'email' => array( 'type' => 'string', 'format' => 'email', 'maxLength' => 254 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/MailpreferencesLink' ), 'policy' => 'public', 'scope' => 'read',
                   'handler' => array( __CLASS__, 'requestLink' ) ),
        );
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @return array( expMailRecipient, string the consent source )
     * @throws expApiProblem 401
     */
    protected static function person( array $input, expApiOperationCall $call )
    {
        if ( isset( $input['token'] ) && (string)$input['token'] !== '' )
        {
            $recipient = expMailRecipient::fromToken( (string)$input['token'], 'manage' );
            if ( $recipient === null )
                $recipient = expMailRecipient::fromToken( (string)$input['token'], 'unsubscribe' );
            if ( $recipient === null )
                throw new expApiProblem( 401, 'The link is not valid or has expired: ask for a new one (mailpreferencesRequestLink).', 'link_invalid' );
            return array( $recipient, 'link' );
        }
        if ( $call->public || $call->user->isAnonymous() )
            throw new expApiProblem( 401, 'Sign in, or send the token of the link from a mail.', 'unauthorized' );
        $recipient = expMailRecipient::fromUser( $call->user );
        if ( $recipient === null )
            throw new expApiProblem( 409, 'This account has no e-mail address.', 'no_address' );
        return array( $recipient, 'page' );
    }

    protected static function context( $source, expApiOperationCall $call )
    {
        return new expConsentContext( $source, self::WORDING, class_exists( 'eZSys' ) ? (string)eZSys::clientIP() : '',
                                      $source === 'page' ? (int)$call->user->attribute( 'contentobject_id' ) : 0, expConsentContext::currentSiteAccess() );
    }

    /**
     * The preferences as answered (pure apart from the preferences object).
     */
    public static function answer( expMailRecipient $recipient, expMailPreferences $preferences, array $changes = array() )
    {
        $categories = array();
        foreach ( $preferences->overview() as $id => $row )
        {
            $category = $row['category'];
            $categories[] = array( 'identifier' => (string)$id, 'name' => (string)$category->name, 'description' => (string)$category->description,
                                   'essential' => (bool)$category->essential, 'state' => (string)$row['state'], 'frequency' => (string)$row['frequency'],
                                   'frequencies' => array_values( (array)$category->frequencies ), 'doubleOptIn' => (bool)$category->doubleOptIn );
        }
        return array( 'email' => expMailPreferencesService::maskAddress( $recipient->email() ), 'account' => $recipient->hasAccount(),
                      'master' => $preferences->masterOn(), 'suppressed' => $preferences->isSuppressed(), 'categories' => $categories,
                      'changes' => $changes ? $changes : new stdClass() );
    }

    // ------------------------------------------------------------------ handlers

    public static function getPreferences( array $input, expApiOperationCall $call )
    {
        list( $recipient ) = self::person( $input, $call );
        return self::answer( $recipient, expMailPreferences::forRecipient( $recipient ) );
    }

    public static function setPreferences( array $input, expApiOperationCall $call )
    {
        list( $recipient, $source ) = self::person( $input, $call );
        $context = self::context( $source, $call );
        $preferences = expMailPreferences::forRecipient( $recipient );
        $registry = expMailCategoryRegistry::instance();
        $changes = array();
        $errors = array();
        foreach ( isset( $input['categories'] ) && is_array( $input['categories'] ) ? $input['categories'] : array() as $id => $on )
        {
            $category = $registry->get( (string)$id );
            if ( !$category || $category->essential || !is_bool( $on ) )
            {
                $errors[] = array( 'field' => 'categories.' . $id, 'message' => !$category ? 'No such category.' : ( $category->essential ? 'An essential category is always on.' : 'true or false.' ) );
                continue;
            }
            $changes[(string)$id] = $preferences->set( (string)$id, $on, $context );
        }
        foreach ( isset( $input['frequencies'] ) && is_array( $input['frequencies'] ) ? $input['frequencies'] : array() as $id => $frequency )
        {
            $category = $registry->get( (string)$id );
            if ( !$category || !in_array( $frequency, (array)$category->frequencies, true ) )
            {
                $errors[] = array( 'field' => 'frequencies.' . $id, 'message' => 'Not a frequency of this category.' );
                continue;
            }
            $preferences->setFrequency( (string)$id, (string)$frequency, $context );
        }
        if ( isset( $input['master'] ) )
            $preferences->setMaster( (bool)$input['master'], $context );
        if ( $errors )
            throw new expApiProblem( 422, 'Some changes were refused; the others are stored.', 'invalid', array( 'errors' => $errors ) );
        $preferences->reload();
        return self::answer( $recipient, $preferences, $changes );
    }

    public static function unsubscribeAll( array $input, expApiOperationCall $call )
    {
        list( $recipient, $source ) = self::person( $input, $call );
        expMailPreferencesService::unsubscribeAll( $recipient, self::context( $source, $call ) );
        $preferences = expMailPreferences::forRecipient( $recipient );
        return self::answer( $recipient, $preferences );
    }

    public static function requestLink( array $input, expApiOperationCall $call )
    {
        expMailPreferencesService::requestLink( (string)$input['email'], self::context( 'link', $call ) );
        return array( 'message' => 'If the address is known here, a link to its e-mail preferences is on its way.' );
    }
}

?>
