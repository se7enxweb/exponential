<?php
/**
 * Several editors publishing at once on an installed site, for .github/workflows/mongowire.yml: only for a throwaway site.
 *
 *   php tests/tests/lib/ezdb/mongodb/tools/publish-at-once.php --allow-root-user publish <name> <count>
 *   php tests/tests/lib/ezdb/mongodb/tools/publish-at-once.php --allow-root-user check <expected>
 *
 * publish creates <count> folders below the content root, one after the other; started several times it is several
 * editors. check exits with 1 when an object is missing or was stored in part.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

chdir( dirname( __DIR__, 7 ) );
require_once 'autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => 'Several editors publishing at once', 'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '', '', array() );
$script->initialize();
$mode = isset( $options['arguments'][0] ) ? $options['arguments'][0] : '';
const PUBLISH_AT_ONCE_PREFIX = 'at-once-';

$user = eZUser::fetchByName( 'admin' );
eZUser::setCurrentlyLoggedInUser( $user, $user->attribute( 'contentobject_id' ) );

if ( $mode === 'publish' )
{
    $failed = 0;
    for ( $i = 1; $i <= (int)$options['arguments'][2]; $i++ )
    {
        $name = PUBLISH_AT_ONCE_PREFIX . $options['arguments'][1] . '-' . $i;
        $started = microtime( true );
        $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => 2, 'class_identifier' => 'folder',
            'creator_id' => $user->attribute( 'contentobject_id' ), 'attributes' => array( 'name' => $name, 'short_name' => $name ) ) );
        $failed += $object ? 0 : 1;
        $cli->output( sprintf( '%s %s %.0f ms', $name, $object ? 'published' : 'FAILED', ( microtime( true ) - $started ) * 1000 ) );
    }
    $script->shutdown( $failed ? 1 : 0 );
}

$db = eZDB::instance();
$problems = array();
$objects = $db->arrayQuery( "SELECT id, name, status, current_version, contentclass_id FROM ezcontentobject WHERE name LIKE '" . PUBLISH_AT_ONCE_PREFIX . "%'" );
$class = eZContentClass::fetchByIdentifier( 'folder' );
$attributes = count( $class->fetchAttributes() );
$count = function ( $sql ) use ( $db )
{
    $rows = $db->arrayQuery( $sql );
    return count( $rows );
};
foreach ( $objects as $object )
{
    $id = (int)$object['id'];
    if ( (int)$object['status'] !== eZContentObject::STATUS_PUBLISHED )
        $problems[] = "$id has the status {$object['status']}";
    if ( $count( "SELECT id FROM ezcontentobject_attribute WHERE contentobject_id = $id AND version = 1" ) !== $attributes )
        $problems[] = "$id has not all attributes";
    if ( $count( "SELECT id FROM ezcontentobject_version WHERE contentobject_id = $id" ) !== 1 )
        $problems[] = "$id has not one version";
    if ( $count( "SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id = $id" ) !== 1 )
        $problems[] = "$id has not one location";
    if ( $count( "SELECT name FROM ezcontentobject_name WHERE contentobject_id = $id" ) !== 1 )
        $problems[] = "$id has not one name";
}
if ( count( $objects ) !== (int)$options['arguments'][1] )
    $problems[] = count( $objects ) . ' objects, expected ' . (int)$options['arguments'][1];
if ( method_exists( $db, 'transactionSupport' ) )
    $cli->output( 'transactions: ' . json_encode( $db->transactionSupport() ) );
$cli->output( count( $objects ) . ' objects, ' . count( $problems ) . ' problems' );
foreach ( $problems as $problem )
    $cli->output( $problem );
$script->shutdown( $problems ? 1 : 0 );
