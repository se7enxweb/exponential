<?php
/**
 * File containing the expOutlineValueHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A value in a few words, "Name: value": ezinteger, ezfloat (in the locale's format), ezprice (with the locale's
 * currency), ezboolean (Yes or No), ezselection and ezcountry (the names of the options chosen), eztime.
 *
 * @package kernel
 */
class expOutlineValueHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        return $outline->valueItem( $attribute, $this->value( $attribute, $outline ) );
    }

    /**
     * @param eZContentObjectAttribute $attribute
     * @param expNodeContentOutline    $outline
     * @return string
     */
    public function value( $attribute, expNodeContentOutline $outline )
    {
        switch ( (string)$attribute->attribute( 'data_type_string' ) )
        {
            case 'ezinteger':
                return (string)(int)$attribute->attribute( 'data_int' );
            case 'ezfloat':
                $value = (float)$attribute->attribute( 'data_float' );
                return class_exists( 'eZLocale' ) ? (string)eZLocale::instance()->formatNumber( $value ) : (string)$value;
            case 'ezprice':
                $content = $attribute->content();
                $price = is_object( $content ) && $content->hasAttribute( 'price' ) ? (float)$content->attribute( 'price' ) : (float)$attribute->attribute( 'data_float' );
                return class_exists( 'eZLocale' ) ? (string)eZLocale::instance()->formatCurrency( $price ) : number_format( $price, 2 );
            case 'ezboolean':
                return $outline->translate( $attribute->attribute( 'data_int' ) ? 'Yes' : 'No' );
            case 'eztime':
                $time = (int)$attribute->attribute( 'data_int' );
                return sprintf( '%02d:%02d', intdiv( $time, 3600 ) % 24, intdiv( $time, 60 ) % 60 );
            case 'ezselection':
            case 'ezcountry':
                $dataType = $attribute->dataType();
                $title = $dataType ? $dataType->title( $attribute ) : '';
                return is_scalar( $title ) ? (string)$title : '';
        }
        $text = $attribute->toString();
        return is_scalar( $text ) ? (string)$text : '';
    }
}

?>
