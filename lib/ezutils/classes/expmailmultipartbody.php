<?php
/**
 * File containing the expMailMultipartBody class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/**
 * A multipart body that is already built (its parts, separated by the boundary, as text) for the transports that send
 * the ezcMail object (SMTP).
 *
 * eZMail::setContentType( 'multipart/alternative', ..., $boundary ) with a prepared body used to keep an ezcMailText
 * with the sub type "alternative": ezcMail wrote "Content-Type: text/alternative; charset=..." without the boundary,
 * and mail clients showed an empty message with unknown attachments. The sendmail and file transports build that
 * header from eZMail::headers() and were right. This part writes "Content-Type: multipart/<sub type>;
 * boundary="<boundary>"" and the body as it was given, only with the line breaks of the mail.
 */
class expMailMultipartBody extends ezcMailText
{
    /**
     * The boundary of the parts in the body, without the leading "--".
     *
     * @var string
     */
    public $boundary = '';

    /**
     * More parameters of the Content-Type header (name => value), e.g. protocol of multipart/encrypted.
     *
     * @var array
     */
    public $parameters = array();

    /**
     * The main type: multipart (the default), or another one for a prepared single part (application/pkcs7-mime of
     * S/MIME, whose body is already base64).
     *
     * @var string
     */
    public $mainType = 'multipart';

    /**
     * @param string $text the prepared body: preamble, parts and closing boundary
     * @param string $subType alternative, mixed, related ...
     * @param string $boundary
     * @param string $charset the charset of the text (the parts say their own)
     * @param string $encoding 7bit, 8bit or binary (a multipart body is never encoded as a whole, RFC 2045 6.4)
     */
    public function __construct( $text, $subType, $boundary, $charset = 'us-ascii', $encoding = ezcMail::EIGHT_BIT )
    {
        parent::__construct( $text, $charset, self::identityEncoding( $encoding ) );
        $this->subType = $subType;
        $this->boundary = $boundary;
    }

    /**
     * The boundary without the characters RFC 2046 5.1.1 does not allow in it (also line breaks and quotes, so it
     * cannot end the header).
     *
     * @param string $boundary
     * @return string
     */
    public static function cleanBoundary( $boundary )
    {
        return substr( preg_replace( "/[^A-Za-z0-9'()+_,\\-.\\/:=? ]/", '', (string)$boundary ), 0, 70 );
    }

    /**
     * @param string $encoding
     * @return string 7bit, 8bit or binary; 8bit for anything else
     */
    private static function identityEncoding( $encoding )
    {
        $encoding = strtolower( trim( (string)$encoding ) );
        return in_array( $encoding, array( ezcMail::SEVEN_BIT, ezcMail::EIGHT_BIT, ezcMail::BINARY ), true ) ? $encoding : ezcMail::EIGHT_BIT;
    }

    /**
     * The headers of the part: Content-Type multipart/<sub type> with the boundary, and Content-Transfer-Encoding.
     *
     * @return string
     */
    public function generateHeaders()
    {
        $subType = preg_replace( '/[^A-Za-z0-9!#$&^_.+-]/', '', (string)$this->subType );
        $parameters = '';
        foreach ( (array)$this->parameters as $name => $value )
        {
            $name = preg_replace( '/[^A-Za-z0-9!#$&^_.+-]/', '', (string)$name );
            if ( $name !== '' )
                $parameters .= '; ' . $name . '="' . str_replace( array( '"', "\r", "\n" ), '', (string)$value ) . '"';
        }
        $mainType = preg_replace( '/[^a-z0-9.+-]/', '', strtolower( (string)$this->mainType ) );
        if ( $mainType === '' || $mainType === 'multipart' )
        {
            $this->setHeader( 'Content-Type', 'multipart/' . ( $subType !== '' ? $subType : 'mixed' ) .
                                              '; boundary="' . self::cleanBoundary( $this->boundary ) . '"' . $parameters );
            $this->setHeader( 'Content-Transfer-Encoding', self::identityEncoding( $this->encoding ) );
        }
        else
        {
            // a prepared single part: its encoding is what the body already is (base64 of S/MIME)
            $this->setHeader( 'Content-Type', $mainType . '/' . $subType . $parameters );
            $this->setHeader( 'Content-Transfer-Encoding', strtolower( (string)$this->encoding ) === 'base64' ? 'base64' : self::identityEncoding( $this->encoding ) );
        }
        // the headers of ezcMailPart (Content-Disposition and the headers set on the part), not the text/* ones of
        // ezcMailText
        return ezcMailPart::generateHeaders();
    }

    /**
     * The body as it was given, with the line breaks of the mail.
     *
     * @return string
     */
    public function generateBody()
    {
        return preg_replace( "/\r\n|\r|\n/", ezcMailTools::lineBreak(), (string)$this->text );
    }
}

?>
