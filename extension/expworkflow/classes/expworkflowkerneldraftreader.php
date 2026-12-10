<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The real draft reader over the content kernel. D:add-workflow-integrations/5
 */
class expWorkflowKernelDraftReader implements expWorkflowDraftReader
{
    protected function map( expWorkflowInstance $instance )
    {
        $object = eZContentObject::fetch( (int) $instance->objectId );
        $version = $object ? $object->version( (int) $instance->version ) : false;
        return $version ? $version->dataMap() : array();
    }

    public function text( expWorkflowInstance $instance, $attribute )
    {
        $map = $this->map( $instance );
        if ( !isset( $map[$attribute] ) )
            return null;
        $content = $map[$attribute]->content();
        if ( is_object( $content ) && method_exists( $content, 'attribute' ) && $content->hasAttribute( 'output' ) )
            return trim( strip_tags( (string) $content->attribute( 'output' )->attribute( 'output_text' ) ) );
        return trim( strip_tags( (string) $map[$attribute]->toString() ) );
    }

    public function firstXmlTextAttribute( expWorkflowInstance $instance, $exclude )
    {
        foreach ( $this->map( $instance ) as $identifier => $attribute )
        {
            if ( $identifier !== $exclude && $attribute->attribute( 'data_type_string' ) === 'ezxmltext' )
                return (string) $identifier;
        }
        return '';
    }
}
