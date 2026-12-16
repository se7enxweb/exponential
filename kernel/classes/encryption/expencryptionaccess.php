<?php
/**
 * File containing the expEncryptionAccess class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Who may see decrypted values: the policy encryption/decrypt of the current user, with the limitations Class,
 * Section and Subtree of content/read. A policy matches when every limitation it has matches; the user may decrypt
 * when one policy matches.
 *
 * asSystem() runs trusted kernel work (indexing in the plain search mode, the re-encryption job, the command line
 * tools) without the policy: the server holds the keys in the default decryption mode, and these paths never show a
 * value to a visitor.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionAccess
{
    /** @var int depth of asSystem() calls in progress */
    protected static $system = 0;

    /** @var array "<user>:<object>" => bool, decided in this request */
    protected static $decided = array();

    /** @var callable|null for tests: function ( $objectID ) : bool */
    public static $deciderForTest = null;

    /**
     * Runs a callable with decryption allowed whatever the current user's policies.
     *
     * @param callable $callable
     * @return mixed what the callable returns
     */
    public static function asSystem( $callable )
    {
        self::$system++;
        try
        {
            return $callable();
        }
        finally
        {
            self::$system--;
        }
    }

    /** @return bool whether trusted kernel work is running (asSystem()) */
    public static function isSystem()
    {
        return self::$system > 0;
    }

    /**
     * Whether the current user may see the decrypted values of a content object.
     *
     * @param int $objectID
     * @return bool
     */
    public static function canDecryptObject( $objectID )
    {
        if ( self::$system > 0 )
            return true;
        if ( self::$deciderForTest !== null )
        {
            $decider = self::$deciderForTest;
            return (bool)$decider( (int)$objectID );
        }
        if ( !class_exists( 'eZUser' ) )
            return false;
        $user = eZUser::currentUser();
        if ( !$user instanceof eZUser )
            return false;
        $key = $user->id() . ':' . (int)$objectID;
        if ( !array_key_exists( $key, self::$decided ) )
            self::$decided[$key] = self::decide( $user, (int)$objectID );
        return self::$decided[$key];
    }

    /**
     * Whether a user's access to encryption/decrypt allows a content object.
     *
     * @param eZUser $user
     * @param int $objectID
     * @return bool
     */
    public static function decide( eZUser $user, $objectID )
    {
        $access = $user->hasAccessTo( 'encryption', 'decrypt' );
        if ( $access['accessWord'] === 'yes' )
            return true;
        if ( $access['accessWord'] !== 'limited' || empty( $access['policies'] ) )
            return false;
        $object = $objectID > 0 ? eZContentObject::fetch( $objectID ) : null;
        if ( !$object instanceof eZContentObject )
            return false;
        $paths = array();
        foreach ( $object->assignedNodes( false ) as $node )
            $paths[] = (string)$node['path_string'];
        return self::matchesPolicies( $access['policies'], (int)$object->attribute( 'contentclass_id' ),
                                      (int)$object->attribute( 'section_id' ), $paths );
    }

    /**
     * Whether one of the policies matches (pure).
     *
     * @param array $policies policy => limitation => values
     * @param int $classID
     * @param int $sectionID
     * @param string[] $paths the path strings of the object's locations
     * @return bool
     */
    public static function matchesPolicies( array $policies, $classID, $sectionID, array $paths )
    {
        foreach ( $policies as $limitations )
        {
            if ( !is_array( $limitations ) )
                continue;
            $matches = true;
            foreach ( $limitations as $name => $values )
            {
                $values = (array)$values;
                if ( $name === 'Class' )
                    $matches = in_array( (string)$classID, array_map( 'strval', $values ), true );
                else if ( $name === 'Section' )
                    $matches = in_array( (string)$sectionID, array_map( 'strval', $values ), true );
                else if ( $name === 'Subtree' || $name === 'User_Subtree' )
                {
                    $matches = false;
                    foreach ( $values as $subtree )
                    {
                        foreach ( $paths as $path )
                        {
                            if ( (string)$subtree !== '' && strpos( $path, (string)$subtree ) === 0 )
                                $matches = true;
                        }
                    }
                }
                else
                    $matches = false;
                if ( !$matches )
                    break;
            }
            if ( $matches )
                return true;
        }
        return false;
    }

    /**
     * Whether the current user may see decrypted values that belong to no object (a template's exp_decrypt): the
     * policy encryption/decrypt without limitations, or trusted kernel work.
     *
     * @return bool
     */
    public static function canDecryptAny()
    {
        if ( self::$system > 0 )
            return true;
        if ( self::$deciderForTest !== null )
        {
            $decider = self::$deciderForTest;
            return (bool)$decider( 0 );
        }
        if ( !class_exists( 'eZUser' ) )
            return false;
        $user = eZUser::currentUser();
        if ( !$user instanceof eZUser )
            return false;
        $access = $user->hasAccessTo( 'encryption', 'decrypt' );
        return $access['accessWord'] === 'yes';
    }

    /** Forgets the decisions of this request. */
    public static function reset()
    {
        self::$decided = array();
    }
}

?>
