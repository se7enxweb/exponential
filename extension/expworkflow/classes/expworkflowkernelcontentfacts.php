<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * expWorkflowContentFacts on the kernel. D:add-workflow-object-state-trigger/3
 */
class expWorkflowKernelContentFacts implements expWorkflowContentFacts
{
    public function objectStates( $objectId )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        // Read from the database on each call: a state assigned in this request is seen.
        return $object instanceof eZContentObject ? array_values( $object->stateIdentifierArray() ) : array();
    }

    /** D:add-workflow-condition-transitions/3 */
    public function versionFacts( $objectId, $version )
    {
        $facts = array( 'attributes' => array(), 'related' => array() );
        $object = eZContentObject::fetch( (int) $objectId );
        $versionObject = $object instanceof eZContentObject ? $object->version( (int) $version ) : false;
        if ( !$versionObject instanceof eZContentObjectVersion )
            return $facts;

        $dataMap = $object->fetchDataMap( (int) $version, $versionObject->attribute( 'initial_language_code' ) );
        foreach ( $dataMap as $identifier => $attribute )
            $facts['attributes'][$identifier] = $this->attributeFacts( $attribute );

        $classes = array();
        $related = $object->relatedObjects( (int) $version, false, 0, false, array( 'AllRelations' => true ) );
        foreach ( is_array( $related ) ? $related : array() as $relatedObject )
        {
            if ( $relatedObject instanceof eZContentObject )
                $classes[(string) $relatedObject->attribute( 'class_identifier' )] = true;
        }
        $facts['related'] = array_keys( $classes );
        return $facts;
    }

    private function attributeFacts( eZContentObjectAttribute $attribute )
    {
        $datatype = (string) $attribute->attribute( 'data_type_string' );
        $facts = array( 'datatype' => $datatype, 'filled' => false, 'alt_text' => false, 'relations' => 0 );

        switch ( $datatype )
        {
            case 'ezstring':
            case 'eztext':
                $facts['filled'] = trim( (string) $attribute->attribute( 'data_text' ) ) !== '';
                break;
            case 'ezxmltext':
            case 'ezrichtext':
                $facts['filled'] = $this->hasVisibleText( (string) $attribute->attribute( 'data_text' ) );
                break;
            case 'ezobjectrelation':
                $facts['relations'] = (int) $attribute->attribute( 'data_int' ) > 0 ? 1 : 0;
                $facts['filled'] = $facts['relations'] > 0;
                break;
            case 'ezobjectrelationlist':
                $content = $attribute->content();
                $list = is_array( $content ) && isset( $content['relation_list'] ) && is_array( $content['relation_list'] ) ? $content['relation_list'] : array();
                $facts['relations'] = count( $list );
                $facts['filled'] = $facts['relations'] > 0;
                break;
            case 'ezimage':
                $handler = $attribute->content();
                $original = is_object( $handler ) ? $handler->attribute( 'original' ) : null;
                $facts['filled'] = is_array( $original ) && !empty( $original['is_valid'] ) && !empty( $original['url'] );
                $facts['alt_text'] = $facts['filled'] && trim( (string) ( $original['alternative_text'] ?? '' ) ) !== '';
                break;
            default:
                $facts['filled'] = (bool) $attribute->hasContent();
        }
        return $facts;
    }

    /** Visible text after tags and whitespace, or an embed element. */
    private function hasVisibleText( $xml )
    {
        if ( preg_match( '/<(?:embed|embed-inline|ezembed|ezembedinline)[\s\/>]/i', $xml ) )
            return true;
        $text = html_entity_decode( strip_tags( $xml ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        return preg_replace( '/[\s\x{00A0}]+/u', '', $text ) !== '';
    }
}
