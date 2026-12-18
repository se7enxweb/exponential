<?php
/**
 * The set access (doc/eng-us/headless/access.md): what the requester may do, so a front end shows only the actions that
 * work (an edit button, a "new article" menu, a translate link) instead of trying and failing.
 *
 *   GET /api/content/v1/access/capabilities   accessCapabilities  per node: read, edit, remove, hide, move, locations,
 *                                                                  the classes it may create below, the languages it
 *                                                                  may edit and add
 *   GET /api/content/v1/access/check           accessCheck         module/function pairs: yes, limited or no
 *
 * Both answer for the requester only and never show a policy's limitations (which sections, subtrees, classes): the
 * capabilities apply them to the nodes asked for, the check says only whether a limitation exists. A node the
 * requester may not read answers read: false and nothing else, like a node that does not exist.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiAccessOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'access';
    }

    public function description()
    {
        return 'What the requester may do: per node, and per module function.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $bool = function ( $description ) { return array( 'type' => 'boolean', 'description' => $description ); };
        $strings = function ( $description ) { return array( 'type' => 'array', 'description' => $description, 'items' => array( 'type' => 'string' ) ); };
        return array(
            'AccessNode' => array( 'type' => 'object', 'additionalProperties' => false,
                                   'description' => 'What the requester may do with one node. A node the requester may not read, or that does not exist, '
                                                    . 'answers read: false and every other member false or empty, so the two cannot be told apart.',
                                   'required' => array( 'nodeId', 'read', 'edit', 'remove', 'hide', 'move', 'addLocation', 'removeLocation', 'create', 'createClasses',
                                                        'editLanguages', 'createLanguages', 'diff' ),
                                   'properties' => array(
                                       'nodeId' => array( 'type' => 'integer', 'description' => 'The node asked for.' ),
                                       'read' => $bool( 'Read it (content/read with its limitations).' ),
                                       'edit' => $bool( 'Edit its content (content/edit).' ),
                                       'remove' => $bool( 'Remove it (content/remove).' ),
                                       'hide' => $bool( 'Hide and reveal it (content/hide).' ),
                                       'move' => $bool( 'Move it away (content/move; where to is checked per target).' ),
                                       'addLocation' => $bool( 'Place its content at one more location.' ),
                                       'removeLocation' => $bool( 'Remove this location of its content.' ),
                                       'create' => $bool( 'Create something below it: true exactly when createClasses is not empty.' ),
                                       'createClasses' => $strings( 'The identifiers of the classes the requester may create below it (content/create with its class and parent class limitations); empty when none.' ),
                                       'editLanguages' => $strings( 'The locales of the translations of its content the requester may edit (eng-GB ...).' ),
                                       'createLanguages' => $strings( 'The locales the requester may add a translation of its content in.' ),
                                       'diff' => $bool( 'Compare the versions of its content (content/diff).' ) ) ),
            'AccessCapabilities' => array( 'type' => 'object', 'additionalProperties' => false,
                                           'description' => 'The answer of access.capabilities: one item per node asked for, in the order asked, each node once.',
                                           'required' => array( 'signedIn', 'nodes' ),
                                           'properties' => array( 'signedIn' => $bool( 'The request runs as a signed-in user (false: the anonymous user).' ),
                                                                  'nodes' => array( 'type' => 'array', 'description' => 'One per distinct node id asked for, in the order of nodeIds.',
                                                                                    'items' => array( '$ref' => '#/components/schemas/AccessNode' ) ) ) ),
            'AccessResult' => array( 'type' => 'object', 'additionalProperties' => false,
                                     'description' => 'Whether the requester holds one module function.',
                                     'required' => array( 'module', 'function', 'access' ),
                                     'properties' => array( 'module' => array( 'type' => 'string', 'description' => 'The module asked for (content).' ),
                                                            'function' => array( 'type' => 'string', 'description' => 'The function asked for (create).' ),
                                                            'access' => array( 'type' => 'string', 'enum' => array( 'yes', 'limited', 'no' ),
                                                                               'description' => 'yes: without limitations; limited: by sections, subtrees, classes or the like, which are not answered; no: not at all, also for a module or function that does not exist.' ) ) ),
            'AccessChecks' => array( 'type' => 'object', 'additionalProperties' => false,
                                     'description' => 'The answer of access.check: one item per module/function pair asked for, in the order asked, each pair once.',
                                     'required' => array( 'items' ),
                                     'properties' => array( 'items' => array( 'type' => 'array', 'description' => 'One per distinct pair of functions, in its order.',
                                                                              'items' => array( '$ref' => '#/components/schemas/AccessResult' ) ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'access.capabilities', 'http' => array( 'GET', '/capabilities' ),
                   'summary' => 'What the requester may do with each node: read, edit, remove, hide, move, locations, create (which classes), translate (which languages).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeIds' ), 'properties' => array(
                       'nodeIds' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 50, 'items' => array( 'type' => 'integer', 'minimum' => 1 ) ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccessCapabilities' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'capabilities' ) ),
            array( 'id' => 'access.check', 'http' => array( 'GET', '/check' ),
                   'summary' => 'Whether the requester holds module functions (content/create, shop/buy ...): yes, limited or no.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'functions' ), 'properties' => array(
                       'functions' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 50,
                                             'items' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_]{0,63}/[a-z][a-z0-9_]{0,63}$' ),
                                             'description' => 'module/function pairs.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccessChecks' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'check' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * The access word of hasAccessTo() as answered (pure): yes, limited or no.
     */
    public static function word( $access )
    {
        $word = is_array( $access ) && isset( $access['accessWord'] ) ? (string)$access['accessWord'] : 'no';
        return in_array( $word, array( 'yes', 'limited' ), true ) ? $word : 'no';
    }

    /**
     * The answer of a node the requester may not read (pure).
     */
    public static function unreadable( $nodeId )
    {
        return array( 'nodeId' => (int)$nodeId, 'read' => false, 'edit' => false, 'remove' => false, 'hide' => false, 'move' => false, 'addLocation' => false,
                      'removeLocation' => false, 'create' => false, 'createClasses' => array(), 'editLanguages' => array(), 'createLanguages' => array(), 'diff' => false );
    }

    // ------------------------------------------------------------------ handlers

    public static function capabilities( array $input, expApiOperationCall $call )
    {
        $nodes = array();
        $locales = function ( array $languages ) {
            $out = array();
            foreach ( $languages as $language )
                $out[] = (string)( is_object( $language ) ? $language->attribute( 'locale' ) : $language );
            return $out;
        };
        foreach ( array_values( array_unique( array_map( 'intval', (array)$input['nodeIds'] ) ) ) as $nodeId )
        {
            $node = eZContentObjectTreeNode::fetch( $nodeId );
            $object = $node instanceof eZContentObjectTreeNode ? $node->attribute( 'object' ) : null;
            if ( !$object instanceof eZContentObject || !$node->canRead() )
            {
                $nodes[] = self::unreadable( $nodeId );
                continue;
            }
            $classes = array();
            if ( $node->canCreate() )
                foreach ( (array)$node->canCreateClassList( true ) as $class )
                    $classes[] = (string)( is_object( $class ) ? $class->attribute( 'identifier' ) : $class['identifier'] );
            $nodes[] = array( 'nodeId' => $nodeId, 'read' => true, 'edit' => (bool)$node->canEdit(), 'remove' => (bool)$node->canRemove(),
                              'hide' => (bool)$node->canHide(), 'move' => (bool)$node->canMoveFrom(), 'addLocation' => (bool)$node->canAddLocation(),
                              'removeLocation' => (bool)$node->canRemoveLocation(), 'create' => (bool)$classes, 'createClasses' => $classes,
                              'editLanguages' => $locales( (array)$object->canEditLanguages() ), 'createLanguages' => $locales( (array)$object->canCreateLanguages() ),
                              'diff' => (bool)$object->canDiff() );
            $call->addTags( array( 'l' . $nodeId ) );
        }
        return array( 'signedIn' => !$call->user->isAnonymous(), 'nodes' => $nodes );
    }

    public static function check( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( array_values( array_unique( (array)$input['functions'] ) ) as $pair )
        {
            list( $module, $function ) = explode( '/', (string)$pair, 2 );
            $items[] = array( 'module' => $module, 'function' => $function, 'access' => self::word( $call->user->hasAccessTo( $module, $function ) ) );
        }
        return array( 'items' => $items );
    }
}

?>
