<?php
/**
 * What the checks of the relation list use and this version does not have.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

foreach ( array( 'class', 'node', 'object' ) as $file )
    require_once dirname( __DIR__, 4 ) . "/toolkit/extras/kernelwrapper/classes/$file.php";

trait expMigrationRunnerEngineChecks
{
    protected $runnerDir;
    protected static function runnerRoot(){ return dirname( __DIR__, 5 ); }
    protected function runnerDir(){ if ( !$this->runnerDir ){ $this->runnerDir = dirname( __DIR__, 5 ) . '/var/tmp/rel-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) ); mkdir( $this->runnerDir, 0775, true ); } return $this->runnerDir; }
    protected function runnerBegin( $db )
    {
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'relation_test', 'type' => 1 );
        eZINI::instance( 'site.ini' )->setVariable( 'SearchSettings', 'SearchEngine', 'eZSearchEngine' );
        eZINI::instance()->setVariable( 'FileSettings', 'VarDir', $this->runnerDir() . '/var' );
        unset( $GLOBALS['eZContentLanguageList'], $GLOBALS['eZContentLanguageMask'], $GLOBALS['eZContentSectionObjectCache'] );
        eZDB::setInstance( $db );
        eZModule::setGlobalPathList( eZModule::activeModuleRepositories( false ) );
        eZContentObject::clearCache();
    }
    protected function runnerEnd(){ unset( $GLOBALS['eZDBGlobalInstance'], $GLOBALS['eZContentLanguageList'], $GLOBALS['eZContentLanguageMask'] ); eZContentObject::clearCache(); eZContentClass::expireCache(); $this->runnerDir = null; }
}
class expContentObjectActions
{
    // the statements of kernel/content/restore.php of 6.0.14, action AddLocation
    static function restoreFromTrash( $object, $parents )
    {
        $objectID = $object->attribute( 'id' ); $version = $object->attribute( 'current' ); $db = eZDB::instance(); $db->begin();
        foreach ( $version->attribute( 'node_assignments' ) as $assignment ) $assignment->purge();
        foreach ( $parents as $i => $p ) $version->assignToNode( $p, $i === 0 );
        $object->setAttribute( 'status', eZContentObject::STATUS_DRAFT ); $object->store();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT ); $version->store();
        $object->restoreObjectAttributes();
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectID, 'version' => $version->attribute( 'version' ) ) );
        eZContentObjectTrashNode::purgeForObject( $objectID ); eZContentObject::fixReverseRelations( $objectID, 'restore', false );
        $db->commit();
    }
}
