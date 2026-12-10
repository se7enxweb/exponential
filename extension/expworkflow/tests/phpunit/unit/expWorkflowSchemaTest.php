<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowSchemaTest extends TestCase
{
    const RESERVED = 'ACCESS ADD ALL ALTER AND ANY AS ASC AUDIT BETWEEN BY CHAR CHECK CLUSTER COLUMN COMMENT COMPRESS CONNECT CREATE CURRENT DATE DECIMAL DEFAULT DELETE DESC DISTINCT DROP ELSE EXCLUSIVE EXISTS FILE FLOAT FOR FROM GRANT GROUP HAVING IDENTIFIED IMMEDIATE IN INCREMENT INDEX INITIAL INSERT INTEGER INTERSECT INTO IS KEY LEVEL LIKE LOCK LONG MODE MODIFY NOT NOWAIT NULL NUMBER OF OFFLINE ON ONLINE OPTION OR ORDER PRIOR PRIVILEGES PUBLIC RAW RENAME RESOURCE REVOKE ROW ROWID ROWNUM ROWS SELECT SESSION SET SHARE SIZE SMALLINT START SUCCESSFUL SYNONYM SYSDATE TABLE THEN TO TRIGGER UID UNION UNIQUE UPDATE USER VALIDATE VALUES VARCHAR VARCHAR2 VIEW WHERE WITH RANK GROUPS SYSTEM RANGE READ INTERVAL ANALYZE DESCRIBE DIV EXPLAIN LIMIT OFFSET WINDOW';

    const TABLES = array( 'expwf_definition', 'expwf_binding', 'expwf_instance', 'expwf_history', 'expwf_timer',
                          'expwf_vote', 'expwf_reviewer', 'expwf_hook', 'expwf_delivery', 'expwf_outward', 'expwf_mail_link', 'expwf_callback' );

    public function testNamesFitEveryEngine()
    {
        $reserved = explode( ' ', self::RESERVED );
        $this->assertEqualsCanonicalizing( self::TABLES, expWorkflowSchema::tables() );
        foreach ( expWorkflowSchema::definition() as $table => $def )
        {
            $names = array( $table );
            $names = array_merge( $names, array_keys( $def['fields'] ), array_keys( $def['indexes'] ) );
            foreach ( $names as $name )
            {
                $this->assertLessThanOrEqual( 30, strlen( $name ), $name );
                if ( $name !== 'PRIMARY' )
                    $this->assertNotContains( strtoupper( $name ), $reserved, "$table.$name" );
            }
            $this->assertArrayHasKey( 'PRIMARY', $def['indexes'], $table );
        }
    }

    public function testMailLinkTableIsOncePerInstanceEntryAndApprover()
    {
        $def = expWorkflowSchema::definition()['expwf_mail_link'];
        $this->assertSame( 'unique', $def['indexes']['expwf_mail_link_once']['type'] );
        $this->assertSame( array( 'instance_id', 'entered', 'user_id' ), $def['indexes']['expwf_mail_link_once']['fields'] );
        $this->assertSame( array( 'created' ), $def['indexes']['expwf_mail_link_created']['fields'] );
        $this->assertEqualsCanonicalizing( array( 'id', 'instance_id', 'entered', 'user_id', 'transition', 'history_id', 'created' ), array_keys( $def['fields'] ) );
    }

    public function testCallbackTable()
    {
        $def = expWorkflowSchema::definition()['expwf_callback'];
        $this->assertEqualsCanonicalizing( array( 'id', 'instance_id', 'transition', 'entered', 'request_id', 'created' ), array_keys( $def['fields'] ) );
        $this->assertSame( '60', (string) $def['fields']['transition']['length'] );
        $this->assertSame( '36', (string) $def['fields']['request_id']['length'] );
        $this->assertSame( 'unique', $def['indexes']['expwf_callback_once']['type'] );
        $this->assertSame( array( 'instance_id', 'transition', 'entered' ), $def['indexes']['expwf_callback_once']['fields'] );
        $this->assertSame( array( 'created' ), $def['indexes']['expwf_callback_created']['fields'] );
        $this->assertCount( 12, expWorkflowSchema::tables() );
    }

    public function testOutwardLedgerAndDeliveryOutcome()
    {
        $def = expWorkflowSchema::definition();
        $this->assertSame( 'unique', $def['expwf_outward']['indexes']['expwf_outward_once']['type'] );
        $this->assertSame( array( 'instance_id', 'action_ref', 'recipient_hash' ), $def['expwf_outward']['indexes']['expwf_outward_once']['fields'] );
        $this->assertSame( 'sent', $def['expwf_delivery']['fields']['outcome']['default'] );
        // the site event of a delivery, '' for a transition D:add-newsletter-subscriber-webhooks/5
        $this->assertSame( '100', (string) $def['expwf_delivery']['fields']['event']['length'] );
        $this->assertSame( '', $def['expwf_delivery']['fields']['event']['default'] );
    }

    public function testOperationColumns()
    {
        $def = expWorkflowSchema::definition();
        foreach ( array( 'expwf_binding', 'expwf_instance' ) as $table )
        {
            $field = $def[$table]['fields']['operation'];
            $this->assertSame( array( 20, 'varchar', 'publish' ), array( $field['length'], $field['type'], $field['default'] ), $table );
        }
        $this->assertSame( 'longtext', $def['expwf_instance']['fields']['operation_args']['type'] );
        $this->assertSame( 'non-unique', $def['expwf_instance']['indexes']['expwf_instance_op']['type'] );
        $this->assertSame( array( 'object_id', 'operation', 'status' ), $def['expwf_instance']['indexes']['expwf_instance_op']['fields'] );
    }

    public function testBindingStartStateColumn()
    {
        $field = expWorkflowSchema::definition()['expwf_binding']['fields']['start_state'];
        $this->assertSame( array( 100, 'varchar', '' ), array( $field['length'], $field['type'], $field['default'] ) );
    }

    public function testIndexNamesAreGloballyUnique()
    {
        $seen = array();
        foreach ( expWorkflowSchema::definition() as $def )
            foreach ( array_keys( $def['indexes'] ) as $name )
                if ( $name !== 'PRIMARY' )
                {
                    $this->assertArrayNotHasKey( $name, $seen );
                    $seen[$name] = true;
                }
    }

    public function testTablesEqualsDefinitionKeys()
    {
        $this->assertSame( array_keys( expWorkflowSchema::definition() ), expWorkflowSchema::tables() );
    }

    public function testUniqueIndexes()
    {
        $def = expWorkflowSchema::definition();
        $found = false;
        foreach ( $def['expwf_definition']['indexes'] as $index )
            if ( $index['type'] === 'unique' && $index['fields'] === array( 'identifier', 'def_version' ) )
                $found = true;
        $this->assertTrue( $found );
        $found = false;
        foreach ( $def['expwf_vote']['indexes'] as $index )
            if ( $index['type'] === 'unique' && $index['fields'] === array( 'instance_id', 'stage', 'user_id' ) )
                $found = true;
        $this->assertTrue( $found );
    }

    public function testMongoDescription()
    {
        $description = expWorkflowSchema::mongoDescription();
        $this->assertSame( 'expworkflow', $description['database'] );
        $this->assertCount( 12, $description['collections'] );
        foreach ( $description['collections'] as $collection )
            foreach ( $collection['indexes'] as $index )
            {
                $def = expWorkflowSchema::definition();
                $type = $def[$collection['name']]['indexes'][$index['options']['name']]['type'];
                $this->assertSame( $type === 'unique' || $type === 'primary', isset( $index['options']['unique'] ) );
            }
    }

    public function testInstanceRuntimeColumns()
    {
        $fields = expWorkflowSchema::definition()['expwf_instance']['fields'];
        $this->assertSame( array( 32, 'varchar', '' ), array( $fields['fire_token']['length'], $fields['fire_token']['type'], $fields['fire_token']['default'] ) );
        $this->assertSame( array( 45, 'varchar', '' ), array( $fields['drift_state']['length'], $fields['drift_state']['type'], $fields['drift_state']['default'] ) );
    }

    public function testReviewOptionColumns()
    {
        $def = expWorkflowSchema::definition();
        $this->assertSame( array( 10, 'varchar', 'fire' ), array( $def['expwf_history']['fields']['kind']['length'], $def['expwf_history']['fields']['kind']['type'], $def['expwf_history']['fields']['kind']['default'] ) );
        foreach ( array( 'votes_reset', 'edit_version' ) as $column )
            $this->assertSame( array( 'int', 0 ), array( $def['expwf_instance']['fields'][$column]['type'], $def['expwf_instance']['fields'][$column]['default'] ), $column );
    }

    /** D:add-workflow-translation-join/3 */
    public function testParentColumns()
    {
        $def = expWorkflowSchema::definition()['expwf_instance'];
        foreach ( array( 'parent_id', 'parent_entered' ) as $column )
            $this->assertSame( array( 'int', 0 ), array( $def['fields'][$column]['type'], $def['fields'][$column]['default'] ), $column );
        $this->assertSame( array( 'parent_id', 'parent_entered' ), $def['indexes']['expwf_instance_parent']['fields'] );
    }

    public function testReviewOptionPropertiesRoundTrip()
    {
        $i = new expWorkflowInstance();
        $i->votesReset = 7;
        $i->editVersion = 3;
        $row = $i->toRow();
        $row['id'] = 1;
        $back = expWorkflowInstance::fromRow( $row );
        $this->assertSame( array( 7, 3 ), array( $back->votesReset, $back->editVersion ) );
        $h = new expWorkflowHistoryEntry();
        $this->assertSame( 'fire', $h->kind );
        $h->kind = 'vote';
        $row = $h->toRow();
        $row['id'] = 1;
        $this->assertSame( 'vote', expWorkflowHistoryEntry::fromRow( $row )->kind );
    }

    public function testDbaText()
    {
        $text = expWorkflowSchema::dbaText();
        $this->assertStringStartsWith( '<?php', $text );
        foreach ( self::TABLES as $table )
            $this->assertStringContainsString( $table, $text );
    }

    public function testNewOutcomeColumnIsFollowedByTheBackfillOfFailedRows(): void
    {
        $src = file_get_contents( dirname( __DIR__, 3 ) . '/classes/expworkflowschema.php' );
        self::assertMatchesRegularExpression( "/missing === 'expwf_delivery\\.outcome'.*UPDATE expwf_delivery SET outcome='failed' WHERE status_code IS NULL OR status_code<200 OR status_code>=300/s", $src );
    }
}
