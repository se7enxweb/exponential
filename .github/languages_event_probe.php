<?php
// what ezworkflow_event.data_int2 holds after an approval for a language from bit 31 on is stored through the kernel
require 'tests/bootstrap.php';
require_once 'tests/tests/kernel/classes/contentmodel/fixtures/language_test_database.php';
$db = expLanguageTestDatabase::create( expLanguageTestDatabase::driver() );
eZDB::setInstance( $db );
$db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
$modes = $db->databaseName() === 'mysql' ? array( 'default', '' ) : array( 'default' );
foreach ( $modes as $mode )
{
    if ( $mode === '' ) $db->query( "SET SESSION sql_mode = ''" );
    foreach ( array( 1 << 30, 1 << 31, 1 << 40, ( 1 << 31 ) | 2 ) as $i => $mask )
    {
        $id = 100 + $i;
        $db->query( "DELETE FROM ezworkflow_event WHERE id = $id" );
        try
        {
            $event = new eZWorkflowEvent( array( 'id' => $id, 'version' => 0, 'workflow_id' => 3, 'workflow_type_string' => 'event_ezapprove', 'description' => '', 'data_int1' => 0, 'data_int2' => 0, 'data_int3' => 0, 'data_int4' => 0, 'data_text1' => '', 'data_text2' => '', 'data_text3' => '', 'data_text4' => '', 'data_text5' => '', 'placement' => 1 ) );
            $event->setAttribute( 'data_int2', $mask );
            $event->store();
            $error = '';
        }
        catch ( Throwable $e ) { $error = get_class( $e ) . ': ' . substr( $e->getMessage(), 0, 160 ); }
        try { $rows = $db->arrayQuery( "SELECT data_int2 FROM ezworkflow_event WHERE id = $id" ); }
        catch ( Throwable $e ) { $rows = array(); }
        echo $db->databaseName(), ' mode=', $mode, " stored $mask holds ", $rows ? $rows[0]['data_int2'] : 'no row', " $error\n";
    }
}
