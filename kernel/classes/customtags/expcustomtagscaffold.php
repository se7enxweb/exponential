<?php
/**
 * The one generator of library custom tags: what the RAD content extension wizard (setup/contentextension) writes,
 * and what the console scaffold (exp:customtag:create) writes, so the two never drift
 * (doc/eng-us/guides/custom-tags-developer.md).
 *
 * A tag is described by one line:
 *
 *   <id>: <attribute>[:<type>][!][=<options or range or default>], ..., <flag>, <key>=<value>, ...
 *
 *   attribute   title:text!          required text
 *               variant:select=info|warning|danger
 *               count:number=0..10   a number from 0 to 10
 *               open:boolean         (a plain word is a text attribute, as before)
 *   flags       inline               an inline tag (IsInline[<id>]=true)
 *               interactive          needs JavaScript: a module javascript/customtags/<id>.js, static e-mail/print
 *               trusted              writes raw HTML from html attributes (customtag/trusted policy)
 *   keys        label=<label>        family=<family>  contains=any|block|inline|text|none
 *               alias=<old id>       (|-separated for several)  consent=<kind>  schema=<schema.org type>
 *               search=<attr>|<attr> outputs=email|print|feed|api  default=true (in the curated default set)
 *
 * files() gives the settings, the template of every output on the shared base templates, the script of an
 * interactive tag and a test, by path below the extension.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagScaffold
{
    /** The kernel version a new tag records in Since= */
    const SINCE = '6.0.15';

    /**
     * One tag from its line.
     *
     * @param string $line
     * @return array|null the tag, null for a line without a usable id
     */
    public static function parseLine( $line )
    {
        $line = trim( (string)$line );
        if ( $line === '' )
            return null;
        $colon = strpos( $line, ':' );
        $name = self::identifier( $colon === false ? $line : substr( $line, 0, $colon ) );
        if ( $name === '' )
            return null;

        $tag = array( 'name' => $name, 'inline' => false, 'attributes' => array(), 'types' => array(),
                      'label' => expCustomTagEscaper::upperFirst( str_replace( '_', ' ', $name ) ), 'family' => 'general', 'contains' => 'any',
                      'aliases' => array(), 'interactive' => false, 'trusted' => false, 'consent' => '', 'schema' => '',
                      'search' => array(), 'outputs' => array(), 'default' => false );
        if ( $colon === false )
            return $tag;

        foreach ( explode( ',', substr( $line, $colon + 1 ) ) as $word )
        {
            $word = trim( $word );
            if ( $word === '' )
                continue;
            $lower = expCustomTagEscaper::lower( $word );
            if ( in_array( $lower, array( 'inline', 'interactive', 'trusted' ), true ) )
            {
                $tag[$lower] = true;
                continue;
            }
            if ( preg_match( '/^(label|family|contains|alias|consent|schema|search|outputs|default)\s*=\s*(.*)$/i', $word, $m ) )
            {
                self::applyKey( $tag, expCustomTagEscaper::lower( $m[1] ), trim( $m[2] ) );
                continue;
            }
            $attribute = self::parseAttribute( $word );
            if ( $attribute !== null && !isset( $tag['types'][$attribute['name']] ) )
            {
                $tag['attributes'][] = $attribute['name'];
                $tag['types'][$attribute['name']] = $attribute;
            }
        }
        if ( $tag['consent'] !== '' || $tag['interactive'] )
            $tag['interactive'] = true;
        $tag['search'] = array_values( array_intersect( $tag['search'], $tag['attributes'] ) );
        return $tag;
    }

    /**
     * Several tags, one per line (at most $limit).
     *
     * @param mixed $value
     * @param int $limit
     * @return array
     */
    public static function parseLines( $value, $limit = 30 )
    {
        if ( !is_scalar( $value ) )
            return array();
        $tags = array();
        foreach ( preg_split( '/[\r\n]+/', (string)$value ) as $line )
        {
            $tag = self::parseLine( $line );
            if ( $tag === null )
                continue;
            $tags[] = $tag;
            if ( count( $tags ) >= $limit )
                break;
        }
        return $tags;
    }

    /**
     * The [CustomTagSettings] lines that add the tags (never a bare AvailableCustomTags[], which would drop every
     * tag already there).
     *
     * @param array $tags
     * @return string
     */
    public static function settingsLines( array $tags )
    {
        $ini = "[CustomTagSettings]\n";
        $ini .= "# Adding to the list rather than replacing it. A bare AvailableCustomTags[]\n";
        $ini .= "# above these lines would remove every tag the system already has, and every\n";
        $ini .= "# piece of content using one would stop rendering it.\n";
        foreach ( $tags as $tag )
            $ini .= "AvailableCustomTags[]=" . $tag['name'] . "\n";
        $inline = array();
        foreach ( $tags as $tag )
        {
            if ( $tag['inline'] )
                $inline[] = $tag['name'];
        }
        if ( $inline )
        {
            $ini .= "\n# Inline tags sit inside a paragraph. Block tags replace one, and a block\n";
            $ini .= "# tag used inline produces markup that lays out wrongly while validating.\n";
            foreach ( $inline as $name )
                $ini .= "IsInline[" . $name . "]=true\n";
        }
        return $ini;
    }

    /**
     * The section of one tag: its library definition with typed attributes.
     *
     * @param array $tag parseLine()
     * @return string
     */
    public static function section( array $tag )
    {
        $ini = "\n[" . $tag['name'] . "]\n";
        $ini .= "# A library tag: the Label makes it one (doc/eng-us/guides/custom-tags-developer.md)\n";
        $ini .= "Label=" . self::iniValue( $tag['label'] ) . "\n";
        $ini .= "Family=" . $tag['family'] . "\n";
        $ini .= "Since=" . self::SINCE . "\n";
        if ( $tag['default'] )
            $ini .= "InDefaultSet=true\n";
        if ( $tag['aliases'] )
        {
            $ini .= "# Old ids that keep rendering through this tag where no site defines them\nAliases[]\n";
            foreach ( $tag['aliases'] as $alias )
                $ini .= "Aliases[]=" . $alias . "\n";
        }
        $ini .= "# What an author may set on the tag, and the type that validates each value\nCustomAttributes[]\n";
        foreach ( $tag['attributes'] as $attribute )
            $ini .= "CustomAttributes[]=" . $attribute . "\n";
        foreach ( $tag['types'] as $name => $attribute )
        {
            $ini .= "AttributeType[" . $name . "]=" . $attribute['type'] . "\n";
            if ( $attribute['required'] )
                $ini .= "AttributeRequired[" . $name . "]=true\n";
            if ( $attribute['options'] )
                $ini .= "AttributeOptions[" . $name . "]=" . implode( ';', $attribute['options'] ) . "\n";
            if ( $attribute['min'] !== null )
                $ini .= "AttributeMin[" . $name . "]=" . $attribute['min'] . "\n";
            if ( $attribute['max'] !== null )
                $ini .= "AttributeMax[" . $name . "]=" . $attribute['max'] . "\n";
            if ( $attribute['default'] !== null )
                $ini .= "AttributeDefault[" . $name . "]=" . self::iniValue( $attribute['default'] ) . "\n";
        }
        $ini .= "# What the tag may contain: any, block, inline, text or none\nContains=" . $tag['contains'] . "\n";
        if ( $tag['interactive'] )
        {
            $ini .= "# Needs JavaScript: a vanilla module linked on demand; e-mail and print get a static form\n";
            $ini .= "Interactive=true\n";
            if ( $tag['consent'] === '' )
                $ini .= "JavaScript[]\nJavaScript[]=customtags/" . $tag['name'] . ".js\n";
        }
        if ( $tag['consent'] !== '' )
        {
            $ini .= "# Third-party content behind the consent facade (nothing loads before the reader chooses to)\n";
            $ini .= "Consent=" . $tag['consent'] . "\nJavaScript[]\nJavaScript[]=customtags/exp-consent-facade.js\n";
        }
        if ( $tag['trusted'] )
            $ini .= "# Writes raw HTML: only users with customtag/trusted may store it\nTrusted=true\n";
        if ( $tag['schema'] !== '' )
        {
            $ini .= "# schema.org JSON-LD written next to the tag (web)\nSchemaType=" . $tag['schema'] . "\nSchemaProperty[]\n";
            if ( isset( $tag['types']['title'] ) )
                $ini .= "SchemaProperty[name]=title\n";
            $ini .= "SchemaProperty[description]=@content\n";
        }
        if ( $tag['search'] )
        {
            $ini .= "# Attribute values the search index gets besides the tag's text\nSearchText[]\n";
            foreach ( $tag['search'] as $attribute )
                $ini .= "SearchText[]=" . $attribute . "\n";
        }
        $outputs = $tag['outputs'];
        if ( $tag['interactive'] )
            $outputs = array_values( array_unique( array_merge( $outputs, array( 'email', 'print' ) ) ) );
        if ( $outputs )
        {
            $ini .= "# Outputs with a template of their own (ezxmltags/<output>/" . $tag['name'] . ".tpl)\nOutputs[]\n";
            foreach ( $outputs as $output )
                $ini .= "Outputs[]=" . $output . "\n";
        }
        return $ini;
    }

    /**
     * Every file of the tags, by path below the extension.
     *
     * @param array $tags
     * @param string $design the design directory of the extension
     * @return array path => contents
     */
    public static function files( array $tags, $design )
    {
        $files = array();
        $base = 'design/' . $design . '/templates/content/datatype/view/ezxmltags/';
        foreach ( $tags as $tag )
        {
            $files[$base . $tag['name'] . '.tpl'] = self::webTemplate( $tag );
            $outputs = $tag['outputs'];
            if ( $tag['interactive'] )
                $outputs = array_values( array_unique( array_merge( $outputs, array( 'email', 'print' ) ) ) );
            foreach ( $outputs as $output )
                $files[$base . $output . '/' . $tag['name'] . '.tpl'] = self::outputTemplate( $tag, $output );
            if ( $tag['interactive'] && $tag['consent'] === '' )
                $files['design/' . $design . '/javascript/customtags/' . $tag['name'] . '.js'] = self::script( $tag );
            $files['doc/customtags/' . $tag['name'] . '.md'] = self::docPage( $tag );
        }
        ksort( $files );
        return $files;
    }

    /**
     * The tag's documentation page: what it is, its definition, the stored rich text (ezxml) form, typing it by hand
     * with the validation messages, inserting it with the online editor (dialog fields and the place of the dialog
     * screenshot) and its outputs. Every tag page of the library has these sections
     * (doc/eng-us/reference/custom-tag-definition.md, "Documenting a tag").
     *
     * @param array $tag
     * @return string Markdown
     */
    public static function docPage( array $tag )
    {
        $name = $tag['name'];
        $stored = array();
        $typed = array();
        $fields = array();
        $invalid = array();
        foreach ( $tag['attributes'] as $attributeName )
        {
            $spec = $tag['types'][$attributeName];
            $value = htmlspecialchars( self::sampleValue( $spec ), ENT_QUOTES | ENT_HTML401, 'UTF-8' );
            $stored[] = 'custom:' . $attributeName . '="' . $value . '"';
            $typed[] = $attributeName . '="' . $value . '"';
            $attribute = new expCustomTagAttribute( $attributeName, array( 'type' => $spec['type'], 'required' => $spec['required'],
                                                                         'options' => $spec['options'], 'min' => $spec['min'], 'max' => $spec['max'] ) );
            $fields[] = '| `' . $attributeName . '` | ' . $spec['type'] . ' | ' . self::widgetName( $attribute->editorType() )
                      . ( $spec['options'] ? ' (' . implode( ', ', $spec['options'] ) . ')' : '' ) . ' | ' . ( $spec['required'] ? 'yes' : 'no' ) . ' |';
            if ( $spec['required'] && !$invalid )
                $invalid = array( '<custom name="' . $name . '"' . ( $tag['inline'] ? '>text</custom>' : '><paragraph>Text</paragraph></custom>' ),
                                  "Custom tag '" . $name . "': The attribute '" . $attributeName . "' is required." );
        }
        $attributesStored = $stored ? ' ' . implode( ' ', $stored ) : '';
        $attributesTyped = $typed ? ' ' . implode( ' ', $typed ) : '';
        $body = $tag['inline'] ? 'text' : '<paragraph>Text</paragraph>';
        $md = '# ' . $tag['label'] . ' (`' . $name . "`)\n\n";
        $md .= 'A ' . ( $tag['inline'] ? 'inline' : 'block' ) . ' custom tag of the family ' . $tag['family'] . ".\n\n";
        $md .= "## Definition\n\n```ini\n" . self::section( $tag ) . "```\n\n";
        $md .= "## Stored form (ezxml)\n\nRich text stores the tag as a `<custom>` element; its attributes are in the namespace\n"
             . "`http://ez.no/namespaces/ezpublish3/custom/` (prefix `custom:`). "
             . ( $tag['inline'] ? 'It is inline: it stands inside a paragraph, around text.' : 'It is a block: inside the stored paragraph it holds paragraphs of its own.' ) . "\n\n"
             . "```xml\n" . ( $tag['inline'] ? '<paragraph>Before <custom name="' . $name . '"' . $attributesStored . '>text</custom> after.</paragraph>'
                                              : '<paragraph><custom name="' . $name . '"' . $attributesStored . '><paragraph>Text</paragraph></custom></paragraph>' ) . "\n```\n\n";
        $md .= "## Typing it by hand\n\nIn the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), write the\n"
             . "attributes without the prefix; the input parser stores them as above:\n\n```xml\n<custom name=\"" . $name . '"' . $attributesTyped . '>' . $body . "</custom>\n```\n\n"
             . "Write `&`, `<` and `\"` in a value as `&amp;`, `&lt;` and `&quot;`. Invalid input is refused with a message.\n\n";
        if ( $invalid )
            $md .= "```xml\n" . $invalid[0] . "\n```\n\n> " . $invalid[1] . "\n\n";
        $md .= "An attribute the tag does not have is refused: `Attribute 'custom:<name>' is not allowed in <custom> element.`\n\n";
        $md .= "## Inserting it with the online editor\n\n1. Place the cursor where the tag goes (select text first for an inline tag).\n"
             . "2. Choose the custom tag button of the toolbar, then **" . $tag['label'] . "** in the list of tags.\n"
             . "3. Fill in the fields of the dialog and choose **Insert**. Double-click the tag in the text to open the dialog again.\n\n"
             . "| Attribute | Type | Field in the dialog | Required |\n|---|---|---|---|\n" . ( $fields ? implode( "\n", $fields ) : '| (none) | | | |' ) . "\n\n"
             . '![The dialog of ' . $tag['label'] . '](images/' . $name . "-dialog.png)\n\n";
        $md .= "## Outputs\n\n| Output | Template |\n|---|---|\n| web | `content/datatype/view/ezxmltags/" . $name . ".tpl` |\n";
        $outputs = $tag['outputs'];
        if ( $tag['interactive'] )
            $outputs = array_values( array_unique( array_merge( $outputs, array( 'email', 'print' ) ) ) );
        foreach ( $outputs as $output )
            $md .= '| ' . $output . ' | `content/datatype/view/ezxmltags/' . $output . '/' . $name . ".tpl` |\n";
        $md .= "\nThe REST and GraphQL APIs give the tag as data in `customTags` (name, tag, attributes with name, type and value,\n"
             . "text, children) next to the HTML.\n";
        return $md;
    }

    /**
     * @param array $spec an attribute of parseLine()
     * @return string an example value of its type
     */
    protected static function sampleValue( array $spec )
    {
        switch ( $spec['type'] )
        {
            case 'number': return (string)( $spec['min'] !== null ? $spec['min'] : 1 );
            case 'url': return 'https://example.org/';
            case 'color': return 'accent';
            case 'node': case 'image': return '2';
            case 'select': return $spec['options'] ? $spec['options'][0] : '';
            case 'boolean': return 'true';
            case 'date': return '2026-01-31';
            default: return $spec['default'] !== null ? (string)$spec['default'] : 'Example';
        }
    }

    /**
     * @param string $editorType expCustomTagAttribute::editorType()
     * @return string the field the online editor's dialog shows
     */
    protected static function widgetName( $editorType )
    {
        $names = array( 'text' => 'text field', 'number' => 'number field', 'link' => 'link field', 'select' => 'drop-down list',
                        'int' => 'object id field', 'checkbox' => 'checkbox' );
        return isset( $names[$editorType] ) ? $names[$editorType] : 'text field';
    }

    /**
     * The web template: the tag's markup on the shared base, values from $customtag (escaped by default).
     *
     * @param array $tag
     * @return string
     */
    public static function webTemplate( array $tag )
    {
        $name = $tag['name'];
        $tpl  = "{* The " . $name . " custom tag (" . self::commentText( $tag['label'] ) . "), a library tag.\n";
        $tpl .= "   \$content is what the author wrote inside it, already rendered: never wash it.\n";
        $tpl .= "   \$customtag.attr.<name> is each attribute escaped for HTML; \$customtag.value.<name> is the typed\n";
        $tpl .= "   value for conditions. \$customtag.assets links the tag's script and style sheets once per text. *}\n";
        if ( $tag['consent'] !== '' )
        {
            $tpl .= "{include uri='design:content/datatype/view/ezxmltags/customtag/consent.tpl' customtag=\$customtag content=\$content}\n";
            return $tpl;
        }
        $element = $tag['inline'] ? 'span' : 'div';
        $tpl .= "<" . $element . " class=\"exp-tag exp-tag-" . $name . "\" data-exp-tag=\"" . $name . "\""
              . ( $tag['interactive'] ? " id=\"{\$customtag.id}\"" : '' ) . ">";
        foreach ( $tag['types'] as $attributeName => $attribute )
        {
            if ( in_array( $attribute['type'], array( 'boolean', 'number', 'node', 'image', 'date', 'color', 'select', 'url' ), true ) )
                continue;
            $tpl .= "{if \$customtag.attr." . $attributeName . "|ne( '' )}<" . $element . " class=\"exp-tag-" . $name . "__" . $attributeName . "\">{\$customtag.attr."
                  . $attributeName . "}</" . $element . ">{/if}";
        }
        $tpl .= "{\$content}</" . $element . ">{\$customtag.assets}" . ( $tag['schema'] !== '' ? "{\$customtag.jsonld}" : '' ) . "\n";
        return $tpl;
    }

    /**
     * The template of an output other than web: static (e-mail, print) or plain (feed, api).
     *
     * @param array $tag
     * @param string $output
     * @return string
     */
    public static function outputTemplate( array $tag, $output )
    {
        $name = $tag['name'];
        $tpl  = "{* The " . $name . " custom tag in " . $output . ": " . ( in_array( $output, array( 'email', 'print' ), true )
                ? "static, nothing that needs JavaScript or a style sheet." : "the HTML without scripts; the API also gives the tag as data." ) . " *}\n";
        if ( $tag['consent'] !== '' )
            return $tpl . "{include uri='design:content/datatype/view/ezxmltags/customtag/fallback.tpl' customtag=\$customtag content=\$content}\n";
        $tpl .= "<div class=\"exp-tag-" . $name . "\">";
        foreach ( $tag['types'] as $attributeName => $attribute )
        {
            if ( $attribute['type'] === 'text' || $attribute['type'] === 'textarea' )
                $tpl .= "{if \$customtag.attr." . $attributeName . "|ne( '' )}<p><strong>{\$customtag.attr." . $attributeName . "}</strong></p>{/if}";
        }
        return $tpl . "{\$content}</div>\n";
    }

    /**
     * The vanilla module of an interactive tag.
     *
     * @param array $tag
     * @return string
     */
    public static function script( array $tag )
    {
        $name = $tag['name'];
        $js  = "/*\n * The " . $name . " custom tag: vanilla JavaScript, linked on demand as a module (it runs once per page).\n";
        $js .= " * Make the tag work without this script where possible; respect prefers-reduced-motion.\n */\n";
        $js .= "(function () {\n    'use strict';\n\n";
        $js .= "    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;\n\n";
        $js .= "    function activate(element) {\n        element.setAttribute('data-exp-tag-ready', '');\n        // " . $name . ": the behavior goes here\n    }\n\n";
        $js .= "    Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag=\"" . $name . "\"]:not([data-exp-tag-ready])'), activate);\n";
        $js .= "    void reduceMotion;\n}());\n";
        return $js;
    }

    // -------------------------------------------------------------------------------------------------------------

    /**
     * @param string $word e.g. title:text!, variant:select=a|b, count:number=0..10
     * @return array|null
     */
    protected static function parseAttribute( $word )
    {
        if ( !preg_match( '/^([^:=!]+)(?::\s*([A-Za-z]+))?\s*(!)?\s*(?:=(.*))?$/', $word, $m ) )
            return null;
        $name = self::identifier( $m[1] );
        if ( $name === '' )
            return null;
        $type = isset( $m[2] ) && $m[2] !== '' ? expCustomTagEscaper::lower( $m[2] ) : 'text';
        if ( !in_array( $type, expCustomTagAttribute::TYPES, true ) )
            $type = 'text';
        $spec = array( 'name' => $name, 'type' => $type, 'required' => isset( $m[3] ) && $m[3] === '!',
                       'options' => array(), 'min' => null, 'max' => null, 'default' => null );
        $rest = isset( $m[4] ) ? trim( $m[4] ) : '';
        if ( $rest !== '' )
        {
            if ( $type === 'select' )
                $spec['options'] = array_values( array_filter( array_map( array( __CLASS__, 'identifier' ), explode( '|', $rest ) ), 'strlen' ) );
            else if ( preg_match( '/^(-?[0-9.]*)\.\.(-?[0-9.]*)$/', $rest, $range ) && in_array( $type, array( 'number', 'text', 'textarea' ), true ) )
            {
                $spec['min'] = is_numeric( $range[1] ) ? $range[1] + 0 : null;
                $spec['max'] = is_numeric( $range[2] ) ? $range[2] + 0 : null;
            }
            else if ( preg_match( '/^[A-Za-z0-9 _.-]{1,60}$/', $rest ) )
                $spec['default'] = $rest;
        }
        if ( $type === 'select' && $spec['options'] && $spec['default'] === null )
            $spec['default'] = $spec['options'][0];
        return $spec;
    }

    /**
     * @param array $tag
     * @param string $key
     * @param string $value
     */
    protected static function applyKey( array &$tag, $key, $value )
    {
        switch ( $key )
        {
            case 'label':
                $tag['label'] = self::commentText( $value ) !== '' ? substr( self::commentText( $value ), 0, 80 ) : $tag['label'];
                break;
            case 'family':
                $tag['family'] = self::identifier( $value ) !== '' ? self::identifier( $value ) : 'general';
                break;
            case 'contains':
                $tag['contains'] = in_array( expCustomTagEscaper::lower( $value ), expCustomTagCompiler::CONTAINS, true ) ? expCustomTagEscaper::lower( $value ) : 'any';
                break;
            case 'alias':
                foreach ( explode( '|', $value ) as $alias )
                {
                    $alias = trim( $alias );
                    if ( preg_match( '/^[A-Za-z0-9_-]{1,64}$/', $alias ) )
                        $tag['aliases'][] = $alias;
                }
                $tag['aliases'] = array_values( array_unique( $tag['aliases'] ) );
                break;
            case 'consent':
                $tag['consent'] = preg_match( '/^[a-z0-9_]{1,32}$/', $value ) ? $value : '';
                break;
            case 'schema':
                $tag['schema'] = preg_match( '/^[A-Z][A-Za-z]{1,60}$/', $value ) ? $value : '';
                break;
            case 'search':
                $tag['search'] = array_values( array_filter( array_map( array( __CLASS__, 'identifier' ), explode( '|', $value ) ), 'strlen' ) );
                break;
            case 'outputs':
                $tag['outputs'] = array_values( array_intersect( array_map( array( 'expCustomTagEscaper', 'lower' ), array_map( 'trim', explode( '|', $value ) ) ),
                                                                 array( 'email', 'print', 'feed', 'api' ) ) );
                break;
            case 'default':
                $tag['default'] = in_array( expCustomTagEscaper::lower( $value ), array( 'true', 'yes', '1' ), true );
                break;
        }
    }

    /**
     * A lower case identifier: letters, digits and underscores.
     *
     * @param string $value
     * @return string
     */
    public static function identifier( $value )
    {
        $value = expCustomTagEscaper::lower( trim( (string)$value ) );
        $value = preg_replace( '/[^a-z0-9_]+/', '_', $value );
        $value = trim( (string)$value, '_' );
        if ( $value !== '' && !preg_match( '/^[a-z]/', $value ) )
            $value = 't_' . $value;
        return substr( $value, 0, 64 );
    }

    /**
     * @param string $value
     * @return string text safe inside a template comment or an ini value
     */
    protected static function commentText( $value )
    {
        return trim( (string)preg_replace( '/[^\p{L}\p{N} ,.()\'-]+/u', ' ', (string)$value ) );
    }

    /**
     * @param string $value
     * @return string
     */
    protected static function iniValue( $value )
    {
        return str_replace( array( "\r", "\n", '*/', '?>' ), ' ', (string)$value );
    }
}
