<?php
/**
 * File containing the expOutlineEmailHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * An e-mail address (ezemail): private, left out, unless layout.ini [OutlineDatatypes] PublicEmailAttributes[] names
 * the class attribute (<class identifier>/<attribute identifier>, a contact address); then "Name: address" linking to
 * mailto:.
 *
 * @package kernel
 */
class expOutlineEmailHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $public = (array)$outline->setting( 'public_emails' );
        if ( !$public )
            return null;
        $classAttribute = $attribute->contentClassAttribute();
        $class = $classAttribute ? eZContentClass::fetch( (int)$classAttribute->attribute( 'contentclass_id' ) ) : null;
        $key = ( $class ? $class->attribute( 'identifier' ) : '' ) . '/' . $attribute->attribute( 'contentclass_attribute_identifier' );
        if ( !in_array( $key, $public, true ) )
            return null;
        $email = trim( (string)$attribute->attribute( 'data_text' ) );
        if ( $email === '' || !filter_var( $email, FILTER_VALIDATE_EMAIL ) )
            return null;
        return $outline->valueItem( $attribute, $email, 'mailto:' . $email );
    }
}

?>
