#!/usr/bin/env php
<?php
/**
 * File containing the expodbcimport.php script: the exp:odbc:import command.
 *
 * Imports the tables of an ODBC platform (Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol,
 * Ingres) into the site's database or a data table connection; see
 * doc/eng-us/features/6.0/odbc-platforms.md.
 *
 * @alias exp:odbc:import
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expodbcimport.php; this file is the entry point.
\Exponential\Command\Kernel\Expodbcimport::main( __FILE__ );
