<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * expWorkflowEnvironment answered by the running installation.
 * D:add-workflow-definitions/1
 */
class expWorkflowKernelEnvironment implements expWorkflowEnvironment
{
    public function roleExists( $roleId )
    {
        return is_numeric( $roleId ) && eZRole::fetch( (int) $roleId ) instanceof eZRole;
    }

    public function userGroupExists( $groupId )
    {
        if ( !is_numeric( $groupId ) )
            return false;
        $object = eZContentObject::fetch( (int) $groupId );
        if ( !$object instanceof eZContentObject )
            return false;
        $groupClassId = (int) eZINI::instance( 'site.ini' )->variable( 'UserSettings', 'UserGroupClassID' );
        return (int) $object->attribute( 'contentclass_id' ) === $groupClassId;
    }

    public function attributeDatatype( $classIdentifier, $attributeIdentifier )
    {
        $class = eZContentClass::fetchByIdentifier( (string) $classIdentifier );
        if ( !$class instanceof eZContentClass )
            return null;
        $map = $class->dataMap();
        return isset( $map[$attributeIdentifier] ) ? $map[$attributeIdentifier]->attribute( 'data_type_string' ) : null;
    }

    public function classExists( $identifier )
    {
        return eZContentClass::fetchByIdentifier( (string) $identifier ) instanceof eZContentClass;
    }

    /** @var expWorkflowActionRegistry|null */
    protected $registry;

    protected function registry()
    {
        return $this->registry ?? ( $this->registry = expWorkflowActionRegistry::fromIni() );
    }

    public function actionNames()
    {
        return $this->registry()->names();
    }

    public function isJobAction( $actionName )
    {
        try
        {
            $action = $this->registry()->get( $actionName );
        }
        catch ( RuntimeException $e )
        {
            return false; // a broken class is reported when the action runs, not as a job
        }
        return $action !== null && $action->isJob();
    }

    public function queueAvailable()
    {
        return class_exists( 'expQueue' ) && expQueue::installed();
    }

    public function validateAction( $actionName, array $params, array $definition, $place = null )
    {
        try
        {
            $action = $this->registry()->get( $actionName );
        }
        catch ( RuntimeException $e )
        {
            return 'unknown_action'; // listed, but its class is missing or not an action: not publishable
        }
        if ( $action === null )
            return null;
        return is_array( $place ) && method_exists( $action, 'validateAt' ) ? $action->validateAt( $params, $definition, $place ) : $action->validate( $params, $definition );
    }

    public function stateExists( $groupIdentifier, $stateIdentifier = null )
    {
        $group = eZContentObjectStateGroup::fetchByIdentifier( (string) $groupIdentifier );
        if ( !$group )
            return false;
        return $stateIdentifier === null || (bool) eZContentObjectState::fetchByIdentifier( (string) $stateIdentifier, $group->attribute( 'id' ) );
    }

    public function hookNames()
    {
        return ( new expWorkflowDbHookSource() )->names(); // D:add-workflow-inbound-callbacks/1
    }

    public function contentLanguages()
    {
        $locales = array();
        foreach ( eZContentLanguage::fetchList() as $language ) // D:add-workflow-translation-join/2
        {
            $locales[] = (string) $language->attribute( 'locale' );
        }
        return $locales;
    }

    public function boundClasses( $definitionIdentifier )
    {
        $rows = eZDB::instance()->arrayQuery(
            "SELECT DISTINCT class_identifier FROM expwf_binding WHERE wf_identifier = '"
            . eZDB::instance()->escapeString( (string) $definitionIdentifier )
            . "' AND enabled = 1 AND class_identifier <> '' AND class_identifier <> '*' ORDER BY class_identifier" );
        $classes = array();
        foreach ( $rows as $row )
            $classes[] = $row['class_identifier'];
        return $classes;
    }
}
