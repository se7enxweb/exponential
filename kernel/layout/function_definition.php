<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

$FunctionList = array();
$FunctionList['sitedesign_list'] = array( 'name' => 'sitedesign_list',
                                          'operation_types' => array( 'read' ),
                                          'call_method' => array( 'include_file' => 'kernel/layout/ezlayoutfunctioncollection.php',
                                                                  'class' => 'eZLayoutFunctionCollection',
                                                                  'method' => 'fetchSitedesignList' ),
                                          'parameter_type' => 'standard',
                                          'parameters' => array( ) );

// The layout of Exponential Layouts a layout set (/layout/set/print|opml|outline/<path>) draws for a page, false for
// the content view (expLayoutSetPage, design:layout_set/page_body.tpl)
$FunctionList['page_layout'] = array( 'name' => 'page_layout',
                                      'operation_types' => array( 'read' ),
                                      'call_method' => array( 'class' => 'expLayoutSetPage',
                                                              'method' => 'fetchPageLayout' ),
                                      'parameter_type' => 'standard',
                                      'parameters' => array( array( 'name' => 'node_id',
                                                                    'type' => 'integer',
                                                                    'required' => true ),
                                                             array( 'name' => 'view_mode',
                                                                    'type' => 'string',
                                                                    'required' => false,
                                                                    'default' => false ),
                                                             array( 'name' => 'layout_set',
                                                                    'type' => 'string',
                                                                    'required' => false,
                                                                    'default' => false ),
                                                             array( 'name' => 'values',
                                                                    'type' => 'boolean',
                                                                    'required' => false,
                                                                    'default' => true ) ) );

// Keeps the page out of every cache when its layout gave no page body for a moment (expLayoutSetPage::keepPageOutOfCaches(),
// design:layout_set/page_body.tpl)
$FunctionList['page_not_kept'] = array( 'name' => 'page_not_kept',
                                        'operation_types' => array( 'read' ),
                                        'call_method' => array( 'class' => 'expLayoutSetPage',
                                                                'method' => 'fetchPageNotKept' ),
                                        'parameter_type' => 'standard',
                                        'parameters' => array( array( 'name' => 'node_id',
                                                                      'type' => 'integer',
                                                                      'required' => false,
                                                                      'default' => 0 ),
                                                               array( 'name' => 'layout_set',
                                                                      'type' => 'string',
                                                                      'required' => false,
                                                                      'default' => false ) ) );
?>
