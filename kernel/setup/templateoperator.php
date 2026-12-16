<?php
/**
 * The template extension wizard view.
 *
 * Replaces the three step download-a-file wizard that stood here since 2003.
 * That one asked five questions, ignored three of the answers, and handed back
 * one php file. This one writes a working extension carrying any mixture of
 * operators, functions, fetch functions and fetch aliases, with the
 * registration that makes each of them reachable.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */

// #16915: on a read-only code directory this view writes nothing and says so
if ( $readOnlyResult = expWritableDir::guardView( 'setup/templateoperator' ) )
{
    return $readOnlyResult;
}

// The code is in kernel/private/classes/views/setup/templateoperator.php (#207); this file is the entry point.
return \Exponential\View\Kernel\Setup\Templateoperator::main( __FILE__, get_defined_vars() );
