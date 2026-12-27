<?php
/**
 * File containing the expCustomTagManifest class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The manifest of the custom tag library: every library tag as data (id, family, since, inline, typed attributes,
 * nesting, aliases, outputs, labels), sorted and without a timestamp, so the same library always gives the same
 * bytes.
 *
 * It is for tooling only. The Exponential Platform custom tag library (decision: a separate library with its own
 * definitions) reads it in its draft generator and its parity check; nothing reads it at runtime, and the
 * Platform side never reads content.ini. ./console exp:customtag:export writes it; share/customtags/manifest.json
 * is the manifest of the library the kernel ships. Attribute types a site adds (AttributeTypeHandlers[]) appear
 * with their own name; the Platform side reports them in its parity check until it has a matching type.
 */
class expCustomTagManifest
{
    const SCHEMA = 'exponential-custom-tags-manifest/1';

    /** The .ts context of the tag labels and help texts */
    const LABEL_CONTEXT = 'content/customtags';

    /** Keys of a compiled definition the manifest carries */
    const TAG_KEYS = array( 'label', 'description', 'family', 'since', 'icon', 'inline', 'in_default_set', 'aliases',
                            'attribute_aliases', 'contains', 'allowed_children', 'trusted', 'interactive', 'consent',
                            'schema_type', 'schema_properties', 'search_text', 'outputs', 'javascript', 'stylesheets',
                            'data_provider' );

    /** @var array */
    protected $data;

    /**
     * @param array $data
     */
    protected function __construct( array $data )
    {
        $this->data = $data;
    }

    /**
     * The manifest of a registry's library tags.
     *
     * @param expCustomTagRegistry $registry
     * @param string $kernelVersion
     * @param array $labels locale => tag id => array( label, description, attributes => name => label, choices => name => value => label )
     * @return expCustomTagManifest
     */
    public static function fromRegistry( expCustomTagRegistry $registry, $kernelVersion = '', array $labels = array() )
    {
        $tags = array();
        foreach ( $registry->libraryDefinitions() as $name => $definition )
        {
            $tags[$name] = self::tag( $definition->toArray() );
        }
        ksort( $tags );
        ksort( $labels );
        $data = array( 'schema' => self::SCHEMA, 'kernel_version' => (string)$kernelVersion, 'tag_count' => count( $tags ), 'tags' => $tags );
        if ( $labels )
        {
            $data['labels'] = $labels;
        }
        return new self( $data );
    }

    /**
     * @param array $data a manifest as decoded JSON
     * @return expCustomTagManifest
     */
    public static function fromArray( array $data )
    {
        if ( !isset( $data['schema'] ) || $data['schema'] !== self::SCHEMA || !isset( $data['tags'] ) || !is_array( $data['tags'] ) )
        {
            throw new InvalidArgumentException( 'Not a custom tag manifest (expected schema ' . self::SCHEMA . ')' );
        }
        return new self( $data );
    }

    /**
     * One tag in manifest form.
     *
     * @param array $compiled expCustomTagDefinition::toArray()
     * @return array
     */
    public static function tag( array $compiled )
    {
        $tag = array( 'id' => $compiled['name'] );
        foreach ( self::TAG_KEYS as $key )
        {
            $tag[$key] = array_key_exists( $key, $compiled ) ? $compiled[$key] : null;
        }
        $tag['inline'] = $tag['inline'] === true || $tag['inline'] === 'true';
        foreach ( array( 'aliases', 'allowed_children', 'outputs', 'javascript', 'stylesheets', 'search_text' ) as $key )
        {
            $tag[$key] = array_values( (array)$tag[$key] );
        }
        $tag['attribute_aliases'] = (array)$tag['attribute_aliases'];
        ksort( $tag['attribute_aliases'] );
        $tag['schema_properties'] = (array)$tag['schema_properties'];
        ksort( $tag['schema_properties'] );
        $tag['data_provider'] = (string)$tag['data_provider'];
        $attributes = array();
        foreach ( isset( $compiled['attributes'] ) ? (array)$compiled['attributes'] : array() as $name => $spec )
        {
            $attribute = new expCustomTagAttribute( $name, (array)$spec );
            $form = $attribute->toArray();
            unset( $form['example'] );   // for the previews of this kernel, not part of the tag's contract
            foreach ( array( 'min', 'max' ) as $bound )
            {
                // whole numbers as integers, so the JSON reads back to the same value
                if ( is_float( $form[$bound] ) && floor( $form[$bound] ) == $form[$bound] && abs( $form[$bound] ) < PHP_INT_MAX )
                {
                    $form[$bound] = (int)$form[$bound];
                }
            }
            $attributes[$name] = $form;
        }
        $tag['attributes'] = $attributes;
        return $tag;
    }

    /** @return array */
    public function toArray()
    {
        return $this->data;
    }

    /** @return array tag id => manifest form */
    public function tags()
    {
        return $this->data['tags'];
    }

    /**
     * The manifest as JSON, byte-stable (sorted keys where order carries no meaning, a final newline).
     *
     * @return string
     */
    public function json()
    {
        return json_encode( $this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
    }

    /**
     * The translated labels of the library tags from the .ts files of share/translations (and of extensions,
     * when given): only messages that are finished translations are taken.
     *
     * @param expCustomTagDefinition[] $definitions
     * @param string[] $tsFiles locale => path of translation.ts
     * @param string $context
     * @return array locale => tag id => array( label, description, attributes, choices )
     */
    public static function labelsFromTsFiles( array $definitions, array $tsFiles, $context = self::LABEL_CONTEXT )
    {
        $out = array();
        foreach ( $tsFiles as $locale => $file )
        {
            $messages = self::tsMessages( $file, $context );
            if ( !$messages )
            {
                continue;
            }
            foreach ( $definitions as $name => $definition )
            {
                $data = $definition->toArray();
                $entry = array();
                $label = isset( $data['label'] ) ? (string)$data['label'] : '';
                $description = isset( $data['description'] ) ? (string)$data['description'] : '';
                if ( $label !== '' && isset( $messages[$label] ) )
                {
                    $entry['label'] = $messages[$label];
                }
                if ( $description !== '' && isset( $messages[$description] ) )
                {
                    $entry['description'] = $messages[$description];
                }
                foreach ( isset( $data['attributes'] ) ? (array)$data['attributes'] : array() as $attributeName => $spec )
                {
                    if ( isset( $spec['label'] ) && $spec['label'] !== '' && isset( $messages[$spec['label']] ) )
                    {
                        $entry['attributes'][$attributeName] = $messages[$spec['label']];
                    }
                    foreach ( isset( $spec['options'] ) ? (array)$spec['options'] : array() as $option )
                    {
                        $text = isset( $spec['option_labels'][$option] ) && $spec['option_labels'][$option] !== ''
                            ? (string)$spec['option_labels'][$option] : ucfirst( str_replace( '_', ' ', $option ) );
                        if ( isset( $messages[$text] ) )
                        {
                            $entry['choices'][$attributeName][$option] = $messages[$text];
                        }
                    }
                }
                if ( $entry )
                {
                    $out[$locale][$name] = $entry;
                }
            }
        }
        ksort( $out );
        return $out;
    }

    /**
     * The finished messages of one context of a .ts file (no DTD is loaded).
     *
     * @param string $file
     * @param string $context
     * @return string[] source => translation
     */
    public static function tsMessages( $file, $context )
    {
        $text = @file_get_contents( $file );
        if ( $text === false || strpos( $text, '<name>' . $context . '</name>' ) === false )
        {
            return array();
        }
        $text = preg_replace( '/<!DOCTYPE[^>]*>/i', '', $text );
        $document = new DOMDocument();
        if ( !@$document->loadXML( $text, LIBXML_NONET ) )
        {
            return array();
        }
        $xpath = new DOMXPath( $document );
        $out = array();
        foreach ( $xpath->query( '//context[name="' . $context . '"]/message' ) as $message )
        {
            $source = $xpath->query( 'source', $message )->item( 0 );
            $translation = $xpath->query( 'translation', $message )->item( 0 );
            if ( !$source || !$translation || $translation->textContent === ''
                 || in_array( $translation->getAttribute( 'type' ), array( 'unfinished', 'obsolete', 'vanished' ), true ) )
            {
                continue;
            }
            $out[$source->textContent] = $translation->textContent;
        }
        return $out;
    }

    /**
     * Compares this manifest with the Platform library (exponential:custom-tags:list --json in a Platform
     * project): the same rules as the Platform bundle's exponential:custom-tags:parity.
     *
     * @param array $platformTags tag id => Platform definition in manifest form
     * @param string[] $exceptions tag id => reason
     * @return array list of array( status => PASS|FAIL|SKIP, tag, message )
     */
    public function parity( array $platformTags, array $exceptions = array() )
    {
        $results = array();
        $kernelTags = $this->tags();
        $ids = array_unique( array_merge( array_keys( $kernelTags ), array_keys( $platformTags ) ) );
        sort( $ids );
        foreach ( $ids as $id )
        {
            if ( isset( $exceptions[$id] ) )
            {
                $results[] = array( 'status' => 'SKIP', 'tag' => $id, 'message' => 'exception: ' . $exceptions[$id] );
            }
            elseif ( !isset( $platformTags[$id] ) )
            {
                $results[] = array( 'status' => 'FAIL', 'tag' => $id, 'message' => 'in the kernel library, missing in the Platform library' );
            }
            elseif ( !isset( $kernelTags[$id] ) )
            {
                $results[] = array( 'status' => 'FAIL', 'tag' => $id, 'message' => 'in the Platform library, missing in the kernel library' );
            }
            else
            {
                $problems = self::compare( $kernelTags[$id], $platformTags[$id] );
                $results[] = $problems
                    ? array( 'status' => 'FAIL', 'tag' => $id, 'message' => implode( '; ', $problems ) )
                    : array( 'status' => 'PASS', 'tag' => $id, 'message' => 'matches' );
            }
        }
        return $results;
    }

    /**
     * @param array $kernel
     * @param array $platform
     * @return string[]
     */
    protected static function compare( array $kernel, array $platform )
    {
        $problems = array();
        if ( !empty( $kernel['trusted'] ) )
        {
            $problems[] = 'trusted in the kernel: raw HTML cannot be offered on Platform (list it as an exception)';
        }
        if ( !empty( $kernel['inline'] ) !== !empty( $platform['inline'] ) )
        {
            $problems[] = 'inline differs';
        }
        $kernelAliases = isset( $kernel['aliases'] ) ? (array)$kernel['aliases'] : array();
        $platformAliases = isset( $platform['aliases'] ) ? (array)$platform['aliases'] : array();
        sort( $kernelAliases );
        sort( $platformAliases );
        if ( $kernelAliases !== $platformAliases )
        {
            $problems[] = 'aliases differ (kernel: ' . implode( ',', $kernelAliases ) . '; Platform: ' . implode( ',', $platformAliases ) . ')';
        }
        $kernelAttributes = isset( $kernel['attributes'] ) ? (array)$kernel['attributes'] : array();
        $platformAttributes = isset( $platform['attributes'] ) ? (array)$platform['attributes'] : array();
        foreach ( array_diff( array_keys( $kernelAttributes ), array_keys( $platformAttributes ) ) as $name )
        {
            $problems[] = "attribute '$name' missing on Platform";
        }
        foreach ( array_diff( array_keys( $platformAttributes ), array_keys( $kernelAttributes ) ) as $name )
        {
            $problems[] = "attribute '$name' missing in the kernel";
        }
        $text = array( 'text', 'textarea' );
        foreach ( array_intersect_key( $kernelAttributes, $platformAttributes ) as $name => $spec )
        {
            $kernelType = isset( $spec['type'] ) ? (string)$spec['type'] : 'text';
            $platformType = isset( $platformAttributes[$name]['type'] ) ? (string)$platformAttributes[$name]['type'] : 'text';
            if ( $kernelType !== $platformType && !( in_array( $kernelType, $text, true ) && in_array( $platformType, $text, true ) ) )
            {
                $problems[] = "attribute '$name' type differs (kernel $kernelType, Platform $platformType)";
            }
            if ( !empty( $spec['required'] ) !== !empty( $platformAttributes[$name]['required'] ) )
            {
                $problems[] = "attribute '$name' required differs";
            }
            $kernelOptions = isset( $spec['options'] ) ? array_values( (array)$spec['options'] ) : array();
            $platformOptions = isset( $platformAttributes[$name]['options'] ) ? array_values( (array)$platformAttributes[$name]['options'] ) : array();
            if ( $kernelOptions !== $platformOptions )
            {
                $problems[] = "attribute '$name' options differ";
            }
        }
        return $problems;
    }
}
