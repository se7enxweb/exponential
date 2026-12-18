<?php
/**
 * What a handler of an operation knows about the request it answers: the user (whose policies it reads through), how
 * the request signed in, the transport, and where it notes the cache tags of its answer.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiOperationCall
{
    const TRANSPORT_REST = 'rest';
    const TRANSPORT_GRAPHQL = 'graphql';
    const TRANSPORT_CONSOLE = 'console';

    /** @var array the normalised descriptor of the operation */
    public $operation;

    /** @var eZUser */
    public $user;

    /** @var expApiKey|null the API key the request signed in with */
    public $key;

    /** @var bool a public request (anonymous, or a public read key): never internal data */
    public $public;

    /** @var string one of the TRANSPORT_* constants */
    public $transport;

    /** @var bool signed in by a header (an API key or an OAuth token), not by a session cookie: no cross-site request */
    public $bearer = false;

    /** @var string scheme and host of the request ('' when unknown) */
    public $baseUrl;

    /**
     * @var expGraphQLContext|null the context of the GraphQL request a call over GraphQL belongs to (how it signed in,
     *      its HTTP method, form token, request id and audit), for a set that applies the GraphQL API's own rules;
     *      null over REST and in the console
     */
    public $context = null;

    /**
     * @var string|null the If-Match header of a REST request ('' or null: none); an operation that keeps versions of
     *      what it changes (a draft) refuses with 412 precondition_failed when it names none of them. GraphQL and the
     *      console send none.
     */
    public $ifMatch = null;

    /** @var string|null the ETag of what the operation answered about (a draft after the change), set by the handler */
    public $etag = null;

    /** @var string[] */
    protected $tags = array();

    /**
     * @param array $operation
     * @param eZUser $user
     * @param expApiKey|null $key
     * @param bool $public
     * @param string $transport
     * @param string $baseUrl
     */
    public function __construct( array $operation, eZUser $user, $key = null, $public = true, $transport = self::TRANSPORT_REST, $baseUrl = '' )
    {
        $this->operation = $operation;
        $this->user = $user;
        $this->key = $key;
        $this->public = (bool)$public;
        $this->transport = (string)$transport;
        $this->baseUrl = (string)$baseUrl;
    }

    /**
     * Datatypes never answered, whatever graphql.ini says: the second factor of a sign-in (sevenxauthentication2fa)
     * belongs to the web form only (doc/eng-us/headless/account.md), so a site's own HiddenDatatypeList[] cannot let it out.
     */
    const NEVER_DATATYPES = array( 'sevenxauthentication2fa' );

    /** @var array|null the field rules of graphql.ini (fieldRules()), per request */
    protected static $fieldRules = null;

    /**
     * The rules every operation that answers content fields applies, the same the GraphQL API applies (graphql.ini
     * [GraphQLSettings]): HiddenFieldList[] (<class>/<attribute>, or a star for every class) and HiddenDatatypeList[] (ezuser,
     * ezpassword and sevenxauthentication2fa by default) are never
     * answered, nor ever a datatype of NEVER_DATATYPES (the second factor); a field of a datatype of AnonymousHiddenDatatypeList[] (ezemail by default, also where the setting is
     * missing) is answered to signed-in requests only, unless AnonymousAllowedFieldList[] names it.
     *
     * @param array|null $rules tests: the rules instead of graphql.ini (null: forget the ones read)
     * @return array HiddenFieldList, HiddenDatatypeList, AnonymousHiddenDatatypeList, AnonymousAllowedFieldList
     */
    public static function fieldRules( $rules = false )
    {
        if ( $rules !== false )
            return self::$fieldRules = $rules === null ? null : $rules + self::defaultFieldRules();
        if ( self::$fieldRules === null )
        {
            $rules = self::defaultFieldRules();
            if ( class_exists( 'eZINI' ) && eZINI::exists( 'graphql.ini' ) )
            {
                $ini = eZINI::instance( 'graphql.ini' );
                foreach ( array_keys( $rules ) as $name )
                {
                    if ( $ini->hasVariable( 'GraphQLSettings', $name ) )
                        $rules[$name] = array_values( array_filter( array_map( 'strval', (array)$ini->variable( 'GraphQLSettings', $name ) ), 'strlen' ) );
                }
            }
            self::$fieldRules = $rules;
        }
        return self::$fieldRules;
    }

    /** @return array the rules where graphql.ini says nothing */
    protected static function defaultFieldRules()
    {
        return array( 'HiddenFieldList' => array(), 'HiddenDatatypeList' => array( 'ezuser', 'ezpassword', 'sevenxauthentication2fa' ),
                      'AnonymousHiddenDatatypeList' => array( 'ezemail' ), 'AnonymousAllowedFieldList' => array() );
    }

    /**
     * Whether a content field may be answered (pure apart from fieldRules()).
     *
     * @param string $class the class identifier
     * @param string $attribute the attribute identifier
     * @param string $datatype
     * @param bool $signedIn the request is signed in (not anonymous, not a public read key)
     * @param array|null $rules null: fieldRules()
     * @return bool
     */
    public static function fieldShown( $class, $attribute, $datatype, $signedIn, $rules = null )
    {
        $rules = $rules === null ? self::fieldRules() : $rules + self::defaultFieldRules();
        $named = function ( array $list ) use ( $class, $attribute ) {
            return in_array( $class . '/' . $attribute, $list, true ) || in_array( '*/' . $attribute, $list, true );
        };
        if ( in_array( (string)$datatype, self::NEVER_DATATYPES, true ) )
            return false;
        if ( in_array( (string)$datatype, $rules['HiddenDatatypeList'], true ) || $named( $rules['HiddenFieldList'] ) )
            return false;
        if ( !$signedIn && in_array( (string)$datatype, $rules['AnonymousHiddenDatatypeList'], true ) && !$named( $rules['AnonymousAllowedFieldList'] ) )
            return false;
        return true;
    }

    /**
     * @return bool this request is signed in: not anonymous and not a public read key (the console is)
     */
    public function signedIn()
    {
        return $this->transport === self::TRANSPORT_CONSOLE || ( !$this->public && !$this->user->isAnonymous() );
    }

    /**
     * Whether this request may be answered a field of an object (fieldShown() with the request's sign-in).
     *
     * @param eZContentObjectAttribute $attribute
     * @param string|null $class the class identifier (null: the attribute's object's)
     * @return bool
     */
    public function showsField( $attribute, $class = null )
    {
        if ( $class === null )
        {
            $object = $attribute->attribute( 'object' );
            $class = $object instanceof eZContentObject ? (string)$object->attribute( 'class_identifier' ) : '';
        }
        return self::fieldShown( $class, (string)$attribute->attribute( 'contentclass_attribute_identifier' ),
                                 (string)$attribute->attribute( 'data_type_string' ), $this->signedIn() );
    }

    /**
     * @param string[] $tags cache tags of the answer (X-Exponential-Cache-Tags)
     */
    public function addTags( array $tags )
    {
        foreach ( $tags as $tag )
            $this->tags[(string)$tag] = true;
    }

    /**
     * @return string[]
     */
    public function cacheTags()
    {
        return array_keys( $this->tags );
    }
}

?>
