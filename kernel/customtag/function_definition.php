<?php
/**
 * The template fetch functions of the customtag module.
 *
 *   fetch( 'customtag', 'data', hash( 'url', $url, 'format', 'json', 'path', 'data.items', 'limit', 20 ) )
 *       rows of an external JSON, CSV or RSS/Atom source for the data family of the custom tag library, read on
 *       the server through expCustomTagDataSource: https only, hosts of content.ini [CustomTagDataSettings]
 *       AllowedHosts[] only, with a timeout, a size limit and a cache (doc/eng-us/reference/custom-tags/data/README.md)
 *
 *   fetch( 'customtag', 'content_available' )
 *       true when the content fetch functions can answer (the database is connected); the tags that list the
 *       site's own content ask it first and show their empty state otherwise
 *
 *   fetch( 'customtag', 'sample', hash( 'kind', 'nodes' ) )
 *       in a preview, sample items for a content list that found nothing (nodes, keywords or field); empty on a page
 *
 * The media_* functions are the safe media fetches of the media custom tags
 * (expCustomTagMediaFetch). Every function returns only what the current user may read.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$FunctionList = array();

$FunctionList['data'] = array( 'name' => 'data',
                               'call_method' => array( 'class' => 'expCustomTagDataSource',
                                                       'method' => 'fetchData' ),
                               'parameter_type' => 'standard',
                               'parameters' => array( array( 'name' => 'url',
                                                             'type' => 'string',
                                                             'required' => true ),
                                                      array( 'name' => 'format',
                                                             'type' => 'string',
                                                             'required' => false,
                                                             'default' => 'json' ),
                                                      array( 'name' => 'path',
                                                             'type' => 'string',
                                                             'required' => false,
                                                             'default' => '' ),
                                                      array( 'name' => 'limit',
                                                             'type' => 'integer',
                                                             'required' => false,
                                                             'default' => 0 ) ) );

$FunctionList['content_available'] = array( 'name' => 'content_available',
                                            'call_method' => array( 'class' => 'expCustomTagDataSource',
                                                                    'method' => 'fetchContentAvailable' ),
                                            'parameter_type' => 'standard',
                                            'parameters' => array() );

$FunctionList['sample'] = array( 'name' => 'sample',
                                 'operation_types' => array( 'read' ),
                                 'call_method' => array( 'class' => 'expCustomTagSample', 'method' => 'fetchSample' ),
                                 'parameter_type' => 'standard',
                                 'parameters' => array( array( 'name' => 'kind', 'type' => 'string', 'required' => true ) ) );

$FunctionList['media_image'] = array( 'name' => 'media_image',
                                      'operation_types' => array( 'read' ),
                                      'call_method' => array( 'class' => 'expCustomTagMediaFetch', 'method' => 'fetchImage' ),
                                      'parameter_type' => 'standard',
                                      'parameters' => array( array( 'name' => 'node_id', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                             array( 'name' => 'alias', 'type' => 'string', 'required' => false, 'default' => 'large' ) ) );

$FunctionList['media_images'] = array( 'name' => 'media_images',
                                       'operation_types' => array( 'read' ),
                                       'call_method' => array( 'class' => 'expCustomTagMediaFetch', 'method' => 'fetchImages' ),
                                       'parameter_type' => 'standard',
                                       'parameters' => array( array( 'name' => 'parent_node_id', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                              array( 'name' => 'alias', 'type' => 'string', 'required' => false, 'default' => 'medium' ),
                                                              array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 24 ) ) );

$FunctionList['media_file'] = array( 'name' => 'media_file',
                                     'operation_types' => array( 'read' ),
                                     'call_method' => array( 'class' => 'expCustomTagMediaFetch', 'method' => 'fetchFile' ),
                                     'parameter_type' => 'standard',
                                     'parameters' => array( array( 'name' => 'node_id', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                            array( 'name' => 'kind', 'type' => 'string', 'required' => false, 'default' => '' ) ) );

$FunctionList['media_files'] = array( 'name' => 'media_files',
                                      'operation_types' => array( 'read' ),
                                      'call_method' => array( 'class' => 'expCustomTagMediaFetch', 'method' => 'fetchFiles' ),
                                      'parameter_type' => 'standard',
                                      'parameters' => array( array( 'name' => 'parent_node_id', 'type' => 'integer', 'required' => false, 'default' => 0 ),
                                                             array( 'name' => 'kind', 'type' => 'string', 'required' => false, 'default' => '' ),
                                                             array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 50 ) ) );

$FunctionList['media_texts'] = array( 'name' => 'media_texts',
                                      'operation_types' => array( 'read' ),
                                      'call_method' => array( 'class' => 'expCustomTagMediaTexts', 'method' => 'fetchAll' ),
                                      'parameter_type' => 'standard',
                                      'parameters' => array() );

?>
