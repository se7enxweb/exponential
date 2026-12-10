<?php
/**
 * The code of cronjobs/rssimport.php, moved into a class (#207 stage 1). The file cronjobs/rssimport.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of cronjobs/rssimport.php:
 *
 *
 * @description Fetch and import configured RSS feeds into the content tree
 *
 * File containing the rssimport.php cronjob
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace
{


/*!
  Parse RSS 1.0 feed

  \param DOM root node
  \param RSS Import item
  \param cli
*/
function rssImport1( $root, $rssImport, $cli )
{
    $addCount = 0;

    // Get all items in rss feed
    $itemArray = $root->getElementsByTagName( 'item' );
    $channel = $root->getElementsByTagName( 'channel' )->item( 0 );

    // Loop through all items in RSS feed
    foreach ( $itemArray as $item )
    {
        $addCount += importRSSItem( $item, $rssImport, $cli, $channel );
    }

    $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': End. '.$addCount.' objects added' );
    rssImportAudit( $rssImport, $addCount );
}

/*!
  Records an RSS import that ran (doc/eng-us/bc/6.0/audit.md, data.import.rss)
*/
function rssImportAudit( $rssImport, $addCount )
{
    if ( class_exists( 'expAuditHook' ) )
        expAuditHook::emit( 'data.import.rss', array( 'object' => array( 'type' => 'feed', 'id' => (int)$rssImport->attribute( 'id' ),
                                                                         'name' => (string)$rssImport->attribute( 'name' ) ),
            'target' => array( 'type' => 'node', 'id' => (int)$rssImport->attribute( 'destination_node_id' ) ), 'verb' => 'import',
            'after' => array( 'created' => (int)$addCount ) ) );
}

/*!
  Parse RSS 2.0 feed

  \param DOM root node
  \param RSS Import item
  \param cli
*/
function rssImport2( $root, $rssImport, $cli )
{
    $addCount = 0;

    // Get all items in rss feed
    $channel = $root->getElementsByTagName( 'channel' )->item( 0 );

    // Loop through all items in RSS feed
    foreach ( $channel->getElementsByTagName( 'item' ) as $item )
    {
        $addCount += importRSSItem( $item, $rssImport, $cli, $channel );
    }

    $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': End. '.$addCount.' objects added' );
    rssImportAudit( $rssImport, $addCount );
}

/*!
 Import specifiec rss item into content tree

 \param RSS item xml element
 \param $rssImport Object
 \param cli
 \param channel

 \return 1 if object added, 0 if not
*/
function importRSSItem( $item, $rssImport, $cli, $channel )
{
    $rssImportID = $rssImport->attribute( 'id' );
    $rssOwnerID = $rssImport->attribute( 'object_owner_id' ); // Get owner user id
    $parentContentObjectTreeNode = eZContentObjectTreeNode::fetch( $rssImport->attribute( 'destination_node_id' ) ); // Get parent treenode object

    if ( $parentContentObjectTreeNode == null )
    {
        $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Destination tree node seems to be unavailable' );
        return 0;
    }

    $parentContentObject = $parentContentObjectTreeNode->attribute( 'object' ); // Get parent content object
    $titleElement = $item->getElementsByTagName( 'title' )->item( 0 );
    $title = is_object( $titleElement ) ? $titleElement->textContent : '';

    // Test for link or guid as unique identifier
    $link = $item->getElementsByTagName( 'link' )->item( 0 );
    $guid = $item->getElementsByTagName( 'guid' )->item( 0 );
    $rssId = '';
    $linkText = is_object( $link ) ? $link->textContent : '';
    $guidText = is_object( $guid ) ? $guid->textContent : '';
    if ( $linkText )
    {
        $rssId = $linkText;
    }
    elseif ( $guidText )
    {
        $rssId = $guidText;
    }
    else
    {
        $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Item has no unique identifier. RSS guid or link missing.' );
        return 0;
    }
    $md5Sum = md5( $rssId );

    // Try to fetch RSSImport object with md5 sum matching link.
    $existingObject = eZPersistentObject::fetchObject( eZContentObject::definition(), null,
                                                       array( 'remote_id' => 'RSSImport_'.$rssImportID.'_'.$md5Sum ) );

    // if object exists, continue to next import item
    if ( $existingObject != null )
    {
        $cli->output( 'RSSImport ' . $rssImport->attribute( 'name' ) . ': Object ( ' . $existingObject->attribute( 'id' ) . ' ) with ID: "' . $rssId . '" already exists' );
        unset( $existingObject ); // delete object to preserve memory
        return 0;
    }

    // Fetch class, and create ezcontentobject from it.
    $contentClass = eZContentClass::fetch( $rssImport->attribute( 'class_id' )  );
    if ( !is_object( $contentClass ) )
    {
        $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Content class does not exist. Please reconfigure import.' );
        return 0;
    }

    // Instantiate the object with user $rssOwnerID and use section id from parent. And store it.
    $contentObject = $contentClass->instantiate( $rssOwnerID, $parentContentObject->attribute( 'section_id' ) );

    $db = eZDB::instance();
    $db->begin();
    try
    {
        $contentObject->store();
        $contentObjectID = $contentObject->attribute( 'id' );

        // Create node assignment
        $nodeAssignment = eZNodeAssignment::create( array( 'contentobject_id' => $contentObjectID,
                                                           'contentobject_version' => $contentObject->attribute( 'current_version' ),
                                                           'is_main' => 1,
                                                           'parent_node' => $parentContentObjectTreeNode->attribute( 'node_id' ) ) );
        $nodeAssignment->store();

        $version = $contentObject->version( 1 );
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT );
        $version->store();

        // Get object attributes, and set their values and store them.
        $dataMap = $contentObject->dataMap();
        $importDescription = $rssImport->importDescription();

        // Set content object attribute values.
        $classAttributeList = $contentClass->fetchAttributes();
        foreach( $classAttributeList as $classAttribute )
        {
            $classAttributeID = $classAttribute->attribute( 'id' );
            if ( isset( $importDescription['class_attributes'][$classAttributeID] ) )
            {
                if ( $importDescription['class_attributes'][$classAttributeID] == '-1' )
                {
                    continue;
                }

                $importDescriptionArray = explode( ' - ', $importDescription['class_attributes'][$classAttributeID] );
                if ( count( $importDescriptionArray ) < 1 )
                {
                    $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Invalid import definition. Please redit.' );
                    break;
                }

                $elementType = $importDescriptionArray[0];
                array_shift( $importDescriptionArray );
                switch( $elementType )
                {
                    case 'item':
                    {
                        setObjectAttributeValue( $dataMap[$classAttribute->attribute( 'identifier' )],
                                                 recursiveFindRSSElementValue( $importDescriptionArray,
                                                                               $item ) );
                    } break;

                    case 'channel':
                    {
                        setObjectAttributeValue( $dataMap[$classAttribute->attribute( 'identifier' )],
                                                 recursiveFindRSSElementValue( $importDescriptionArray,
                                                                               $channel ) );
                    } break;
                }
            }
        }

        $contentObject->setAttribute( 'remote_id', 'RSSImport_'.$rssImportID.'_'. $md5Sum );
        $contentObject->store();
    }
    catch ( \Throwable $e )
    {
        // nothing of a transaction that failed half way is committed by a later commit()
        if ( $db->transactionCounter() > 0 )
            $db->rollback();
        throw $e;
    }
    $db->commit();

    // Publish new object. The user id is sent to make sure any workflow
    // requiring the user id has access to it.
    $operationResult = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $contentObject->attribute( 'id' ),
                                                                                 'version' => 1,
                                                                                 'user_id' => $rssOwnerID ) );

    if ( !isset( $operationResult['status'] ) || $operationResult['status'] != eZModuleOperationInfo::STATUS_CONTINUE )
    {
        if ( isset( $operationResult['result'] ) && isset( $operationResult['result']['content'] ) )
            $failReason = $operationResult['result']['content'];
        else
            $failReason = "unknown error";
        $cli->error( "Publishing failed: $failReason" );
        unset( $failReason );
    }

    $db->begin();
    try
    {
        unset( $contentObject );
        unset( $version );
        $contentObject = eZContentObject::fetch( $contentObjectID );
        $version = $contentObject->attribute( 'current' );
        // Set object Attributes like modified and published timestamps
        $objectAttributeDescription = $importDescription['object_attributes'];
        foreach( $objectAttributeDescription as $identifier => $objectAttributeDefinition )
        {
            if ( $objectAttributeDefinition == '-1' )
            {
                continue;
            }

            $importDescriptionArray = explode( ' - ', $objectAttributeDefinition );

            $elementType = $importDescriptionArray[0];
            array_shift( $importDescriptionArray );
            switch( $elementType )
            {
                default:
                case 'item':
                {
                    $domNode = $item;
                } break;

                case 'channel':
                {
                    $domNode = $channel;
                } break;
            }

            switch( $identifier )
            {
                case 'modified':
                {
                    $dateTime = recursiveFindRSSElementValue( $importDescriptionArray,
                                                              $domNode );
                    if ( !$dateTime )
                    {
                        break;
                    }
                    $contentObject->setAttribute( $identifier, strtotime( $dateTime ) );
                    $version->setAttribute( $identifier, strtotime( $dateTime ) );
                } break;

                case 'published':
                {
                    $dateTime = recursiveFindRSSElementValue( $importDescriptionArray,
                                                              $domNode );
                    if ( !$dateTime )
                    {
                        break;
                    }
                    $contentObject->setAttribute( $identifier, strtotime( $dateTime ) );
                    $version->setAttribute( 'created', strtotime( $dateTime ) );
                } break;
            }
        }
        $version->store();
        $contentObject->store();
    }
    catch ( \Throwable $e )
    {
        // nothing of a transaction that failed half way is committed by a later commit()
        if ( $db->transactionCounter() > 0 )
            $db->rollback();
        throw $e;
    }
    $db->commit();

    $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Object created; ' . $title );

    return 1;
}

function recursiveFindRSSElementValue( $importDescriptionArray, $xmlDomNode )
{
    if ( !is_array( $importDescriptionArray ) )
    {
        return false;
    }

    $valueType = $importDescriptionArray[0];
    array_shift( $importDescriptionArray );
    switch( $valueType )
    {
        case 'elements':
        {
            if ( count( $importDescriptionArray ) == 1 )
            {
                $element = $xmlDomNode->getElementsByTagName( $importDescriptionArray[0] )->item( 0 );

                $resultText = is_object( $element ) ? $element->textContent : false;
                return $resultText;
            }
            else
            {
                $elementName = $importDescriptionArray[0];
                array_shift( $importDescriptionArray );
                return recursiveFindRSSElementValue( $importDescriptionArray, $xmlDomNode->getElementsByTagName( $elementName )->item( 0 ) );
            }
        }

        case 'attributes':
        {
            return $xmlDomNode->getAttribute( $importDescriptionArray[0] );
        } break;
    }
}

function setObjectAttributeValue( $objectAttribute, $value )
{
    if ( $value === false )
    {
        return;
    }

    $dataType = $objectAttribute->attribute( 'data_type_string' );
    switch( $dataType )
    {
        case 'ezxmltext':
        {
            setEZXMLAttribute( $objectAttribute, $value );
        } break;

        case 'ezurl':
        {
            $objectAttribute->setContent( $value );
        } break;

        case 'ezkeyword':
        {
            $keyword = new eZKeyword();
            $keyword->initializeKeyword( $value );
            $objectAttribute->setContent( $keyword );
        } break;

        case 'ezdate':
        {
            $timestamp = strtotime( $value );
            if ( $timestamp )
                $objectAttribute->setAttribute( 'data_int', $timestamp );
        } break;

        case 'ezdatetime':
        {
            $objectAttribute->setAttribute( 'data_int', strtotime($value) );
        } break;

        default:
        {
            $objectAttribute->setAttribute( 'data_text', $value );
        } break;
    }

    $objectAttribute->store();
}

function setEZXMLAttribute( $attribute, $attributeValue, $link = false )
{
    $contentObjectID = $attribute->attribute( "contentobject_id" );
    $parser = new eZSimplifiedXMLInputParser( $contentObjectID, false, 0, false );

    $attributeValue = str_replace( "\r", '', $attributeValue );
    $attributeValue = str_replace( "\n", '', $attributeValue );
    $attributeValue = str_replace( "\t", ' ', $attributeValue );

    $document = $parser->process( $attributeValue );
    if ( !is_object( $document ) )
    {
        $cli = eZCLI::instance();
        $cli->output( 'Error in xml parsing' );
        return;
    }
    $domString = eZXMLTextType::domString( $document );

    $attribute->setAttribute( 'data_text', $domString );
    $attribute->store();
}
}

namespace Exponential\Cronjob\Kernel
{

class Rssimport extends \Exponential\Runnable\CronjobPart
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $rssImportArray = \eZRSSImport::fetchActiveList();

        // Loop through all configured and active rss imports. If something goes wrong while processing them, continue to next import
        foreach ( $rssImportArray as $rssImport )
        {
            // Get RSSImport object
            $rssSource = $rssImport->attribute( 'url' );
            $addCount = 0;

            $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Starting.' );

            if ( !is_object( \eZContentClass::fetch( $rssImport->attribute( 'class_id' ) ) ) )
            {
                $cli->warning( 'RSSImport '.$rssImport->attribute( 'name' ).': content class '.$rssImport->attribute( 'class_id' ).' does not exist; import skipped. Please reconfigure import.' );
                continue;
            }

            $xmlData = \eZHTTPTool::getDataByURL( $rssSource, false, 'Exponential RSS Import' );
            if ( $xmlData === false )
            {
                $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Failed to open RSS feed file: '.$rssSource );
                continue;
            }

            // Create DomDocument from http data
            $domDocument = new \DOMDocument( '1.0', 'utf-8' );
            $success = $domDocument->loadXML( $xmlData );

            if ( !$success )
            {
                $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Invalid RSS document.' );
                continue;
            }

            $root = $domDocument->documentElement;

            switch( $root->getAttribute( 'version' ) )
            {
                default:
                case '1.0':
                {
                    $version = '1.0';
                } break;

                case '0.91':
                case '0.92':
                case '2.0':
                {
                    $version = $root->getAttribute( 'version' );
                } break;
            }

            $importDescription = $rssImport->importDescription();
            if ( $version != $importDescription['rss_version'] )
            {
                $cli->output( 'RSSImport '.$rssImport->attribute( 'name' ).': Invalid RSS version missmatch. Please reconfigure import.' );
                continue;
            }

            switch( $root->getAttribute( 'version' ) )
            {
                default:
                case '1.0':
                {
                    rssImport1( $root, $rssImport, $cli );
                } break;

                case '0.91':
                case '0.92':
                case '2.0':
                {
                    rssImport2( $root, $rssImport, $cli );
                } break;
            }

        }

        if ( \eZINI::instance( 'site.ini' )->variable( 'ContentSettings', 'StaticCache' ) == 'enabled' )
        {
            $optionArray = array( 'iniFile' => 'site.ini',
                                  'iniSection' => 'ContentSettings',
                                  'iniVariable' => 'StaticCacheHandler' );

            $options = new \ezpExtensionOptions( $optionArray );
            $staticCacheHandler = \eZExtension::getHandlerClass( $options );
            $staticCacheHandler::executeActions();
        }
    }
}

}
