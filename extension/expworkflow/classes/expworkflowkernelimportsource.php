<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Import source on the kernel tables of one siteaccess. Read-only: SELECT only, and INI files are parsed from the
 * given path, so the source extension need not be active. D:add-workflow-webhooks-and-importers/11
 */
class expWorkflowKernelImportSource implements expWorkflowImportSource
{
    const TRIGGER_MODULE = 'content';
    const TRIGGER_FUNCTION = 'publish';
    const TRIGGER_BEFORE = 'b';

    private $db;
    private $siteaccess;
    private $root;
    /** @var string[]|null directories of the extensions to read settings/ from, in order */
    private $extensionDirs;

    /**
     * @param string|null $root installation root, null: eZSys::rootDir()
     * @param string[]|null $extensionDirs null: every directory under <root>/extension
     */
    public function __construct( $db, string $siteaccess, ?string $root = null, ?array $extensionDirs = null )
    {
        $this->db = $db;
        $this->siteaccess = $siteaccess;
        $this->root = rtrim( $root ?? eZSys::rootDir(), '/' );
        $this->extensionDirs = $extensionDirs;
    }

    public function events(): array
    {
        $events = array();
        foreach ( $this->workflowIds() as $workflowId )
        {
            foreach ( $this->workflowEvents( $workflowId ) as $row )
            {
                $events[] = self::event( $workflowId, $row );
                if ( $row['workflow_type_string'] === 'event_ezmultiplexer' && (int) $row['data_int1'] > 0 )
                {
                    $conditions = self::multiplexerConditions( $row );
                    foreach ( $this->workflowEvents( (int) $row['data_int1'] ) as $nested )
                        $events[] = self::event( (int) $row['data_int1'], $nested ) + array( 'multiplexer' => $conditions );
                }
            }
        }
        return $events;
    }

    public function rows( string $collection ): array
    {
        switch ( $collection )
        {
            case 'wait_until_date':
                return $this->db->arrayQuery(
                    'SELECT v.workflow_event_id, c.identifier AS class, a.identifier AS attribute, a.data_type_string AS datatype'
                    . ' FROM ezwaituntildatevalue v'
                    . ' JOIN ezcontentclass c ON c.id = v.contentclass_id AND c.version = 0'
                    . ' JOIN ezcontentclass_attribute a ON a.id = v.contentclass_attribute_id AND a.version = 0'
                    . ' WHERE v.workflow_event_version = 0 ORDER BY v.id' );
            case 'triggers':
                return $this->db->arrayQuery( 'SELECT module_name, function_name, connect_type, workflow_id FROM eztrigger ORDER BY id' );
            case 'roles':
                return $this->db->arrayQuery( 'SELECT id, name FROM ezrole WHERE version = 0 ORDER BY id' );
            case 'user_groups':
                return $this->db->arrayQuery(
                    'SELECT o.id, o.name FROM ezcontentobject o JOIN ezcontentclass c ON c.id = o.contentclass_id AND c.version = 0'
                    . " WHERE c.identifier = 'user_group' ORDER BY o.id" );
            case 'languages':
                return $this->db->arrayQuery( 'SELECT id AS mask, locale FROM ezcontent_language ORDER BY id' );
        }
        return array();
    }

    public function iniFile( string $path ): array
    {
        $settings = array();
        foreach ( self::iniCandidates( $path, $this->root, $this->extensionDirs ?? $this->scanExtensions(), $this->siteaccess ) as $file )
        {
            if ( is_file( $file ) )
                $settings = self::mergeIni( $settings, self::readIni( $file ) );
        }
        return $settings;
    }

    /**
     * The settings of one INI file, by its path. Not eZINI::fetchFromFile(): it puts the installation root in front
     * of every path, an absolute one too, and read nothing. D:add-workflow-webhooks-and-importers/11a
     */
    private static function readIni( string $file ): array
    {
        $ini = new eZINI( basename( $file ), false, null, false, false, true, false, false );
        $ini->parse( array( $file ), $file );
        return $ini->getNamedArray();
    }

    public function stateGroups(): array
    {
        $groups = array();
        foreach ( $this->db->arrayQuery( 'SELECT id, identifier FROM ezcobj_state_group ORDER BY id' ) as $group )
        {
            $states = $this->db->arrayQuery( 'SELECT identifier FROM ezcobj_state WHERE group_id = ' . (int) $group['id'] . ' ORDER BY priority, id' );
            $groups[] = array( 'identifier' => $group['identifier'], 'states' => array_column( $states, 'identifier' ) );
        }
        return $groups;
    }

    public function latestDefinitionForClass( string $class ): ?array
    {
        $escaped = $this->db->escapeString( $class );
        $bound = $this->db->arrayQuery( "SELECT wf_identifier FROM expwf_binding WHERE class_identifier = '$escaped' ORDER BY priority DESC, id", array( 'limit' => 1 ) );
        if ( !$bound )
            return null;
        $versions = $this->db->arrayQuery( "SELECT body FROM expwf_definition WHERE identifier = '" . $this->db->escapeString( $bound[0]['wf_identifier'] ) . "' ORDER BY def_version DESC", array( 'limit' => 1 ) );
        $body = $versions ? json_decode( $versions[0]['body'], true ) : null;
        return is_array( $body ) ? $body : null;
    }

    /**
     * Files that can hold `$path` (e.g. settings/x.ini), lowest precedence first: extension settings/, then
     * settings/siteaccess/<sa>/, then settings/override/. Pure. D:add-workflow-webhooks-and-importers/11
     *
     * @return string[]
     */
    public static function iniCandidates( string $path, string $root, array $extensionDirs, string $siteaccess ): array
    {
        $name = basename( $path );
        $dirs = array();
        foreach ( $extensionDirs as $dir )
            $dirs[] = rtrim( $dir, '/' ) . '/settings';
        $dirs[] = $root . '/settings/siteaccess/' . $siteaccess;
        $dirs[] = $root . '/settings/override';
        $files = array();
        foreach ( $dirs as $dir )
        {
            foreach ( array( $name, $name . '.append.php', $name . '.append' ) as $file )
                $files[] = $dir . '/' . $file;
        }
        return $files;
    }

    /** Later wins per section and key; an array value replaces the earlier one. */
    public static function mergeIni( array $base, array $over ): array
    {
        foreach ( $over as $section => $values )
            $base[$section] = array_replace( $base[$section] ?? array(), (array) $values );
        return $base;
    }

    /** @return string[] the languages of an event that are stored by their code and not in the mask */
    public static function languageCodes( array $row ): array
    {
        return array_values( array_filter( explode( ',', (string) ( $row['data_text5'] ?? '' ) ),
                                           static function ( $entry ) { return (bool) preg_match( '/^[a-z]{3}-[A-Z]{2}/', $entry ); } ) );
    }

    /** @return string[] the conditions a multiplexer event sets: section, user_group, class, language */
    public static function multiplexerConditions( array $row ): array
    {
        $set = array();
        foreach ( array( 'section' => 'data_text1', 'user_group' => 'data_text2', 'class' => 'data_text5' ) as $name => $column )
        {
            $text = (string) ( $row[$column] ?? '' );
            // the codes of languages are behind the classes (expWorkflowEventLanguages of the kernel)
            if ( $name === 'class' )
                $text = implode( ',', array_diff( explode( ',', $text ), self::languageCodes( $row ) ) );
            if ( trim( $text ) !== '' )
                $set[] = $name;
        }
        if ( ( (int) ( $row['data_int2'] ?? 0 ) & ~1 ) !== 0 || self::languageCodes( $row ) )
            $set[] = 'language';
        return $set;
    }

    private static function event( int $workflowId, array $row ): array
    {
        return array( 'workflow' => $workflowId, 'type' => $row['workflow_type_string'], 'data' => $row );
    }

    /** @return int[] workflows run by content/publish/before */
    private function workflowIds(): array
    {
        $rows = $this->db->arrayQuery( "SELECT workflow_id FROM eztrigger WHERE module_name = '" . self::TRIGGER_MODULE . "' AND function_name = '"
            . self::TRIGGER_FUNCTION . "' AND connect_type = '" . self::TRIGGER_BEFORE . "' AND workflow_id > 0" );
        return array_map( 'intval', array_column( $rows, 'workflow_id' ) );
    }

    private function workflowEvents( int $workflowId ): array
    {
        return $this->db->arrayQuery( 'SELECT * FROM ezworkflow_event WHERE workflow_id = ' . $workflowId . ' AND version = 0 ORDER BY placement, id' );
    }

    /** @return string[] */
    private function scanExtensions(): array
    {
        return glob( $this->root . '/extension/*', GLOB_ONLYDIR ) ?: array();
    }
}
