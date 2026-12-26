<?php
/**
 * The custom tag registry (doc/eng-us/features/6.0/custom-tag-library.md): every custom tag of content.ini, read from
 * the compiled tag cache, so a request loads only the definitions of the tags it renders or offers.
 *
 *   $registry = expCustomTagRegistry::instance();
 *   $registry->definition( 'callout' );                    // expCustomTagDefinition|null, by its own name
 *   $registry->resolve( 'Ausklappbarer_Textabschnitt' );   // follows an alias: the collapsible_section definition
 *   $registry->canonicalName( 'Ausklappbarer_Textabschnitt' );   // 'collapsible_section'
 *   $registry->isOffered( 'callout', 'article/body' );     // offered to editors for new content here?
 *   $registry->structure( $xml );                          // the custom tags of a text as data (API, feeds)
 *
 * Enabling only decides what editors are offered for new content. Stored content always renders, whatever is
 * switched off, so switching a tag off never breaks a page.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagRegistry
{
    /** @var expCustomTagRegistry[] by settings key */
    protected static $instances = array();

    /** @var array the compiled index */
    protected $index;

    /** @var array shard number => (name => definition array), the shards read so far */
    protected $shards = array();

    /** @var string|null the cache directory, null for a registry held only in memory */
    protected $directory;

    /** @var expCustomTagDefinition[] */
    protected $definitions = array();

    /** @var array name => bool, the answers of the role policy for the current user */
    protected $policyCache = array();

    /** @var array counters for stats() */
    protected $counters = array( 'shard_reads' => 0, 'compiled' => false );

    /**
     * @param array $index
     * @param string|null $directory
     * @param array $shards shards already in memory
     */
    final protected function __construct( array $index, $directory, array $shards = array() )
    {
        $this->index = $index;
        $this->directory = $directory;
        $this->shards = $shards;
    }

    /**
     * The registry of content.ini (the current siteaccess's unless an instance is given).
     *
     * @param eZINI|null $ini
     * @return expCustomTagRegistry
     */
    public static function instance( $ini = null )
    {
        if ( self::$replacement !== null )
            return self::$replacement;
        $ini = $ini instanceof eZINI ? $ini : eZINI::instance( 'content.ini' );
        $key = spl_object_id( $ini ) . ':' . (int)$ini->LoadedAt . ':' . ( $ini->CacheFile ? $ini->CacheFile : '' );
        if ( isset( self::$instances[$key] ) )
            return self::$instances[$key];
        if ( count( self::$instances ) > 16 )
            self::$instances = array();

        // Settings changed in memory (eZINI::setVariable()) are not in the files the signature names: compiled for this
        // process only, never read from or written to the cache other processes share
        if ( !empty( $ini->ModifiedBlockValues ) )
        {
            $compiled = expCustomTagCompiler::compile( self::blocksOf( $ini ) );
            $registry = new static( $compiled['index'], null, $compiled['shards'] );
            $registry->counters['compiled'] = true;
            return self::$instances[$key] = $registry;
        }

        $signature = self::signature( $ini );
        $directory = self::cacheDirectory() . $signature;
        $index = self::readFile( $directory . '/index.php' );
        if ( is_array( $index ) && isset( $index['rev'] ) && $index['rev'] === expCustomTagCompiler::REVISION )
        {
            return self::$instances[$key] = new static( $index, $directory );
        }

        $compiled = expCustomTagCompiler::compile( self::blocksOf( $ini ) );
        $registry = new static( $compiled['index'], self::writeCache( $directory, $compiled ) ? $directory : null, $compiled['shards'] );
        $registry->counters['compiled'] = true;
        return self::$instances[$key] = $registry;
    }

    /**
     * A registry from settings given as an array, held only in memory (tests, previews of settings).
     *
     * @param array $blocks section => (name => value)
     * @return expCustomTagRegistry
     */
    public static function fromBlocks( array $blocks )
    {
        $compiled = expCustomTagCompiler::compile( $blocks );
        $registry = new static( $compiled['index'], null, $compiled['shards'] );
        $registry->counters['compiled'] = true;
        return $registry;
    }

    /**
     * Makes instance() answer with $registry (a preview of settings, a test), or as usual again with null.
     *
     * @param expCustomTagRegistry|null $registry
     */
    public static function replaceInstance( $registry )
    {
        self::$replacement = $registry instanceof expCustomTagRegistry ? $registry : null;
    }

    /** @var expCustomTagRegistry|null what instance() answers with instead of the settings' registry */
    protected static $replacement = null;

    /**
     * Forgets the registries of this process (after settings changed in it).
     */
    public static function resetInstances()
    {
        self::$instances = array();
        expCustomTagAssets::reset();
    }

    /**
     * The definition of a tag by its own name (no alias followed).
     *
     * @param string $name
     * @return expCustomTagDefinition|null null when content.ini does not list the tag
     */
    public function definition( $name )
    {
        $name = (string)$name;
        if ( $name === '' )
            return null;
        if ( array_key_exists( $name, $this->definitions ) )
            return $this->definitions[$name];
        $shard = $this->shard( expCustomTagCompiler::shardOf( $name, $this->index['shards'] ) );
        return $this->definitions[$name] = isset( $shard[$name] ) ? new expCustomTagDefinition( $shard[$name] ) : null;
    }

    /**
     * The definition of a tag, following an alias when the name itself is not defined.
     *
     * @param string $name
     * @return expCustomTagDefinition|null
     */
    public function resolve( $name )
    {
        $definition = $this->definition( $name );
        if ( $definition )
            return $definition;
        $canonical = $this->aliasTarget( $name );
        return $canonical === null ? null : $this->definition( $canonical );
    }

    /**
     * The tag an alias stands for, null when $name is not an alias (a defined tag is never an alias).
     *
     * @param string $name
     * @return string|null
     */
    public function aliasTarget( $name )
    {
        return isset( $this->index['aliases'][$name] ) ? $this->index['aliases'][$name] : null;
    }

    /**
     * The name a stored tag stands for: its own when defined, the target of its alias, or null.
     *
     * @param string $name
     * @return string|null
     */
    public function canonicalName( $name )
    {
        if ( $this->definition( $name ) )
            return (string)$name;
        return $this->aliasTarget( $name );
    }

    /** @return array alias => tag */
    public function aliases()
    {
        return $this->index['aliases'];
    }

    /** @return string[] the library tags the site offers before class attribute and role rules */
    public function offeredLibraryTags()
    {
        return $this->index['offered'];
    }

    /** @return array the enabling settings (mode, enabled, disabled, class_attributes, role_policy) */
    public function settings()
    {
        return $this->index['settings'];
    }

    /**
     * Whether editors are offered the tag for new content.
     *
     * A tag that is not a library tag is offered as it always was (IsHidden[] of the editors aside). A library tag
     * must be in the site's set (LibraryTagSet, EnabledLibraryTags[], DisabledLibraryTags[]), allowed for the
     * class attribute when ClassAttributeLibraryTags[<class>/<attribute>] names a list, and, with
     * LibraryRolePolicy=enabled, granted to the user by customtag/use.
     *
     * @param string $name
     * @param string|null $classAttribute <class identifier>/<attribute identifier>, null when not known
     * @param eZUser|false|null $user the current user when null, false to skip the role policy
     * @return bool
     */
    public function isOffered( $name, $classAttribute = null, $user = null, $context = null )
    {
        $definition = $this->definition( $name );
        if ( !$definition )
            return false;
        if ( !$definition->isLibrary() )
            return true;
        if ( !in_array( $name, $this->index['offered'], true ) )
            return false;
        $classAttributes = $this->index['settings']['class_attributes'];
        if ( $classAttribute !== null && isset( $classAttributes[$classAttribute] ) && !in_array( $name, $classAttributes[$classAttribute], true ) )
            return false;
        if ( $user !== false && $this->index['settings']['role_policy'] )
            return $this->userMay( 'use', $name, $user, $context );
        return true;
    }

    /**
     * The tags of $available that editors are not offered for new content (they stay editable where they are).
     *
     * @param string[] $available tag names, [CustomTagSettings] AvailableCustomTags[]
     * @param string|null $classAttribute
     * @param eZUser|false|null $user
     * @return string[]
     */
    public function hiddenTags( array $available, $classAttribute = null, $user = null, $context = null )
    {
        if ( $this->index['library_count'] === 0 )
            return array();
        $hidden = array();
        foreach ( $available as $name )
        {
            $definition = $this->definition( $name );
            if ( $definition && $definition->isLibrary() && !$this->isOffered( $name, $classAttribute, $user, $context ) )
                $hidden[] = (string)$name;
        }
        return $hidden;
    }

    /**
     * Whether a user may store a tag in new or changed content: always for a tag that is not trusted, and for a
     * trusted tag (raw HTML) only with customtag/trusted for it.
     *
     * @param string $name
     * @param eZUser|null $user
     * @return bool
     */
    public function mayStore( $name, $user = null, $context = null )
    {
        $definition = $this->resolve( $name );
        if ( !$definition || !$definition->isTrusted() )
            return true;
        return $this->userMay( 'trusted', $definition->name(), $user, $context );
    }

    /**
     * The role policy customtag/<function> with its Tag limitation.
     *
     * @param string $function use or trusted
     * @param string $name
     * @param eZUser|null $user
     * @return bool
     */
    public function userMay( $function, $name, $user = null, $context = null )
    {
        if ( !class_exists( 'eZUser' ) )
            return false;
        $user = $user instanceof eZUser ? $user : eZUser::currentUser();
        if ( !$user instanceof eZUser )
            return false;
        $context = is_array( $context ) ? $context : null;
        $key = $function . ':' . $user->attribute( 'contentobject_id' ) . ':' . $name . ':' . ( $context ? md5( serialize( $context ) ) : '' );
        if ( isset( $this->policyCache[$key] ) )
            return $this->policyCache[$key];
        $access = $user->hasAccessTo( 'customtag', $function );
        $allowed = false;
        if ( $access['accessWord'] === 'yes' )
            $allowed = true;
        else if ( $access['accessWord'] === 'limited' )
        {
            foreach ( $access['policies'] as $limitations )
            {
                if ( self::limitationsGrant( (array)$limitations, $name, $context ) )
                {
                    $allowed = true;
                    break;
                }
            }
        }
        return $this->policyCache[$key] = $allowed;
    }

    /**
     * Whether the limitations of one policy grant a tag in a context: Tag (the tag's name), Section (the section of
     * the content) and Subtree (a path the content is at or below). A Section or Subtree limitation grants nothing
     * when the context is not known.
     *
     * @param array $limitations name => values
     * @param string $name
     * @param array|null $context array( 'section' => <section id>, 'paths' => <path strings of the content's locations> )
     * @return bool
     */
    public static function limitationsGrant( array $limitations, $name, $context = null )
    {
        if ( isset( $limitations['Tag'] ) && !in_array( $name, (array)$limitations['Tag'], true ) )
            return false;
        if ( isset( $limitations['Section'] ) )
        {
            if ( !isset( $context['section'] ) || !in_array( (string)$context['section'], array_map( 'strval', (array)$limitations['Section'] ), true ) )
                return false;
        }
        if ( isset( $limitations['User_Subtree'] ) )
            $limitations['Subtree'] = array_merge( (array)( $limitations['Subtree'] ?? array() ), (array)$limitations['User_Subtree'] );
        if ( isset( $limitations['Subtree'] ) )
        {
            $inside = false;
            foreach ( isset( $context['paths'] ) ? (array)$context['paths'] : array() as $path )
            {
                foreach ( (array)$limitations['Subtree'] as $subtree )
                {
                    if ( $subtree !== '' && strpos( (string)$path, (string)$subtree ) === 0 )
                    {
                        $inside = true;
                        break 2;
                    }
                }
            }
            if ( !$inside )
                return false;
        }
        return true;
    }

    /**
     * The context of the custom tag policies for a content object: its section and the paths of its locations.
     *
     * @param eZContentObject|mixed $object
     * @return array|null
     */
    public static function contextOf( $object )
    {
        if ( !class_exists( 'eZContentObject' ) || !$object instanceof eZContentObject )
            return null;
        $paths = array();
        foreach ( (array)$object->assignedNodes( false ) as $node )
        {
            if ( isset( $node['path_string'] ) )
                $paths[] = $node['path_string'];
        }
        return array( 'section' => (int)$object->attribute( 'section_id' ), 'paths' => $paths );
    }

    /**
     * The values of the Tag limitation of the customtag policies: every library tag (module.php).
     *
     * @return array list of array( 'name' => label, 'id' => tag )
     */
    public static function limitationValues()
    {
        $registry = self::instance();
        $values = array();
        foreach ( $registry->libraryDefinitions() as $definition )
            $values[] = array( 'name' => $definition->translatedLabel() . ' (' . $definition->name() . ')', 'id' => $definition->name() );
        usort( $values, function ( $a, $b ) { return strcmp( $a['name'], $b['name'] ); } );
        return $values;
    }

    /**
     * Every library tag definition (reads every shard: for catalogs and administration, not for page views).
     *
     * @return expCustomTagDefinition[] by name
     */
    public function libraryDefinitions()
    {
        $out = array();
        for ( $n = 0; $n < $this->index['shards']; $n++ )
        {
            foreach ( $this->shard( $n ) as $name => $data )
            {
                if ( !empty( $data['library'] ) )
                    $out[$name] = isset( $this->definitions[$name] ) ? $this->definitions[$name] : ( $this->definitions[$name] = new expCustomTagDefinition( $data ) );
            }
        }
        ksort( $out );
        return $out;
    }

    /**
     * The custom tags of a rich text as data, in document order, nested tags as children: for the APIs and feeds
     * (decision: structured + HTML). Every attribute of a library tag is typed and validated.
     *
     * @param string|DOMDocument $xml the stored XML
     * @return array list of array( name, tag, library, inline, attributes, errors, text, children )
     */
    public function structure( $xml )
    {
        $dom = $this->document( $xml );
        if ( !$dom )
            return array();
        return $this->structureOf( $dom->documentElement );
    }

    /**
     * structure() in the form the REST and GraphQL APIs give: attributes as a list of name, type and value, each
     * value a string (true/false, the ISO date, the number) or null.
     *
     * @param string|DOMDocument $xml
     * @return array list of array( name, tag, library, inline, attributes, errors, text, children )
     */
    public function apiStructure( $xml )
    {
        return self::apiForm( $this->structure( $xml ) );
    }

    /**
     * @param array $structure structure()
     * @return array
     */
    public static function apiForm( array $structure )
    {
        $out = array();
        foreach ( $structure as $tag )
        {
            $attributes = array();
            foreach ( $tag['attributes'] as $name => $attribute )
            {
                $value = $attribute['value'];
                if ( is_bool( $value ) )
                    $value = $value ? 'true' : 'false';
                else if ( is_array( $value ) )
                    $value = isset( $value['iso'] ) ? $value['iso'] : null;
                else if ( $value !== null )
                    $value = (string)$value;
                $attributes[] = array( 'name' => (string)$name, 'type' => $attribute['type'], 'value' => $value );
            }
            $out[] = array( 'name' => $tag['name'], 'tag' => $tag['tag'], 'library' => $tag['library'], 'inline' => $tag['inline'],
                            'attributes' => $attributes, 'errors' => $tag['errors'], 'text' => $tag['text'],
                            'children' => self::apiForm( $tag['children'] ) );
        }
        return $out;
    }

    /**
     * The text a search index gets from the custom tags of a rich text beyond their content: the values of the
     * attributes each library tag names in SearchText[]. '' when no tag names any.
     *
     * @param string|DOMDocument $xml
     * @return string
     */
    public function searchText( $xml )
    {
        if ( $this->index['library_count'] === 0 || ( is_string( $xml ) && strpos( $xml, '<custom' ) === false ) )
            return '';
        $dom = $this->document( $xml );
        if ( !$dom )
            return '';
        $parts = array();
        foreach ( $dom->getElementsByTagName( 'custom' ) as $element )
        {
            $definition = $this->resolve( $element->getAttribute( 'name' ) );
            if ( !$definition || !$definition->isLibrary() || !$definition->get( 'search_text' ) )
                continue;
            $values = $definition->storedValues( self::storedAttributes( $element ) );
            foreach ( $definition->get( 'search_text' ) as $attributeName )
            {
                if ( isset( $values[$attributeName] ) && trim( $values[$attributeName] ) !== '' )
                    $parts[] = expCustomTagEscaper::text( $values[$attributeName] );
            }
        }
        return trim( implode( ' ', $parts ) );
    }

    /**
     * Facts about the registry and this request's use of it.
     *
     * @return array
     */
    public function stats()
    {
        return array( 'tags' => $this->index['tag_count'], 'library' => $this->index['library_count'],
                      'aliases' => count( $this->index['aliases'] ), 'offered' => count( $this->index['offered'] ),
                      'shards' => $this->index['shards'], 'shards_loaded' => count( $this->shards ),
                      'shard_reads' => $this->counters['shard_reads'], 'compiled' => $this->counters['compiled'],
                      'directory' => $this->directory );
    }

    /**
     * The custom attributes of a stored custom element (custom:<name> attributes), by name.
     *
     * @param DOMElement $element
     * @return array
     */
    public static function storedAttributes( DOMElement $element )
    {
        $out = array();
        foreach ( $element->attributes as $attribute )
        {
            if ( $attribute->namespaceURI === 'http://ez.no/namespaces/ezpublish3/custom/' || $attribute->prefix === 'custom' )
                $out[$attribute->localName] = $attribute->value;
        }
        return $out;
    }

    /**
     * The directory below which the compiled caches are kept (var/cache/customtags/).
     *
     * @return string with a trailing slash
     */
    public static function cacheDirectory()
    {
        return dirname( rtrim( eZINI::configCacheDirectory(), '/' ) ) . '/customtags/';
    }

    /**
     * eZXMLSchema's Schema['custom']['customAttributes'] for a tag list: for every listed tag its CustomAttributes[]
     * (an empty array when it has none), exactly as eZXMLSchema builds it from content.ini, kept in the compiled
     * cache so a library of thousands of tags gives it with one include.
     *
     * @param eZINI $ini content.ini
     * @param array $tagList [CustomTagSettings] AvailableCustomTags[]
     * @return array tag name => attribute names
     */
    public static function schemaCustomAttributes( eZINI $ini, array $tagList )
    {
        $file = self::cacheDirectory() . self::signature( $ini ) . '/schema-' . md5( count( $tagList ) . "\n" . implode( "\n", $tagList ) ) . '.php';
        $cached = self::readFile( $file );
        if ( is_array( $cached ) )
            return $cached;
        $attributes = array();
        foreach ( $tagList as $tag )
        {
            $avail = $ini->hasVariable( $tag, 'CustomAttributes' ) ? $ini->variable( $tag, 'CustomAttributes' ) : array();
            $attributes[$tag] = is_array( $avail ) && count( $avail ) ? $avail : array();
        }
        if ( is_dir( dirname( $file ) ) || eZDir::mkdir( dirname( $file ), false, true ) )
            self::writeFile( $file, $attributes );
        return $attributes;
    }

    /**
     * Removes every compiled cache (ezcache --clear-id=customtags, and with --clear-tag=ini).
     */
    public static function clearCache( $cacheItem = null )
    {
        $directory = self::cacheDirectory();
        if ( is_dir( $directory ) )
            eZDir::recursiveDelete( $directory, false );
        self::resetInstances();
    }

    // -------------------------------------------------------------------------------------------------------------

    /**
     * @param int $n
     * @return array name => definition array
     */
    protected function shard( $n )
    {
        if ( isset( $this->shards[$n] ) )
            return $this->shards[$n];
        $data = $this->directory === null ? array() : self::readFile( $this->directory . '/shard-' . $n . '.php' );
        $this->counters['shard_reads']++;
        return $this->shards[$n] = is_array( $data ) ? $data : array();
    }

    /**
     * @param DOMElement $parent
     * @return array
     */
    protected function structureOf( DOMElement $parent )
    {
        $out = array();
        foreach ( $parent->childNodes as $child )
        {
            if ( !$child instanceof DOMElement )
                continue;
            if ( $child->localName !== 'custom' )
            {
                $out = array_merge( $out, $this->structureOf( $child ) );
                continue;
            }
            $name = $child->getAttribute( 'name' );
            $definition = $this->resolve( $name );
            $stored = self::storedAttributes( $child );
            $attributes = array();
            $errors = array();
            if ( $definition && $definition->isLibrary() )
            {
                $values = $definition->storedValues( $stored );
                foreach ( $definition->attributes() as $attributeName => $attribute )
                {
                    $value = isset( $values[$attributeName] ) ? $values[$attributeName] : null;
                    $error = $attribute->validate( $value );
                    if ( $error !== null )
                        $errors[] = $error;
                    $typed = $attribute->normalize( $value );
                    if ( $attribute->type === 'html' && !$definition->isTrusted() )
                        $typed = $typed === null ? null : expCustomTagEscaper::text( $typed );
                    $attributes[$attributeName] = array( 'type' => $attribute->type, 'value' => $typed );
                }
            }
            else
            {
                foreach ( $stored as $attributeName => $value )
                    $attributes[$attributeName] = array( 'type' => 'text', 'value' => $value );
            }
            $out[] = array(
                'name' => $name,
                'tag' => $definition ? $definition->name() : null,
                'library' => $definition ? $definition->isLibrary() : false,
                'inline' => $definition ? $definition->inline() === true : false,
                'attributes' => $attributes,
                'errors' => $errors,
                'text' => expCustomTagEscaper::text( class_exists( 'eZXMLTextType' ) ? eZXMLTextType::concatTextContent( $child ) : $child->textContent ),
                'children' => $this->structureOf( $child ),
            );
        }
        return $out;
    }

    /**
     * @param string|DOMDocument $xml
     * @return DOMDocument|null
     */
    protected function document( $xml )
    {
        if ( $xml instanceof DOMDocument )
            return $xml->documentElement ? $xml : null;
        if ( !is_string( $xml ) || trim( $xml ) === '' )
            return null;
        $dom = new DOMDocument( '1.0', 'utf-8' );
        $previous = libxml_use_internal_errors( true );
        $ok = $dom->loadXML( $xml, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        return $ok && $dom->documentElement ? $dom : null;
    }

    /**
     * What decides whether the compiled cache is current: the settings files content.ini is read from (names and
     * times), the override directories, the compiled structure's revision and the [CustomTagSettings] values as they
     * are in memory. The last one keeps a list changed at run time (setVariable(), injected settings, a test that
     * offers three tags) from being compiled under the files' signature, where every later request would read the
     * short list instead of the one in the files.
     *
     * @param eZINI $ini
     * @return string
     */
    protected static function signature( eZINI $ini )
    {
        $files = array();
        foreach ( (array)$ini->InputFiles as $file )
        {
            $path = is_array( $file ) ? reset( $file ) : $file;
            $files[] = $path . '@' . ( is_string( $path ) && file_exists( $path ) ? filemtime( $path ) : 0 );
        }
        return md5( serialize( array( expCustomTagCompiler::REVISION, $ini->FileName, $ini->RootDir, $ini->CacheFile, $files,
                                      $ini->CacheFile && file_exists( $ini->CacheFile ) ? filemtime( $ini->CacheFile ) : 0,
                                      $ini->hasGroup( 'CustomTagSettings' ) ? $ini->group( 'CustomTagSettings' ) : array() ) ) );
    }

    /**
     * The sections the compiler needs: [CustomTagSettings] and the section of each listed tag.
     *
     * @param eZINI $ini
     * @return array
     */
    protected static function blocksOf( eZINI $ini )
    {
        $blocks = array( 'CustomTagSettings' => $ini->hasGroup( 'CustomTagSettings' ) ? $ini->group( 'CustomTagSettings' ) : array() );
        $available = isset( $blocks['CustomTagSettings']['AvailableCustomTags'] ) ? (array)$blocks['CustomTagSettings']['AvailableCustomTags'] : array();
        foreach ( $available as $name )
        {
            if ( is_string( $name ) && $name !== '' && !isset( $blocks[$name] ) && $ini->hasGroup( $name ) )
                $blocks[$name] = $ini->group( $name );
        }
        return $blocks;
    }

    /**
     * @param string $file
     * @return mixed the file's returned value, false when there is none
     */
    protected static function readFile( $file )
    {
        if ( !is_file( $file ) )
            return false;
        $data = @include $file;
        return $data;
    }

    /**
     * Writes the compiled cache (each file atomically: a temporary file renamed into place).
     *
     * @param string $directory
     * @param array $compiled
     * @return bool
     */
    protected static function writeCache( $directory, array $compiled )
    {
        if ( !is_dir( $directory ) && !eZDir::mkdir( $directory, false, true ) && !is_dir( $directory ) )
            return false;
        foreach ( $compiled['shards'] as $n => $shard )
        {
            if ( !self::writeFile( $directory . '/shard-' . $n . '.php', $shard ) )
                return false;
        }
        // the index last: a reader that finds it finds every shard
        return self::writeFile( $directory . '/index.php', $compiled['index'] );
    }

    /**
     * @param string $file
     * @param array $data
     * @return bool
     */
    protected static function writeFile( $file, array $data )
    {
        $temporary = $file . '.' . getmypid() . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
        $content = "<?php\n// Compiled custom tag cache: do not edit, content.ini is the source\nreturn " . var_export( $data, true ) . ";\n";
        if ( @file_put_contents( $temporary, $content ) === false )
            return false;
        if ( !@rename( $temporary, $file ) )
        {
            @unlink( $temporary );
            return false;
        }
        if ( function_exists( 'opcache_invalidate' ) )
            @opcache_invalidate( $file, true );
        return true;
    }
}
