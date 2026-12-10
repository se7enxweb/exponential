<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Value object of one workflow definition (one version's JSON document). It only parses and exposes; whether the
 * content is valid is the job of expWorkflowValidator, so this class loads without the kernel.
 * D:add-workflow-definitions/1
 */
class expWorkflowDefinition
{
    /** @var array */
    protected $data;

    /** @var string|null The text this was parsed from; kept so empty JSON objects stay objects in toJson(). */
    protected $source = null;

    /**
     * @param array $data The decoded document. Missing parts become empty values, they are not an exception: the
     *                    validator reports them.
     */
    public function __construct( array $data )
    {
        $this->data = $data;
    }

    /**
     * @param string $json
     * @return expWorkflowDefinition
     * @throws InvalidArgumentException when the text is not a JSON object
     */
    public static function fromJson( $json )
    {
        $data = json_decode( (string) $json, true );
        if ( !is_array( $data ) || ( $data !== array() && array_is_list( $data ) ) )
        {
            throw new InvalidArgumentException( 'A workflow definition must be a JSON object: ' . json_last_error_msg() );
        }
        $definition = new self( $data );
        $definition->source = (string) $json;
        return $definition;
    }

    /** @return string */
    public function identifier()
    {
        return $this->scalar( 'identifier' );
    }

    /** @return string */
    public function name()
    {
        return $this->scalar( 'name' );
    }

    /** @return string */
    public function start()
    {
        return $this->scalar( 'start' );
    }

    /** @return string */
    public function stateGroup()
    {
        return $this->scalar( 'state_group' );
    }

    /** @return bool Whether comments may leave the site in webhook payloads; only a literal true counts. D:add-workflow-webhooks-and-importers/7 */
    public function shareNotes()
    {
        return ( $this->data['share_notes'] ?? false ) === true;
    }

    /** @return array[] Stage arrays in document order; entries that are not objects are dropped. */
    public function stages()
    {
        return $this->objects( 'stages' );
    }

    /** @return array[] Transition arrays in document order. */
    public function transitions()
    {
        return $this->objects( 'transitions' );
    }

    /** @return array Editor positions, kept as stored and ignored by validation. */
    public function layout()
    {
        return isset( $this->data['layout'] ) && is_array( $this->data['layout'] ) ? $this->data['layout'] : array();
    }

    /**
     * @param string $id
     * @return array|null
     */
    public function stage( $id )
    {
        foreach ( $this->stages() as $stage )
        {
            if ( ( $stage['id'] ?? null ) === $id )
            {
                return $stage;
            }
        }
        return null;
    }

    /**
     * The document without the layout, for comparisons that must not depend on editor positions.
     * @return array
     */
    public function withoutLayout()
    {
        $data = $this->data;
        unset( $data['layout'] );
        return $data;
    }

    /** @return array The document as it was given, layout included. */
    public function toArray()
    {
        return $this->data;
    }

    /**
     * @return string
     * @throws JsonException when the data cannot be encoded
     */
    public function toJson()
    {
        if ( $this->source !== null )
        {
            return $this->source;
        }
        return json_encode( $this->data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR );
    }

    protected function scalar( $key )
    {
        return isset( $this->data[$key] ) && is_scalar( $this->data[$key] ) ? (string) $this->data[$key] : '';
    }

    protected function objects( $key )
    {
        $list = isset( $this->data[$key] ) && is_array( $this->data[$key] ) ? $this->data[$key] : array();
        return array_values( array_filter( $list, 'is_array' ) );
    }
}
