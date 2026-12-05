<?php
/**
 * The answer schemas of the expservices functions the services bridge types (expApiEzjscoreBridge): the shapes the
 * expservices domain classes export (exportNode(), exportObject(), the page meta), and which function answers which.
 * A function listed in OUTPUTS answers exactly that schema in its envelope's data; the test of the bridge calls each
 * of them on a fixture and checks the answer against it. A function not listed answers untyped data until it is.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiEzjscoreSchemas
{
    const REF = '#/components/schemas/';

    /**
     * <section>::<method> => the schema of data: a component name, or array( 'list' => component name ) for a list.
     * Read off the code of each function (exportNode( $node, true ), nodeList() and page( exportNodes() ) ...).
     */
    const OUTPUTS = array(
        // expnode: ok( exportNode( $node, true ) ) or ok( exportNode( $node ) )
        'expnode::get' => 'ServicesNode',
        'expnode::parent' => 'ServicesNode',
        // expnode: page( exportNodes( ... ) )
        'expnode::children' => array( 'list' => 'ServicesNode' ),
        'expnode::subtree' => array( 'list' => 'ServicesNode' ),
        'expnode::find' => array( 'list' => 'ServicesNode' ),
        'expnode::hidden' => array( 'list' => 'ServicesNode' ),
        'expnode::siblings' => array( 'list' => 'ServicesNode' ),
        // expnode: ok( exportNodes( ... ) )
        'expnode::path' => array( 'list' => 'ServicesNode' ),
        'expnode::locations' => array( 'list' => 'ServicesNode' ),
        // expsearch::search: page( exportNode( ... ) per hit )
        'expsearch::search' => array( 'list' => 'ServicesNode' ),
    );

    /**
     * @return array component name => JSON Schema
     */
    public static function components()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        $date = array( 'type' => array( 'string', 'null' ), 'description' => 'ISO 8601 date and time; null when not set.' );
        $bool = array( 'type' => 'boolean' );
        return array(
            'ServicesMeta' => array( 'type' => 'object', 'description' => 'The meta of an answer: for a page, the paging.',
                                     'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int, 'count' => $int,
                                                            'has_more' => $bool ) ),
            'ServicesCount' => array( 'type' => 'object', 'required' => array( 'count' ), 'properties' => array( 'count' => $int ) ),
            'ServicesObject' => array( 'type' => 'object', 'description' => 'A content object.',
                                       'required' => array( 'id', 'name', 'class', 'class_id', 'remote_id', 'section_id', 'owner_id',
                                                            'current_version', 'status', 'published', 'modified', 'main_node_id',
                                                            'initial_language', 'always_available' ),
                                       'properties' => array( 'id' => $int, 'name' => $string, 'class' => $string, 'class_id' => $int,
                                                              'remote_id' => $string, 'section_id' => $int, 'owner_id' => $int,
                                                              'current_version' => $int, 'status' => $int, 'published' => $date,
                                                              'modified' => $date, 'main_node_id' => $int,
                                                              'initial_language' => $string, 'always_available' => $bool,
                                                              'languages' => array( 'type' => 'array', 'items' => $string ),
                                                              'node_ids' => array( 'type' => 'array', 'items' => $int ) ) ),
            'ServicesNode' => array( 'type' => 'object', 'description' => 'A node (location) with the facts of its object.',
                                     'required' => array( 'node_id', 'object_id', 'parent_node_id', 'main_node_id', 'is_main', 'class', 'name',
                                                          'url_alias', 'depth', 'path_ids', 'priority', 'sort_field', 'sort_order', 'is_hidden',
                                                          'is_invisible', 'remote_id' ),
                                     'properties' => array( 'node_id' => $int, 'object_id' => $int, 'parent_node_id' => $int, 'main_node_id' => $int,
                                                            'is_main' => $bool, 'class' => $string, 'name' => $string, 'url_alias' => $string,
                                                            'depth' => $int, 'path_ids' => array( 'type' => 'array', 'items' => $int ),
                                                            'priority' => $int, 'sort_field' => $string,
                                                            'sort_order' => array( 'type' => 'string', 'enum' => array( 'asc', 'desc' ) ),
                                                            'is_hidden' => $bool, 'is_invisible' => $bool, 'remote_id' => $string,
                                                            'section_id' => $int, 'published' => $date, 'modified' => $date, 'owner_id' => $int,
                                                            'is_container' => $bool, 'children_count' => $int,
                                                            'object' => array( 'oneOf' => array( array( '$ref' => self::REF . 'ServicesObject' ), array( 'type' => 'null' ) ) ) ) ),
        );
    }

    /**
     * @param string $section
     * @param string $method
     * @return array|null the JSON Schema of the data of the function, null when it is not typed
     */
    public static function output( $section, $method )
    {
        $key = strtolower( $section . '::' . $method );
        if ( !isset( self::OUTPUTS[$key] ) )
            return null;
        $output = self::OUTPUTS[$key];
        if ( is_array( $output ) )
            return array( 'type' => 'array', 'items' => array( '$ref' => self::REF . $output['list'] ) );
        return array( '$ref' => self::REF . $output );
    }
}

?>
