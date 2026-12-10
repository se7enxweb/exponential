<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The policy limitation "Workflow stage" of content/edit and content/publish: the policy applies only to content with
 * a running workflow instance in one of the chosen stages. Values are `<identifier>/<stage id>`. Content without a
 * running instance matches no value, so a policy with the limitation does not allow it. Only values that name a stage
 * of the published definitions count; a stage removed from the definition matches nothing, even for instances that still
 * run on an older version of it.
 */
class expWorkflowStageLimitation implements ezpContentLimitationHandler
{
    /** @var callable|null function( int $objectId ): array[] rows with `identifier` and `stage` of the running instances */
    private $instancesOf;

    /** @var callable|null function( string $value ): string, the database's escaping */
    private $escape;

    /** @var callable|null function(): string[] the `<identifier>/<stage id>` values of the published definitions */
    private $publishedStages;

    /**
     * @param callable|null $instancesOf for tests; the kernel instantiates the class without arguments
     * @param callable|null $escape for tests
     * @param callable|null $publishedStages for tests
     */
    public function __construct( $instancesOf = null, $escape = null, $publishedStages = null )
    {
        $this->instancesOf = $instancesOf;
        $this->escape = $escape;
        $this->publishedStages = $publishedStages;
    }

    /**
     * Offers the limitation on content/edit and content/publish; every other module or function stays as it is.
     * Listener of the filter module/functionlist.
     *
     * @param array $functionList
     * @param string $moduleName
     * @return array
     */
    public static function functionList( $functionList, $moduleName = '' )
    {
        if ( $moduleName !== 'content' || !is_array( $functionList ) )
            return $functionList;
        foreach ( array( 'edit', 'publish' ) as $function )
        {
            if ( !isset( $functionList[$function] ) || !is_array( $functionList[$function] ) )
                continue;
            $functionList[$function]['WorkflowStage'] = array(
                'name' => 'WorkflowStage',
                'label' => 'Workflow stage',
                'values' => array(),
                'class' => 'expWorkflowPolicy',
                'function' => 'stages',
                'parameter' => array() );
        }
        return $functionList;
    }

    public function checkAccess( $limitation, array $values, $functionName, $subject, $userID )
    {
        $objectId = self::objectId( $subject );
        if ( $objectId <= 0 )
            return false;
        $wanted = array_fill_keys( $this->usable( $values ), true );
        if ( !$wanted )
            return false;
        foreach ( $this->instances( $objectId ) as $row )
        {
            if ( isset( $row['identifier'], $row['stage'] ) && isset( $wanted[$row['identifier'] . '/' . $row['stage']] ) )
                return true;
        }
        return false;
    }

    public function permissionSQL( $limitation, array $values, $tableAliasName, $userID )
    {
        $escape = $this->escape ?? array( eZDB::instance(), 'escapeString' );
        $pairs = array();
        foreach ( $this->usable( $values ) as $value )
        {
            $parts = self::split( $value );
            $pairs[] = "( d.identifier = '" . call_user_func( $escape, $parts[0] ) . "' AND i.stage = '" . call_user_func( $escape, $parts[1] ) . "' )";
        }
        if ( !$pairs )
            return false;
        return 'ezcontentobject.id IN ( SELECT i.object_id FROM expwf_instance i INNER JOIN expwf_definition d ON d.id = i.definition_id'
            . " WHERE i.status = 'running' AND ( " . implode( ' OR ', $pairs ) . ' ) )';
    }

    /**
     * Keeps the values that are well-formed and exactly name a stage of the published definitions. The exact match
     * keeps the PHP comparison and the database's (case-insensitive) one from disagreeing.
     *
     * @return string[]
     */
    private function usable( array $values ): array
    {
        $published = $this->publishedStages !== null
            ? (array) call_user_func( $this->publishedStages )
            : array_column( ( new expWorkflowPolicy() )->stages(), 'id' );
        $published = array_flip( array_filter( $published, 'is_string' ) );
        $out = array();
        foreach ( $values as $value )
        {
            if ( is_string( $value ) && isset( $published[$value] ) && self::split( $value ) !== null )
                $out[] = $value;
        }
        return $out;
    }

    /** @return array|null identifier and stage id of a value; null without a slash or with an empty part */
    private static function split( string $value ): ?array
    {
        $at = strpos( $value, '/' );
        if ( $at === false || $at === 0 || $at === strlen( $value ) - 1 )
            return null;
        return array( substr( $value, 0, $at ), substr( $value, $at + 1 ) );
    }

    /** @param mixed $subject object, node or version */
    private static function objectId( $subject ): int
    {
        if ( $subject instanceof eZContentObject )
            return (int) $subject->attribute( 'id' );
        if ( $subject instanceof eZContentObjectTreeNode || $subject instanceof eZContentObjectVersion )
            return (int) $subject->attribute( 'contentobject_id' );
        return 0;
    }

    private function instances( int $objectId ): array
    {
        if ( $this->instancesOf !== null )
            return (array) call_user_func( $this->instancesOf, $objectId );
        $rows = eZDB::instance()->arrayQuery( 'SELECT d.identifier AS identifier, i.stage AS stage FROM expwf_instance i'
            . ' INNER JOIN expwf_definition d ON d.id = i.definition_id'
            . ' WHERE i.object_id = ' . $objectId . " AND i.status = 'running'" );
        return $rows ?: array();
    }
}
