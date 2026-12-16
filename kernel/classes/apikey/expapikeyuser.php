<?php
/**
 * File containing the expApiKeyUser class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The owner of a personal API key that is limited to content classes or sections, as the request signed in with that
 * key sees it. It is the owner (same id, groups, roles, sessions-free sign-in), but every check of a function of the
 * module content that has the limitations Class and Section (expApiKey::LIMITED_CONTENT_FUNCTIONS) is narrowed to the
 * key's classes and sections (expApiKey::narrowAccess()).
 *
 * Because every read of the kernel asks the current user's hasAccessTo() (canRead(), the permission SQL of fetches and
 * searches, the class catalogue of the contract), the limit holds in the content REST API, in GraphQL and in the
 * OpenAPI document and the SDL the key reads: the same rule everywhere.
 */
class expApiKeyUser extends eZUser
{
    /** @var int[] */
    protected $keyClassIds = array();

    /** @var int[] */
    protected $keySectionIds = array();

    /**
     * @param eZUser $owner
     * @param string[] $classIdentifiers
     * @param int[] $sectionIds
     * @return self the owner narrowed to the classes and sections
     */
    public static function narrowed( eZUser $owner, array $classIdentifiers, array $sectionIds )
    {
        $row = array();
        $definition = eZUser::definition();
        foreach ( $definition['fields'] as $field => $info )
        {
            $name = is_array( $info ) && isset( $info['name'] ) ? $info['name'] : $field;
            $row[$field] = $owner->attribute( $name );
        }
        $user = new self( $row );
        $classIds = array();
        foreach ( $classIdentifiers as $identifier )
        {
            $id = eZContentClass::classIDByIdentifier( (string)$identifier );
            // a class that no longer exists keeps the key closed to it, never open to every class
            $classIds[] = $id ? (int)$id : -1;
        }
        $user->setKeyLimit( $classIds, $sectionIds );
        return $user;
    }

    /**
     * @param int[] $classIds
     * @param int[] $sectionIds
     */
    public function setKeyLimit( array $classIds, array $sectionIds )
    {
        $this->keyClassIds = array_values( array_map( 'intval', $classIds ) );
        $this->keySectionIds = array_values( array_map( 'intval', $sectionIds ) );
    }

    /**
     * @return array class ids and section ids of the key's limit
     */
    public function keyLimit()
    {
        return array( 'classes' => $this->keyClassIds, 'sections' => $this->keySectionIds );
    }

    /**
     * The limit values of the owner's role assignments, and the key's limit: every cache keyed by a user's rights (the
     * view cache, the response cache of GraphQL, expGraphQLResponseCache::roleHash()) keeps the answers of the limited
     * key apart from those of its owner and of the owner's other keys.
     *
     * @return array
     */
    function limitValueList()
    {
        $list = (array)parent::limitValueList();
        foreach ( $this->keyClassIds as $id )
            $list[] = 'apikey-class:' . $id;
        foreach ( $this->keySectionIds as $id )
            $list[] = 'apikey-section:' . $id;
        return $list;
    }

    function hasAccessTo( $module, $function = false )
    {
        $access = parent::hasAccessTo( $module, $function );
        if ( $module !== 'content' || !in_array( (string)$function, expApiKey::LIMITED_CONTENT_FUNCTIONS, true ) )
            return $access;
        return expApiKey::narrowAccess( $access, $this->keyClassIds, $this->keySectionIds );
    }
}
