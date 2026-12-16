<?php
/**
 * The kernel override wizard view.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */

// #16915: on a read-only code directory this view writes nothing and says so
if ( $readOnlyResult = expWritableDir::guardView( 'setup/kerneloverride' ) )
{
    return $readOnlyResult;
}

// The code is in kernel/private/classes/views/setup/kerneloverride.php (#207); this file is the entry point.
return \Exponential\View\Kernel\Setup\Kerneloverride::main( __FILE__, get_defined_vars() );
