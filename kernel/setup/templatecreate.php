<?php
/**
 * Entry point of kernel/setup/templatecreate.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

// #16915: on a read-only code directory this view writes nothing and says so
if ( $readOnlyResult = expWritableDir::guardView( 'setup/templatecreate' ) )
{
    return $readOnlyResult;
}

// Redirect to visual module which is the correct place for this functionality

// The code is in kernel/private/classes/views/setup/templatecreate.php (#207); this file is the entry point.
return \Exponential\View\Kernel\Setup\Templatecreate::main( __FILE__, get_defined_vars() );
