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
