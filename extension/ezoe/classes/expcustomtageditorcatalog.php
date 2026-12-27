<?php
/**
 * The custom tag catalog of the editors: every custom tag an editor may insert in one rich text field, with its
 * translated label, description, family, icon, nesting rules and typed attributes, plus the live preview and the
 * node lookup of the node and image attribute widgets.
 *
 * Read by the shared editor catalog (design/standard/javascript/customtags/exp-customtag-catalog.js) through the
 * ezjscore server functions of expCustomTagServerFunctions, for the TinyMCE 3 and TinyMCE 8 engines of the
 * Online Editor and for any other engine (exp_oe_tiptap). Guide: doc/eng-us/features/6.0/custom-tag-editors.md
 *
 * Tags come from eZOEXMLInput::getCustomTagDefinitions() (content.ini [CustomTagSettings] AvailableCustomTags[],
 * IsHidden[], the library's enabling rules, ezoe_attributes.ini); a library tag (expCustomTagRegistry) adds its
 * typed attributes. Optional content.ini keys read here only:
 *
 *   [<tag>] AttributeHelp[<attribute>]=One English sentence shown below the field.
 *
 * Select options are labeled by the library's AttributeOptionLabel[<attribute>/<value>] (the value in words when a
 * tag gives none). Every text is translated in the context content/customtags (expCustomTagTranslations: the custom
 * tag catalogues, then the regular ones).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ezoe
 */

class expCustomTagEditorCatalog
{
    /** The translation context of every catalog text. */
    const CONTEXT = 'content/customtags';

    /** Tags the editors handle with their own buttons, never offered in the catalog. */
    const NATIVE_TAGS = array( 'sub', 'sup' );

    /** Where the icons of the library tags (Icon=<name>) are, below the web directory */
    const ICON_DIRECTORY = 'share/icons/bootstrap-icons/svg';

    /** The icon of a tag without one, or with a name the set does not have */
    const DEFAULT_ICON = 'tag';

    /** At most this many nodes per search of the node widget. */
    const NODE_LIMIT = 12;

    /** At most this many characters of text inside a previewed tag. */
    const PREVIEW_TEXT_LIMIT = 2000;

    /**
     * The catalog of one field.
     *
     * @param string|null $classAttribute <class identifier>/<attribute identifier> of the edited field
     * @return array { tags: [ ... ], families: [ { id, label } ], color_tokens: [ { value, label } ], aliases: { old id: tag } }
     */
    public static function build( $classAttribute = null )
    {
        $ini = eZINI::instance( 'content.ini' );
        $previous = eZOEXMLInput::$CustomTagClassAttribute;
        eZOEXMLInput::$CustomTagClassAttribute = self::validClassAttribute( $classAttribute );
        try
        {
            $legacy = eZOEXMLInput::getCustomTagDefinitions();
        }
        finally
        {
            eZOEXMLInput::$CustomTagClassAttribute = $previous;
        }
        $registry = class_exists( 'expCustomTagRegistry' ) ? expCustomTagRegistry::instance( $ini ) : null;
        return self::fromDefinitions( $legacy, $registry, function ( $tag, $key ) use ( $ini ) {
            return $ini->hasVariable( $tag, $key ) ? $ini->variable( $tag, $key ) : array();
        }, array( __CLASS__, 'translate' ) );
    }

    /**
     * The catalog from the ezoe tag definitions and the registry; no INI or database access of its own.
     *
     * @param array $legacy eZOEXMLInput::getCustomTagDefinitions()
     * @param expCustomTagRegistry|null $registry
     * @param callable $extra function( $tag, $key ) => array, the raw AttributeHelp[] map
     * @param callable $translate function( $text ) => translated text
     * @return array
     */
    public static function fromDefinitions( array $legacy, $registry, $extra, $translate )
    {
        $tags = array();
        $families = array();
        foreach ( $legacy as $definition )
        {
            $name = (string)$definition['name'];
            if ( in_array( $name, self::NATIVE_TAGS, true ) || !preg_match( '/^[A-Za-z][A-Za-z0-9_\-]*$/', $name ) )
                continue;
            $library = $registry ? $registry->definition( $name ) : null;
            if ( $library && !$library->isLibrary() )
                $library = null;

            $tag = array(
                'name' => $name,
                'library' => (bool)$library,
                'label' => $library ? call_user_func( $translate, $library->label(), $library->name() ) : (string)$definition['title'],
                'description' => $library && (string)$library->get( 'description' ) !== '' ? call_user_func( $translate, $library->get( 'description' ) ) : '',
                'family' => $library ? (string)$library->get( 'family', 'general' ) : 'general',
                'icon' => self::iconName( $library ? (string)$library->get( 'icon', '' ) : '' ),
                'image' => isset( $definition['icon'] ) ? (string)$definition['icon'] : '',
                'example' => isset( $definition['preview'] ) ? (string)$definition['preview'] : '',
                'inline' => $definition['inline'] === 'image' ? 'image' : (bool)$definition['inline'],
                'hidden' => !empty( $definition['hidden'] ),
                'contains' => $library ? (string)$library->get( 'contains', 'any' ) : 'any',
                'allowed_children' => $library ? array_values( (array)$library->get( 'allowed_children', array() ) ) : array(),
                'since' => $library ? (string)$library->get( 'since', '' ) : '',
                'interactive' => $library ? $library->isInteractive() : false,
                // stored attribute name => attribute (AttributeAliases[]), for editing a tag stored under old names
                'attribute_aliases' => $library ? (object)(array)$library->get( 'attribute_aliases', array() ) : (object)array(),
                'attributes' => array(),
            );

            $help = $library ? (array)call_user_func( $extra, $name, 'AttributeHelp' ) : array();
            foreach ( $definition['attributes'] as $attributeDefinition )
                $tag['attributes'][] = self::attribute( $attributeDefinition, $library, $help, $translate );

            $families[$tag['family']] = true;
            $tags[] = $tag;
        }
        usort( $tags, function ( $a, $b ) { return strcasecmp( $a['label'], $b['label'] ); } );

        $familyList = array();
        foreach ( array_keys( $families ) as $family )
            $familyList[] = array( 'id' => $family, 'label' => call_user_func( $translate, self::humanize( $family ) ) );
        usort( $familyList, function ( $a, $b ) { return strcasecmp( $a['label'], $b['label'] ); } );

        $tokens = array();
        foreach ( class_exists( 'expCustomTagAttribute' ) ? expCustomTagAttribute::colorTokens() : array() as $token )
            $tokens[] = array( 'value' => $token, 'label' => call_user_func( $translate, self::humanize( $token ) ) );

        // old tag ids (Aliases[]) => tag, so a tag stored under an old id opens as its library tag
        $aliases = $registry ? $registry->aliases() : array();
        return array( 'tags' => $tags, 'families' => $familyList, 'color_tokens' => $tokens, 'aliases' => (object)$aliases,
                      'icon_base' => ( class_exists( 'eZSys' ) ? rtrim( (string)eZSys::wwwDir(), '/' ) : '' ) . '/' . self::ICON_DIRECTORY . '/' );
    }

    /**
     * The file name (without .svg) of a tag's icon in ICON_DIRECTORY, the neutral DEFAULT_ICON for a name the icon set
     * does not have.
     *
     * @param string $icon content.ini [<tag>] Icon
     * @return string
     */
    public static function iconName( $icon )
    {
        static $known = array();
        if ( !isset( $known[$icon] ) )
        {
            $known[$icon] = preg_match( '/^[a-z0-9][a-z0-9-]*$/', $icon ) &&
                            is_file( eZWordToImageOperator::iconRootDirectory() . self::ICON_DIRECTORY . '/' . $icon . '.svg' );
        }
        return $known[$icon] ? $icon : self::DEFAULT_ICON;
    }

    /**
     * One attribute of a tag for the widgets: the typed attribute of a library tag, else what ezoe_attributes.ini
     * says (the old dialog's types become text, number, boolean, select or textarea).
     */
    protected static function attribute( array $definition, $library, array $help, $translate )
    {
        $name = (string)$definition['id'];
        $typed = $library ? $library->attribute( $name ) : null;
        $attribute = array(
            'name' => $name,
            'type' => 'text',
            'label' => (string)$definition['name'],
            'help' => '',
            'required' => !empty( $definition['required'] ),
            'default' => isset( $definition['default'] ) ? (string)$definition['default'] : '',
            'min' => isset( $definition['minimum'] ) && $definition['minimum'] !== '' ? $definition['minimum'] : null,
            'max' => isset( $definition['maximum'] ) && $definition['maximum'] !== '' ? $definition['maximum'] : null,
            'options' => array(),
            'schemes' => array(),
            'pattern' => '',
            'hidden' => isset( $definition['type'] ) && $definition['type'] === 'hidden',
            'disabled' => !empty( $definition['disabled'] ),
        );

        if ( $typed )
        {
            $attribute['type'] = $typed->type;
            // a Name of ezoe_attributes.ini wins; else the typed label, translated
            if ( $attribute['label'] === $typed->label || $attribute['label'] === ucfirst( $name ) )
                $attribute['label'] = call_user_func( $translate, $typed->label !== '' ? $typed->label : self::humanize( $name ), $typed->translationComment() );
            $attribute['required'] = $attribute['required'] || $typed->required;
            if ( $typed->default !== null )
                $attribute['default'] = (string)$typed->default;
            $attribute['min'] = $typed->min;
            $attribute['max'] = $typed->max;
            $attribute['schemes'] = array_values( $typed->schemes );
            $attribute['pattern'] = (string)$typed->pattern;
            if ( isset( $help[$name] ) && trim( (string)$help[$name] ) !== '' )
                $attribute['help'] = call_user_func( $translate, trim( (string)$help[$name] ) );
            if ( $typed->type === 'select' )
            {
                // AttributeOptionLabel[<attribute>/<value>] of the library, else the value in words
                $labels = is_array( $typed->optionLabels ) ? $typed->optionLabels : array();
                foreach ( $typed->options as $option )
                {
                    $attribute['options'][] = array(
                        'value' => (string)$option,
                        'label' => call_user_func( $translate, isset( $labels[$option] ) && $labels[$option] !== '' ? $labels[$option] : self::humanize( $option ), $typed->translationComment( $option ) ),
                    );
                }
            }
            return $attribute;
        }

        $map = array( 'int' => 'number', 'number' => 'number', 'checkbox' => 'boolean', 'select' => 'select',
                      'textarea' => 'textarea', 'link' => 'url', 'color' => 'text' );
        $type = isset( $definition['type'] ) ? (string)$definition['type'] : 'text';
        $attribute['type'] = isset( $map[$type] ) ? $map[$type] : 'text';
        if ( $attribute['type'] === 'select' )
        {
            foreach ( (array)$definition['selection'] as $value => $label )
                $attribute['options'][] = array( 'value' => $value === '-0-' ? '' : (string)$value, 'label' => (string)$label );
        }
        return $attribute;
    }

    /**
     * A readable English text of an id: left_aligned => Left aligned.
     *
     * @param string $id
     * @return string
     */
    public static function humanize( $id )
    {
        $text = trim( str_replace( array( '_', '-' ), ' ', (string)$id ) );
        return $text === '' ? '' : ucfirst( strtolower( $text ) );
    }

    /**
     * @param string $text English source text
     * @param string|null $comment the place the text is used in (expCustomTagTranslations::tr())
     * @return string the translation in content/customtags
     */
    public static function translate( $text, $comment = null )
    {
        if ( class_exists( 'expCustomTagTranslations' ) )
            return expCustomTagTranslations::tr( $text, $comment );
        return class_exists( 'ezpI18n' ) ? ezpI18n::tr( self::CONTEXT, $text, $comment ) : $text;
    }

    /**
     * @param mixed $value
     * @return string|null <class>/<attribute> when it looks like one
     */
    public static function validClassAttribute( $value )
    {
        return is_string( $value ) && preg_match( '#^[a-z0-9_]+/[a-z0-9_]+$#i', $value ) ? $value : null;
    }

    /**
     * The tag offered in the field under that name (an alias is followed to its tag), or null.
     *
     * @param array $catalog build()
     * @param string $name
     * @return array|null
     */
    public static function find( array $catalog, $name )
    {
        foreach ( $catalog['tags'] as $tag )
        {
            if ( $tag['name'] === $name )
                return $tag;
        }
        return null;
    }

    /**
     * The stored XML of one tag: <custom name="…" custom:a="…">…</custom> inside a section, built with DOM so no
     * value can break out of it. Attributes the tag does not declare are left out.
     *
     * @param array $tag a catalog tag
     * @param array $values attribute name => string value
     * @param string $text plain text inside the tag
     * @return string
     */
    public static function storedXml( array $tag, array $values, $text )
    {
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $section = $doc->createElement( 'section' );
        $section->setAttribute( 'xmlns:image', 'http://ez.no/namespaces/ezpublish3/image/' );
        $section->setAttribute( 'xmlns:xhtml', 'http://ez.no/namespaces/ezpublish3/xhtml/' );
        $section->setAttribute( 'xmlns:custom', 'http://ez.no/namespaces/ezpublish3/custom/' );
        $doc->appendChild( $section );

        $custom = $doc->createElement( 'custom' );
        $custom->setAttribute( 'name', $tag['name'] );
        foreach ( $tag['attributes'] as $attribute )
        {
            $name = $attribute['name'];
            if ( !array_key_exists( $name, $values ) || !preg_match( '/^[A-Za-z][A-Za-z0-9_\-]*$/', $name ) )
                continue;
            $value = (string)$values[$name];
            if ( $value === '' )
                continue;
            $custom->setAttributeNS( 'http://ez.no/namespaces/ezpublish3/custom/', 'custom:' . $name, $value );
        }

        $text = self::cleanText( $text );
        $paragraph = $doc->createElement( 'paragraph' );
        $section->appendChild( $paragraph );
        if ( $tag['inline'] )
        {
            if ( $tag['inline'] !== 'image' )
                $custom->appendChild( $doc->createTextNode( $text !== '' ? $text : $tag['label'] ) );
            $paragraph->appendChild( $custom );
        }
        else
        {
            if ( $tag['contains'] === 'text' || $tag['contains'] === 'inline' )
                $custom->appendChild( $doc->createTextNode( $text !== '' ? $text : $tag['label'] ) );
            else if ( $tag['contains'] !== 'none' )
            {
                $inner = $doc->createElement( 'paragraph' );
                $inner->appendChild( $doc->createTextNode( $text !== '' ? $text : $tag['label'] ) );
                $custom->appendChild( $inner );
            }
            $paragraph->appendChild( $custom );
        }
        return $doc->saveXML();
    }

    /**
     * Plain text of the preview, without control characters, cut at PREVIEW_TEXT_LIMIT characters.
     *
     * @param mixed $text
     * @return string
     */
    public static function cleanText( $text )
    {
        $text = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string)$text );
        $text = trim( (string)$text );
        return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::PREVIEW_TEXT_LIMIT, 'UTF-8' ) : substr( $text, 0, self::PREVIEW_TEXT_LIMIT );
    }

    /**
     * The validation messages of the values: the library's typed validation, and required values.
     *
     * @param array $tag a catalog tag
     * @param array $values attribute name => string value
     * @param expCustomTagRegistry|null $registry
     * @return array attribute name => message
     */
    public static function validate( array $tag, array $values, $registry )
    {
        $errors = array();
        $library = $registry && $tag['library'] ? $registry->definition( $tag['name'] ) : null;
        foreach ( $tag['attributes'] as $attribute )
        {
            $name = $attribute['name'];
            $value = isset( $values[$name] ) ? trim( (string)$values[$name] ) : '';
            if ( $value === '' )
            {
                if ( $attribute['required'] && !$attribute['hidden'] )
                    $errors[$name] = self::translate( 'Please fill in this field.' );
                continue;
            }
            $typed = $library ? $library->attribute( $name ) : null;
            if ( $typed )
            {
                $message = $typed->validate( $value );
                if ( $message !== null )
                    $errors[$name] = (string)$message;
            }
        }
        return $errors;
    }

    /**
     * The live preview of one tag: rendered with the site's real templates in the web output.
     *
     * @param string $name tag id
     * @param array $values attribute name => string value
     * @param string $text plain text inside the tag
     * @param string|null $classAttribute
     * @return array { html, errors, stylesheets } or { error }
     */
    public static function preview( $name, array $values, $text, $classAttribute = null )
    {
        $catalog = self::build( $classAttribute );
        $tag = self::find( $catalog, (string)$name );
        if ( !$tag )
            return array( 'error' => self::translate( 'This custom tag is not available here.' ) );

        $registry = class_exists( 'expCustomTagRegistry' ) ? expCustomTagRegistry::instance() : null;
        $errors = self::validate( $tag, $values, $registry );
        // a required attribute without a value yet: the preview shows its sample, the form still asks for it
        $library = $registry ? $registry->definition( $tag['name'] ) : null;
        $sampled = false;
        foreach ( $library && $library->isLibrary() ? $library->attributes() : array() as $attributeName => $attribute )
        {
            if ( $attribute->required && ( !isset( $values[$attributeName] ) || trim( (string)$values[$attributeName] ) === '' ) )
            {
                $values[$attributeName] = expCustomTagAdmin::sampleOf( $attribute );
                $sampled = true;
            }
        }
        $xml = self::storedXml( $tag, $values, $text );
        $render = function () use ( $xml ) {
            $handler = new eZXHTMLXMLOutput( $xml, false );
            return (string)$handler->outputText();
        };
        $show = function () use ( $render ) {
            return class_exists( 'expCustomTagContext' ) ? expCustomTagContext::run( 'web', $render ) : $render();
        };
        $html = $sampled ? expCustomTagSample::run( $show ) : $show();

        $sheets = array();
        if ( class_exists( 'ezjscPacker' ) )
        {
            $files = array( 'customtags.css' );
            if ( $library && $library->isLibrary() )
            {
                foreach ( (array)$library->get( 'stylesheets', array() ) as $sheet )
                    $files[] = $sheet;
            }
            foreach ( ezjscPacker::buildStylesheetFiles( $files, 0 ) as $url )
                $sheets[] = (string)$url;
        }
        return array( 'html' => $html, 'errors' => (object)$errors, 'stylesheets' => $sheets );
    }

    /**
     * Nodes for the node and image widgets: one node by id, or the nodes whose name contains the text.
     * Only nodes the current user may read are returned (the fetch applies the read policy).
     *
     * @param string $query a node id, or text
     * @param bool $images only objects of the image classes (content.ini [RelationGroupSettings] ImagesClassList[])
     * @return array [ { node_id, name, class_name, class_identifier, path, thumbnail } ]
     */
    public static function nodes( $query, $images = false )
    {
        $query = trim( (string)$query );
        $nodes = array();
        if ( ctype_digit( $query ) && (int)$query > 0 )
        {
            $node = eZContentObjectTreeNode::fetch( (int)$query );
            if ( $node instanceof eZContentObjectTreeNode && $node->canRead() )
                $nodes[] = $node;
        }
        else if ( $query !== '' )
        {
            $ini = eZINI::instance( 'content.ini' );
            $params = array(
                'Limit' => self::NODE_LIMIT,
                'SortBy' => array( 'name', true ),
                'AttributeFilter' => array( array( 'name', 'like', '*' . str_replace( '*', '', $query ) . '*' ) ),
                'MainNodeOnly' => true,
            );
            if ( $images )
            {
                $params['ClassFilterType'] = 'include';
                $params['ClassFilterArray'] = $ini->hasVariable( 'RelationGroupSettings', 'ImagesClassList' )
                    ? (array)$ini->variable( 'RelationGroupSettings', 'ImagesClassList' ) : array( 'image' );
            }
            $found = eZContentObjectTreeNode::subTreeByNodeID( $params, 1 );
            if ( is_array( $found ) )
                $nodes = $found;
        }

        $result = array();
        foreach ( $nodes as $node )
            $result[] = self::nodeSummary( $node );
        return $result;
    }

    /**
     * @param eZContentObjectTreeNode $node
     * @return array
     */
    protected static function nodeSummary( eZContentObjectTreeNode $node )
    {
        $object = $node->object();
        $path = array();
        foreach ( (array)$node->attribute( 'path' ) as $parent )
        {
            if ( (int)$parent->attribute( 'depth' ) > 1 )
                $path[] = (string)$parent->attribute( 'name' );
        }
        $thumbnail = '';
        if ( $object )
        {
            foreach ( $object->dataMap() as $attribute )
            {
                if ( $attribute->attribute( 'data_type_string' ) === 'ezimage' && $attribute->attribute( 'has_content' ) )
                {
                    $alias = $attribute->content()->attribute( 'small' );
                    if ( is_array( $alias ) && !empty( $alias['url'] ) )
                    {
                        $url = $alias['url'];
                        eZURI::transformURI( $url, true );
                        $thumbnail = $url;
                    }
                    break;
                }
            }
        }
        return array(
            'node_id' => (int)$node->attribute( 'node_id' ),
            'name' => (string)$node->attribute( 'name' ),
            'class_name' => (string)$node->attribute( 'class_name' ),
            'class_identifier' => (string)$node->attribute( 'class_identifier' ),
            'path' => implode( ' / ', $path ),
            'thumbnail' => $thumbnail,
        );
    }

    /**
     * Whether the current user may use the catalog: a signed-in user who may edit some content.
     *
     * @return bool
     */
    public static function userMayUse()
    {
        $user = eZUser::currentUser();
        if ( !$user instanceof eZUser || !$user->isRegistered() )
            return false;
        $access = $user->hasAccessTo( 'content', 'edit' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }
}
