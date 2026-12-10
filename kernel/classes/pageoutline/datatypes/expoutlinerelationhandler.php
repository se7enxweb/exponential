<?php
/**
 * File containing the expOutlineRelationHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Related objects (ezobjectrelation, ezobjectrelationlist): a node named after the attribute with a link to each
 * related object's page, named after the object; objects the current user may not read, and objects without a
 * visible page, are left out.
 *
 * @package kernel
 */
class expOutlineRelationHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $items = array();
        $seen = array();
        foreach ( $this->objectIds( $attribute ) as $objectId )
        {
            if ( isset( $seen[$objectId] ) )
                continue;
            $seen[$objectId] = true;
            $node = $outline->readableObjectNode( $objectId );
            if ( !$node )
                continue;
            $items[] = $outline->element( (string)$node->attribute( 'name' ), $outline->nodeUrl( $node ) );
        }
        return $outline->listItem( $attribute, $items );
    }

    /**
     * @param eZContentObjectAttribute $attribute
     * @return int[]
     */
    public function objectIds( $attribute )
    {
        if ( (string)$attribute->attribute( 'data_type_string' ) === 'ezobjectrelation' )
        {
            $id = (int)$attribute->attribute( 'data_int' );
            return $id > 0 ? array( $id ) : array();
        }
        $content = $attribute->content();
        $ids = array();
        if ( is_array( $content ) && isset( $content['relation_list'] ) )
        {
            foreach ( $content['relation_list'] as $relation )
            {
                if ( isset( $relation['contentobject_id'] ) && (int)$relation['contentobject_id'] > 0 )
                    $ids[] = (int)$relation['contentobject_id'];
            }
        }
        return $ids;
    }
}

?>
