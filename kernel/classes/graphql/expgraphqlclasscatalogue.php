<?php
/**
 * The content classes the GraphQL schema is generated from: every defined class with its attributes, as plain
 * arrays, filtered by graphql.ini (ClassList[], ExcludedClassList[], HiddenFieldList[], HiddenDatatypeList[]), each
 * attribute marked with whether anonymous requests read it (AnonymousHiddenDatatypeList[], AnonymousAllowedFieldList[]).
 *
 * A class:     array( 'id', 'identifier', 'name', 'description', 'container', 'attributes' => array( <attribute>, ... ) )
 * An attribute: array( 'id', 'identifier', 'datatype', 'name', 'description', 'required', 'translatable', 'searchable',
 *              'options', 'deprecated', 'anonymous' ) (options: the choices of a selection, id => name; deprecated: the
 *              reason of graphql.ini DeprecatedFieldList[<class>/<attribute>], absent when the field is not deprecated;
 *              anonymous: false when an anonymous request reads the field as null, an e-mail address by default;
 *              retired: true for a field removed from the class that stays deprecated until the next release,
 *              expContentApiRetiredFields)
 *
 * The same catalogue makes the GraphQL schema and the OpenAPI document of the content API (one contract, two formats).
 * readableBy() narrows it to what a user may read (the classes of the user's content/read policies; for a public
 * request never the internal classes), by one rule for both.
 *
 * container, translatable and searchable came later: a catalogue without them (a fixture, a cache file of an older
 * version) reads as false, true and true.
 *
 * fromDatabase() reads the classes; filter() and the rest need no database, so a test builds the schema from a
 * fixture catalogue.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLClassCatalogue
{
    /** @var array class identifier => class */
    protected $classes;

    /**
     * @param array $classes a list of classes (see the class comment)
     */
    public function __construct( array $classes )
    {
        $this->classes = array();
        foreach ( $classes as $class )
            $this->classes[(string)$class['identifier']] = $class;
    }

    /**
     * The defined classes of the database, filtered by graphql.ini.
     *
     * @return self
     */
    public static function fromDatabase()
    {
        $classes = array();
        foreach ( eZContentClass::fetchList( eZContentClass::VERSION_STATUS_DEFINED, true ) as $class )
        {
            $attributes = array();
            foreach ( $class->fetchAttributes() as $classAttribute )
            {
                $datatype = (string)$classAttribute->attribute( 'data_type_string' );
                $options = array();
                if ( $datatype === 'ezselection' )
                {
                    $content = $classAttribute->content();
                    if ( is_array( $content ) && isset( $content['options'] ) && is_array( $content['options'] ) )
                    {
                        foreach ( $content['options'] as $option )
                            $options[(int)$option['id']] = (string)$option['name'];
                    }
                }
                $attributes[] = array( 'id' => (int)$classAttribute->attribute( 'id' ),
                                       'identifier' => (string)$classAttribute->attribute( 'identifier' ),
                                       'datatype' => $datatype,
                                       'name' => (string)$classAttribute->attribute( 'name' ),
                                       'description' => (string)$classAttribute->attribute( 'description' ),
                                       'required' => (bool)$classAttribute->attribute( 'is_required' ),
                                       'translatable' => (bool)$classAttribute->attribute( 'can_translate' ),
                                       'searchable' => (bool)$classAttribute->attribute( 'is_searchable' ),
                                       'options' => $options );
            }
            $classes[] = array( 'id' => (int)$class->attribute( 'id' ),
                                'identifier' => (string)$class->attribute( 'identifier' ),
                                'name' => (string)$class->attribute( 'name' ),
                                'description' => (string)$class->attribute( 'description' ),
                                'container' => (bool)$class->attribute( 'is_container' ),
                                'attributes' => $attributes );
        }
        // fields removed from a class stay, deprecated and null, until the installation's next release
        if ( class_exists( 'expContentApiRetiredFields' ) )
            $classes = expContentApiRetiredFields::mergeInto( $classes, expContentApiRetiredFields::current() );
        return self::filtered( $classes, self::settings() );
    }

    /**
     * The classes of fromDatabase(), from a cache file when it is current: one file per siteaccess, filter
     * settings, languages and class change (the expiry class-identifier-cache, set whenever a class is stored). A
     * PHP file that OPcache keeps, so a request reads no class from the database. A new file is written under a new
     * name, never over one a worker may have cached.
     *
     * @return self
     */
    public static function cached()
    {
        $handler = eZExpiryHandler::instance();
        $classTime = $handler->hasTimestamp( 'class-identifier-cache' ) ? (int)$handler->timestamp( 'class-identifier-cache' ) : 0;
        $retired = class_exists( 'expContentApiRetiredFields' ) ? expContentApiRetiredFields::current() : array();
        $key = substr( sha1( json_encode( array( 5, expGraphQL::currentSiteAccess(), self::settings(), $classTime, $retired,
                                                 array_values( (array)eZContentLanguage::prioritizedLanguageCodes() ) ) ) ), 0, 20 );
        $dir = self::cacheDirectory();
        $file = $dir . '/catalogue-' . $key . '.php';
        if ( is_file( $file ) )
        {
            $classes = include $file;
            if ( is_array( $classes ) )
                return new self( $classes );
        }
        $catalogue = self::fromDatabase();
        // the classes changed (or the settings): no answer made with the old schema stays
        expGraphQLResponseCache::expireIfAvailable();
        eZFile::create( basename( $file ), $dir, "<?php\n// GraphQL class catalogue, generated; removed by ezcache --clear-id=graphql\nreturn " .
                                                 var_export( array_values( $catalogue->classes() ), true ) . ";\n", true );
        return $catalogue;
    }

    /**
     * @return string the directory of the GraphQL caches of the siteaccess (var/<site>/cache/graphql)
     */
    public static function cacheDirectory()
    {
        return eZSys::cacheDirectory() . '/graphql';
    }

    /**
     * The filter settings of graphql.ini. AnonymousHiddenDatatypeList and AnonymousAllowedFieldList only when the
     * settings have them (a graphql.ini without them keeps the default of filtered(): e-mail addresses hidden).
     *
     * @return array ClassList, ExcludedClassList, HiddenFieldList, HiddenDatatypeList, AnonymousHiddenDatatypeList,
     *               AnonymousAllowedFieldList
     */
    public static function settings()
    {
        $settings = array();
        foreach ( array( 'ClassList', 'ExcludedClassList', 'HiddenFieldList', 'HiddenDatatypeList' ) as $name )
            $settings[$name] = expGraphQL::listSetting( $name );
        $settings['DeprecatedFieldList'] = self::deprecations();
        foreach ( array( 'AnonymousHiddenDatatypeList', 'AnonymousAllowedFieldList' ) as $name )
        {
            if ( expGraphQL::ini()->hasVariable( 'GraphQLSettings', $name ) )
                $settings[$name] = expGraphQL::listSetting( $name );
        }
        return $settings;
    }

    /**
     * @return array <class>/<attribute> (or * /<attribute>) => reason: graphql.ini DeprecatedFieldList[]
     */
    public static function deprecations()
    {
        $list = expGraphQL::setting( 'DeprecatedFieldList', array() );
        $deprecated = array();
        foreach ( is_array( $list ) ? $list : array() as $field => $reason )
        {
            if ( is_string( $field ) && strpos( $field, '/' ) !== false && trim( (string)$reason ) !== '' )
                $deprecated[trim( $field )] = trim( (string)$reason );
        }
        ksort( $deprecated );
        return $deprecated;
    }

    /**
     * @param array $classes a list of classes
     * @param array $settings ClassList, ExcludedClassList, HiddenFieldList, HiddenDatatypeList, AnonymousHiddenDatatypeList
     *                        (default: ezemail), AnonymousAllowedFieldList (each a list)
     * @return self the classes the schema shows, with the attributes it shows
     */
    public static function filtered( array $classes, array $settings )
    {
        $settings += array( 'ClassList' => array(), 'ExcludedClassList' => array(), 'HiddenFieldList' => array(), 'HiddenDatatypeList' => array(),
                            'DeprecatedFieldList' => array(), 'AnonymousHiddenDatatypeList' => array( 'ezemail' ), 'AnonymousAllowedFieldList' => array() );
        $kept = array();
        foreach ( $classes as $class )
        {
            if ( !self::isExposedIdentifier( $class['identifier'], $settings ) )
                continue;
            $attributes = array();
            foreach ( $class['attributes'] as $attribute )
            {
                if ( in_array( $attribute['datatype'], $settings['HiddenDatatypeList'], true )
                     || in_array( $class['identifier'] . '/' . $attribute['identifier'], $settings['HiddenFieldList'], true )
                     || in_array( '*/' . $attribute['identifier'], $settings['HiddenFieldList'], true ) )
                    continue;
                // a field on its way out: still there, marked deprecated in both formats until it is removed
                foreach ( array( $class['identifier'] . '/' . $attribute['identifier'], '*/' . $attribute['identifier'] ) as $key )
                {
                    if ( isset( $settings['DeprecatedFieldList'][$key] ) )
                    {
                        $attribute['deprecated'] = (string)$settings['DeprecatedFieldList'][$key];
                        break;
                    }
                }
                $attribute['anonymous'] = !in_array( $attribute['datatype'], $settings['AnonymousHiddenDatatypeList'], true )
                                          || in_array( $class['identifier'] . '/' . $attribute['identifier'], $settings['AnonymousAllowedFieldList'], true )
                                          || in_array( '*/' . $attribute['identifier'], $settings['AnonymousAllowedFieldList'], true );
                $attributes[] = $attribute;
            }
            $class['attributes'] = $attributes;
            $kept[] = $class;
        }
        return new self( $kept );
    }

    /**
     * @param string $identifier
     * @param array $settings ClassList and ExcludedClassList
     * @return bool the class is in the schema
     */
    public static function isExposedIdentifier( $identifier, array $settings )
    {
        if ( !empty( $settings['ClassList'] ) )
            return in_array( $identifier, $settings['ClassList'], true );
        return empty( $settings['ExcludedClassList'] ) || !in_array( $identifier, $settings['ExcludedClassList'], true );
    }

    /** The classes a public request (anonymous, or a public read key) never sees, whatever ClassList[] says. */
    const INTERNAL_CLASSES = array( 'user', 'user_group', 'common_ini_settings', 'template_look' );

    /** The datatypes whose classes a public request never sees (accounts, passwords). */
    const INTERNAL_DATATYPES = array( 'ezuser', 'ezpassword' );

    /**
     * The classes a user may read, by one rule for the GraphQL API (contentClasses, the SDL) and the content REST API
     * (the OpenAPI document, /classes): the classes of the user's content/read policies (a policy without a Class
     * limitation allows every class). A public request (anonymous, or a public read key) never sees the internal
     * classes (INTERNAL_CLASSES, graphql.ini ExcludedClassList[] even when ClassList[] names them, and any class with an
     * account or password attribute).
     *
     * @param eZUser|null $user null: every class (the console)
     * @param bool $public a public request
     * @return self
     */
    public function readableBy( $user, $public )
    {
        $allowed = $user instanceof eZUser ? self::readableClassIds( $user ) : true;
        $excluded = $public ? array_merge( self::INTERNAL_CLASSES, expGraphQL::listSetting( 'ExcludedClassList' ) ) : array();
        $kept = array();
        foreach ( $this->classes as $identifier => $class )
        {
            if ( $allowed !== true && !in_array( isset( $class['id'] ) ? (int)$class['id'] : 0, $allowed, true ) )
                continue;
            if ( $public )
            {
                if ( in_array( (string)$identifier, $excluded, true ) )
                    continue;
                foreach ( $class['attributes'] as $attribute )
                {
                    if ( in_array( $attribute['datatype'], self::INTERNAL_DATATYPES, true ) )
                        continue 2;
                }
            }
            $kept[] = $class;
        }
        return new self( $kept );
    }

    /**
     * @param eZUser $user
     * @return int[]|true the class ids of the user's content/read policies, true for every class
     */
    public static function readableClassIds( eZUser $user )
    {
        $access = $user->hasAccessTo( 'content', 'read' );
        if ( $access['accessWord'] === 'yes' )
            return true;
        if ( $access['accessWord'] !== 'limited' || empty( $access['policies'] ) )
            return array();
        $ids = array();
        foreach ( (array)$access['policies'] as $limitations )
        {
            if ( !is_array( $limitations ) || !isset( $limitations['Class'] ) )
                return true;
            foreach ( (array)$limitations['Class'] as $id )
                $ids[(int)$id] = true;
        }
        return array_keys( $ids );
    }

    /**
     * @param array $attribute an attribute of the catalogue
     * @return bool anonymous requests read the field (an attribute without the key, not filtered by filtered(): every
     *              datatype but an e-mail address)
     */
    public static function isAnonymousReadable( array $attribute )
    {
        if ( !isset( $attribute['anonymous'] ) )
            return !isset( $attribute['datatype'] ) || $attribute['datatype'] !== 'ezemail';
        return (bool)$attribute['anonymous'];
    }

    /**
     * @return array class identifier => class
     */
    public function classes()
    {
        return $this->classes;
    }

    /**
     * @param string $identifier
     * @return array|null
     */
    public function classByIdentifier( $identifier )
    {
        return isset( $this->classes[$identifier] ) ? $this->classes[$identifier] : null;
    }

    /**
     * @return string[] the identifiers of the classes in the schema
     */
    public function identifiers()
    {
        return array_keys( $this->classes );
    }

    /**
     * @return string a short hash of the classes and attributes (the schema changes when it changes)
     */
    public function hash()
    {
        $parts = array();
        foreach ( $this->classes as $identifier => $class )
        {
            $attributes = array();
            foreach ( $class['attributes'] as $attribute )
                $attributes[] = $attribute['identifier'] . ':' . $attribute['datatype'] . ( empty( $attribute['options'] ) ? '' : ':' . implode( ',', array_keys( $attribute['options'] ) ) )
                                . ( isset( $attribute['deprecated'] ) ? ':deprecated' : '' )
                                . ( self::isAnonymousReadable( $attribute ) ? '' : ':signed-in' );
            $parts[] = $identifier . '(' . implode( ' ', $attributes ) . ')';
        }
        sort( $parts );
        return substr( sha1( implode( "\n", $parts ) ), 0, 12 );
    }
}

?>
