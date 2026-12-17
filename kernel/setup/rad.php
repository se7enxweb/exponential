<?php
/**
 * The RAD tools page: every point this system can be extended at, and the tool
 * for it where there is one.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

// #16915: on a read-only code directory this view writes nothing and says so
if ( $readOnlyResult = expWritableDir::guardView( 'setup/rad' ) )
{
    return $readOnlyResult;
}

// The code is in kernel/private/classes/views/setup/rad.php (#207); this file is the entry point.
return \Exponential\View\Kernel\Setup\Rad::main( __FILE__, get_defined_vars() );
