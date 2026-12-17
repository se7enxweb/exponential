<?php
/**
 * The fetch functions of the encryption module: exact_match (objects whose encrypted attribute in search mode blind
 * holds a value; expEncryptionSearch).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$FunctionList = array();

$FunctionList['exact_match'] = array( 'name' => 'exact_match',
    'call_method' => array( 'class' => 'expEncryptionSearch', 'method' => 'fetchExactMatch' ),
    'parameter_type' => 'standard',
    'parameters' => array(
        array( 'name' => 'value', 'type' => 'string', 'required' => true ),
        array( 'name' => 'class_attribute', 'type' => 'integer', 'required' => false, 'default' => false ),
        array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 100 ) ) );

?>
