#!/usr/bin/env php
<?php
/**
 * File containing the expi18ndraft.php script.
 *
 * New source strings into every catalogue of a translation directory, drafted by a machine engine with the glossary
 * or from filled worklists, checked before anything is written (doc/eng-us/translation-drafts.md):
 *
 *   ./console exp:i18n:draft translate --input=strings.json      draft, check and write the missing strings
 *   ./console exp:i18n:draft status --input=strings.json --check exit 1 when a catalogue misses one (CI)
 *
 * @alias exp:i18n:draft
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expi18ndraft.php; this file is the entry point.
if ( !class_exists( 'Exponential\\Command\\Kernel\\Expi18ndraft' ) )
{
    fwrite( STDERR, "The translation drafts command class is not in the autoload array: run php bin/php/ezpgenerateautoloads.php -k\n" );
    exit( 2 );
}
\Exponential\Command\Kernel\Expi18ndraft::main( __FILE__ );
