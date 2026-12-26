<?php
/**
 * The template fetch functions of the customtag module: safe media fetches of the media custom tags
 * (expCustomTagMediaFetch). Every function returns only what the current user may read.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$FunctionList = array();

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
                                     'parameters' => array( array( 'name' => 'node_id', 'type' => 'integer', 'required' => false, 'default' => 0 ) ) );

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
