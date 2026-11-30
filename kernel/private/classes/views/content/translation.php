<?php
/**
 * The code of kernel/content/translation.php, moved into a class (#207 stage 1). The file kernel/content/translation.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/translation.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Content
{

class Translation extends \Exponential\Runnable\ModuleView
{
    /**
     * The language ids as an int list when the current user may remove every one of those translations
     * from the object, false when one of them is not a scalar or may not be removed.
     *
     * @param \eZContentObject $object
     * @param mixed $languageIDs
     * @return int[]|false
     */
    public static function removableLanguageIDs( \eZContentObject $object, $languageIDs )
    {
        if ( !is_array( $languageIDs ) )
        {
            return false;
        }
        $ids = array();
        foreach ( $languageIDs as $id )
        {
            if ( !is_scalar( $id ) || !$object->canRemoveTranslation( (int)$id ) )
            {
                return false;
            }
            $ids[] = (int)$id;
        }
        return $ids;
    }

    /**
     * Whether the main language of the object may become the given language.
     *
     * @param \eZContentObject $object
     * @param mixed $languageID
     * @return string 'missing' when there is no such language or the object has no translation in it,
     *                'denied' when the current user may not edit that translation or the translation in the
     *                current main language (a change of the main language changes both), otherwise 'ok'
     */
    public static function initialLanguageCheck( \eZContentObject $object, $languageID )
    {
        if ( !is_scalar( $languageID ) )
        {
            return 'missing';
        }
        $language = \eZContentLanguage::fetch( (int)$languageID );
        if ( !$language || !( (int)$object->attribute( 'language_mask' ) & (int)$language->attribute( 'id' ) ) )
        {
            return 'missing';
        }
        if ( !$object->canEdit( false, false, false, $language->attribute( 'locale' ) ) )
        {
            return 'denied';
        }
        // the translation that stops being the main one: its name no longer names the object and its URL
        $current = \eZContentLanguage::fetch( (int)$object->attribute( 'initial_language_id' ) );
        if ( $current && (int)$current->attribute( 'id' ) !== (int)$language->attribute( 'id' )
             && !$object->canEdit( false, false, false, $current->attribute( 'locale' ) ) )
        {
            return 'denied';
        }
        return 'ok';
    }

    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $module = $Params['Module'];

        if ( !$module->hasActionParameter( 'NodeID' ) )
        {
            \eZDebug::writeError( 'Missing NodeID parameter for action ' . $module->currentAction(),
                                 'content/translation' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
        }

        $nodeID = $module->actionParameter( 'NodeID' );

        if ( !$module->hasActionParameter( 'LanguageCode' ) )
        {
            \eZDebug::writeError( 'Missing LanguageCode parameter for action ' . $module->currentAction(),
                                 'content/translation' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
        }

        $languageCode = $module->actionParameter( 'LanguageCode' );

        $viewMode = 'full';
        if ( !$module->hasActionParameter( 'ViewMode' ) )
        {
            $viewMode = $module->actionParameter( 'ViewMode' );
        }

        if ( $module->isCurrentAction( 'Cancel' ) )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
        }

        if ( !$module->hasActionParameter( 'ObjectID' ) )
        {
            \eZDebug::writeError( 'Missing ObjectID parameter for action ' . $module->currentAction(),
                                 'content/translation' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
        }
        $objectID = $module->actionParameter( 'ObjectID' );


        $object = \eZContentObject::fetch( $objectID );

        if ( !$object )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }

        if ( $module->isCurrentAction( 'UpdateInitialLanguage' ) )
        {
            if ( $module->hasActionParameter( 'InitialLanguageID' ) )
            {
                $newInitialLanguageID = $module->actionParameter( 'InitialLanguageID' );

                if ( !$object->canEdit() )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
                }

                $initialLanguageCheck = self::initialLanguageCheck( $object, $newInitialLanguageID );
                if ( $initialLanguageCheck === 'denied' )
                {
                    return $this->viewResult( null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
                }
                if ( $initialLanguageCheck === 'missing' )
                {
                    return $this->viewResult( null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
                }

                if ( \eZOperationHandler::operationIsAvailable( 'content_updateinitiallanguage' ) )
                {
                    $operationResult = \eZOperationHandler::execute( 'content', 'updateinitiallanguage',
                                                                    array( 'object_id'               => $objectID,
                                                                           'new_initial_language_id' => $newInitialLanguageID,
                                                                           // note : the $nodeID parameter is ignored here but is
                                                                           // provided for events that need it
                                                                           'node_id'                 => $nodeID ) );
                }
                else
                {
                    \eZContentOperationCollection::updateInitialLanguage( $objectID, $newInitialLanguageID );
                }
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'UpdateAlwaysAvailable' ) )
        {
            if ( !$object->canEdit() )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
            }

            $newAlwaysAvailable = $module->hasActionParameter( 'AlwaysAvailable' );

            if ( \eZOperationHandler::operationIsAvailable( 'content_updatealwaysavailable' ) )
            {
                $operationResult = \eZOperationHandler::execute( 'content', 'updatealwaysavailable',
                                                                array( 'object_id'            => $objectID,
                                                                       'new_always_available' => $newAlwaysAvailable,
                                                                       // note : the $nodeID parameter is ignored here but is
                                                                       // provided for events that need it
                                                                       'node_id'              => $nodeID ) );
            }
            else
            {
                \eZContentOperationCollection::updateAlwaysAvailable( $objectID, $newAlwaysAvailable );
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'RemoveTranslation' ) )
        {
            if ( !$module->hasActionParameter( 'LanguageID' ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
            }

            $languageIDArray = $module->actionParameter( 'LanguageID' );
            if ( !is_array( $languageIDArray ) )
            {
                $languageIDArray = array( $languageIDArray );
            }

            // Denied before any page is built: removing a translation needs edit access in that language.
            if ( !$object->canEdit() )
            {
                return $this->viewResult( null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
            }
            $languageIDArray = self::removableLanguageIDs( $object, $languageIDArray );
            if ( $languageIDArray === false )
            {
                return $this->viewResult( null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
            }

            if ( $module->hasActionParameter( 'ConfirmRemoval' ) && $module->actionParameter( 'ConfirmRemoval' ) )
            {
                if ( \eZOperationHandler::operationIsAvailable( 'content_removetranslation' ) )
                {
                    $operationResult = \eZOperationHandler::execute( 'content', 'removetranslation',
                                                                    array( 'object_id'        => $objectID,
                                                                           'language_id_list' => $languageIDArray,
                                                                           // note : the $nodeID parameter is ignored here but is
                                                                           // provided for events that need it
                                                                           'node_id'          => $nodeID ) );

                }
                else
                {
                    \eZContentOperationCollection::removeTranslation( $objectID, $languageIDArray );
                }

                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
            }

            $languages = array();
            foreach( $languageIDArray as $languageID )
            {
                $language = \eZContentLanguage::fetch( $languageID );
                if ( $language )
                {
                    $languages[] = $language;
                }
            }

            if ( !$languages )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
            }

            $tpl = \eZTemplate::factory();

            $tpl->setVariable( 'object_id', $objectID );
            $tpl->setVariable( 'object', $object );
            $tpl->setVariable( 'node_id', $nodeID );
            $tpl->setVariable( 'language_code', $languageCode );
            $tpl->setVariable( 'languages', $languages );
            $tpl->setVariable( 'view_mode', $viewMode );

            $Result = array();
            $Result['content'] = $tpl->fetch( 'design:content/removetranslation.tpl' );
            $Result['path'] = array( array( 'url' => false,
                                            'text' => \ezpI18n::tr( 'kernel/content', 'Remove translation' ) ) );

            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
