<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The editor's data-conf: the definition to edit, bindings, roles, user groups, date attributes of the bound
 * classes, action names and labels, the next version number. build() is pure; forIdentifier() reads the kernel.
 * D:add-workflow-admin-ui/4
 */
class expWorkflowEditorConfig
{
    /** Datatypes whose text an action may read or write. */
    const TEXT_DATATYPES = array( 'ezstring', 'eztext', 'ezxmltext' );

    /**
     * The labels of the shipped actions, as their label() returns them: the catalogue the guard checks against the
     * translation files (context extension/expworkflow/action). An action of another extension adds its label to that
     * context in its own translation file. D:fix-workflow-browser-findings/8
     */
    const ACTION_LABELS = array( 'Notify', 'Hide', 'Unhide', 'Webhook', 'AI draft', 'Translation check', 'Approval mail', 'Send a newsletter' );

    /**
     * @param array[] $versions rows of listVersions() of one identifier (def_version, status)
     * @return int|null The version to edit: a draft newer than the published one, else the published one, else
     *                  the newest row; null without rows.
     */
    public static function chooseVersion( array $versions )
    {
        $published = 0;
        $newestDraft = 0;
        $newest = 0;
        foreach ( $versions as $v )
        {
            $n = (int) $v['def_version'];
            $newest = max( $newest, $n );
            if ( $v['status'] === 'published' )
                $published = max( $published, $n );
            elseif ( $v['status'] === 'draft' )
                $newestDraft = max( $newestDraft, $n );
        }
        if ( $newestDraft > $published )
            return $newestDraft;
        if ( $published > 0 )
            return $published;
        return $newest > 0 ? $newest : null;
    }

    /**
     * @param string $identifier
     * @param array[] $versions rows of listVersions() of the identifier
     * @param array|null $definition the decoded definition of the chosen version, null for a new one
     * @param expWorkflowBinding[] $rules the rules of the identifier
     * @param array[] $roles id, name
     * @param array[] $groups id, name
     * @param array $classAttributes class identifier => array of array( identifier, name, datatype )
     * @param array[] $actions name, label, outward, params (schema rows of expWorkflowActionParameters), job (all optional but name)
     * @param array[] $stateGroups identifier, name, states (state identifier => name) of the kernel's object state groups
     * @param string[] $hooks names of the webhooks
     * @param array[] $languages locale, name of the content languages
     * @param array $running definition version => number of running instances (keys may be numeric strings)
     * @param int|null $requested a version asked for; an existing one other than the default opens read-only
     * @param int $limit how many versions the list carries (newest first; the opened one is always in it)
     * @param array[] $classes identifier, name of the content classes (the binding form's choices)
     * @param array[] $sections id, name of the sections (the binding form's choices)
     * @return array
     */
    public static function build( $identifier, array $versions, $definition, array $rules, array $roles, array $groups, array $classAttributes, array $actions, array $stateGroups = array(), array $hooks = array(), array $languages = array(), array $running = array(), $requested = null, $limit = 20, array $classes = array(), array $sections = array() )
    {
        $max = 0;
        $published = 0;
        $list = array();
        $status = '';
        $default = self::chooseVersion( $versions );
        $chosen = $default;
        $readOnly = false;
        foreach ( $versions as $v )
        {
            if ( $requested !== null && (int) $v['def_version'] === (int) $requested )
            {
                $chosen = (int) $requested;
                $readOnly = $chosen !== $default;
            }
        }
        foreach ( $versions as $v )
        {
            $max = max( $max, (int) $v['def_version'] );
            if ( $v['status'] === 'published' )
                $published = max( $published, (int) $v['def_version'] );
            $list[] = array( 'version' => (int) $v['def_version'], 'status' => (string) $v['status'],
                             'modified' => (int) ( $v['modified'] ?? 0 ), 'creator' => (string) ( $v['creator_name'] ?? '' ) );
            if ( $chosen !== null && (int) $v['def_version'] === $chosen )
                $status = (string) $v['status'];
        }

        $bindings = array();
        $dates = array();
        $textAttributes = array();
        $bound = array();
        foreach ( $rules as $rule )
        {
            $bindings[] = array( 'id' => $rule->id, 'class' => $rule->class, 'subtree' => $rule->subtree, 'section' => $rule->section,
                                 'language' => $rule->language, 'priority' => $rule->priority, 'enabled' => $rule->enabled,
                                 'operation' => $rule->operation, 'start_state' => $rule->startState );
            if ( $rule->class === expWorkflowBinding::ANY_CLASS || isset( $dates[$rule->class] ) )
                continue;
            $dates[$rule->class] = array();
            $textAttributes[$rule->class] = array();
            $bound[$rule->class] = array();
            foreach ( $classAttributes[$rule->class] ?? array() as $attribute )
            {
                // Every attribute of a bound class, for the condition rows. D:add-workflow-condition-transitions/7
                $bound[$rule->class][] = array( 'identifier' => (string) $attribute['identifier'], 'name' => (string) $attribute['name'], 'datatype' => (string) $attribute['datatype'] );
                if ( in_array( $attribute['datatype'], self::TEXT_DATATYPES, true ) )
                    $textAttributes[$rule->class][] = array( 'identifier' => (string) $attribute['identifier'], 'name' => (string) $attribute['name'], 'datatype' => (string) $attribute['datatype'] );
                if ( in_array( $attribute['datatype'], array( 'ezdatetime', 'ezdate' ), true ) )
                    $dates[$rule->class][] = array( 'identifier' => (string) $attribute['identifier'], 'name' => (string) $attribute['name'],
                                                    'datatype' => (string) $attribute['datatype'] );
            }
        }

        usort( $list, static function ( $a, $b ) { return $b['version'] <=> $a['version']; } );
        $total = count( $list );
        if ( $total > max( 1, (int) $limit ) )
        {
            $kept = array_slice( $list, 0, max( 1, (int) $limit ) );
            foreach ( array_slice( $list, max( 1, (int) $limit ) ) as $row )
            {
                if ( $row['version'] === $chosen )
                    $kept[] = $row;
            }
            $list = $kept;
        }
        $counts = array();
        foreach ( $running as $version => $count )
        {
            if ( (int) $count > 0 )
                $counts[(string) (int) $version] = (int) $count;
        }

        if ( !is_array( $definition ) )
            $definition = array( 'identifier' => (string) $identifier, 'name' => '', 'start' => '', 'stages' => array(), 'transitions' => array() );

        // The group the stages occupy (named or wf_<identifier>); the trigger panel leaves it out. D:add-workflow-object-state-trigger/10
        $ownGroup = $identifier === '' && empty( $definition['identifier'] ) ? '' : expWorkflowStateSync::groupIdentifier( new expWorkflowDefinition( $definition + array( 'identifier' => (string) $identifier ) ) );

        return array(
            'identifier' => (string) $identifier,
            'version' => $chosen === null ? 0 : $chosen,
            'status' => $status,
            'readOnly' => $readOnly,
            'nextVersion' => $max + 1,
            'versions' => $list,
            'versionsTotal' => $total,
            'published' => $published,
            'running' => (object) $counts,
            'definition' => $definition,
            'bindings' => $bindings,
            'roles' => array_values( $roles ),
            'groups' => array_values( $groups ),
            'dateAttributes' => $dates,
            'textAttributes' => $textAttributes,
            'classAttributes' => (object) $bound,
            'conditionTests' => array( 'tests' => expWorkflowCondition::TESTS, 'datatypes' => (object) expWorkflowCondition::DATATYPES, 'max' => expWorkflowCondition::MAX_TESTS ),
            'hooks' => array_values( array_map( 'strval', $hooks ) ),
            'languages' => array_values( $languages ),
            'classes' => array_values( array_map( static function ( $c ) { return array( 'identifier' => (string) $c['identifier'], 'name' => (string) ( $c['name'] ?? $c['identifier'] ) ); }, $classes ) ),
            'sections' => array_values( array_map( static function ( $c ) { return array( 'id' => (int) $c['id'], 'name' => (string) ( $c['name'] ?? $c['id'] ) ); }, $sections ) ),
            'actions' => array_map( static function ( $a ) { $a['outward'] = !empty( $a['outward'] ); $a['job'] = !empty( $a['job'] ); $a['params'] = array_values( (array) ( $a['params'] ?? array() ) ); return $a; }, array_values( $actions ) ),
            'stateGroups' => self::usableStateGroups( $stateGroups ),
            'ownStateGroup' => $ownGroup,
        );
    }

    /**
     * @param array[] $groups identifier, name, states
     * @return array[] The groups a workflow may use: the kernel reserves identifiers starting with "ez".
     */
    public static function usableStateGroups( array $groups )
    {
        $usable = array();
        foreach ( $groups as $group )
        {
            if ( !is_array( $group ) || !isset( $group['identifier'] ) || strncmp( (string) $group['identifier'], 'ez', 2 ) === 0 )
                continue;
            $usable[] = $group;
        }
        return $usable;
    }

    /**
     * Reads the kernel; an empty identifier gives an empty definition.
     *
     * @param string $identifier
     * @param int|null $requested the version to open (read-only unless it is the one the editor would pick)
     * @return array see build()
     */
    public static function forIdentifier( $identifier, $requested = null )
    {
        $store = new expWorkflowDefinitionStore();
        $versions = $identifier === '' ? array() : $store->listVersions( $identifier );
        $running = self::runningByVersion( $versions );
        $versions = self::withCreatorNames( $versions );
        $definition = null;
        $chosen = self::chooseVersion( $versions );
        if ( $requested !== null && $store->fetch( $identifier, (int) $requested ) )
            $chosen = (int) $requested;
        if ( $chosen !== null )
        {
            $row = $store->fetch( $identifier, $chosen );
            $decoded = $row ? json_decode( (string) $row['body'], true ) : null;
            $definition = is_array( $decoded ) ? $decoded : null;
        }

        $rules = array();
        foreach ( ( new expWorkflowBindingStore() )->listRules() as $rule )
        {
            if ( $rule->definition === $identifier )
                $rules[] = $rule;
        }

        $roles = array();
        foreach ( eZRole::fetchList() as $role )
            $roles[] = array( 'id' => (int) $role->attribute( 'id' ), 'name' => (string) $role->attribute( 'name' ) );

        $groups = array();
        $nodes = eZContentObjectTreeNode::subTreeByNodeID( array( 'ClassFilterType' => 'include', 'ClassFilterArray' => array( 'user_group' ), 'SortBy' => array( 'name', true ) ), (int) eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'UserRootNode' ) );
        foreach ( $nodes ?: array() as $node )
            $groups[] = array( 'id' => (int) $node->attribute( 'contentobject_id' ), 'name' => (string) $node->attribute( 'name' ) );

        $classAttributes = array();
        foreach ( $rules as $rule )
        {
            if ( $rule->class === expWorkflowBinding::ANY_CLASS || isset( $classAttributes[$rule->class] ) )
                continue;
            $classAttributes[$rule->class] = array();
            $class = eZContentClass::fetchByIdentifier( $rule->class );
            if ( !$class instanceof eZContentClass )
                continue;
            foreach ( $class->fetchAttributes() as $attribute )
                $classAttributes[$rule->class][] = array( 'identifier' => $attribute->attribute( 'identifier' ), 'name' => $attribute->attribute( 'name' ),
                                                          'datatype' => $attribute->attribute( 'data_type_string' ) );
        }

        $registry = expWorkflowActionRegistry::fromIni();
        $actions = array();
        foreach ( $registry->names() as $name )
        {
            try
            {
                $action = $registry->get( $name );
                $label = $action ? ezpI18n::tr( 'extension/expworkflow/action', $action->label() ) : $name;
                $outward = $action ? (bool) $action->isOutward() : false;
                $job = $action ? (bool) $action->isJob() : false;
                $params = $action instanceof expWorkflowActionParameters ? $action->parameterFields() : array();
            }
            catch ( RuntimeException $e )
            {
                $label = $name;
                $outward = false;
                $job = false;
                $params = array();
            }
            $actions[] = array( 'name' => $name, 'label' => $label, 'outward' => $outward, 'params' => $params, 'job' => $job );
        }

        $stateGroups = array();
        $kernelGroups = eZContentObjectStateGroup::fetchByOffset( false, false );
        foreach ( is_array( $kernelGroups ) ? $kernelGroups : array() as $group )
        {
            if ( !$group instanceof eZContentObjectStateGroup )
                continue;
            $translation = $group->attribute( 'current_translation' );
            $states = array();
            foreach ( $group->states() as $state )
            {
                $stateTranslation = $state->attribute( 'current_translation' );
                $states[(string) $state->attribute( 'identifier' )] = $stateTranslation ? (string) $stateTranslation->attribute( 'name' ) : (string) $state->attribute( 'identifier' );
            }
            $stateGroups[] = array( 'identifier' => (string) $group->attribute( 'identifier' ),
                                    'name' => $translation ? (string) $translation->attribute( 'name' ) : (string) $group->attribute( 'identifier' ),
                                    'states' => (object) $states );
        }

        $hooks = array();
        foreach ( expWorkflowHook::fetchAll() as $hook )
            $hooks[] = $hook->name;

        $languages = array();
        foreach ( eZContentLanguage::fetchList() as $language )
            $languages[] = array( 'locale' => (string) $language->attribute( 'locale' ), 'name' => (string) $language->attribute( 'name' ) );

        $classes = array();
        foreach ( eZContentClass::fetchList( eZContentClass::VERSION_STATUS_DEFINED, true ) as $class )
            $classes[] = array( 'identifier' => (string) $class->attribute( 'identifier' ), 'name' => (string) $class->attribute( 'name' ) );
        usort( $classes, static function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ); } );
        $sections = array();
        foreach ( eZSection::fetchList() as $section )
            $sections[] = array( 'id' => (int) $section->attribute( 'id' ), 'name' => (string) $section->attribute( 'name' ) );

        return self::build( $identifier, $versions, $definition, $rules, $roles, $groups, $classAttributes, $actions, $stateGroups, $hooks, $languages, $running, $requested,
            max( 1, (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Editor', 'VersionListLimit' ) ), $classes, $sections );
    }

    /**
     * @param array[] $versions rows of listVersions() (id, def_version)
     * @return array definition version => number of running instances
     */
    protected static function runningByVersion( array $versions )
    {
        $versionOf = array();
        foreach ( $versions as $row )
            $versionOf[(int) $row['id']] = (int) $row['def_version'];
        $counts = array();
        if ( !$versionOf )
            return $counts;
        foreach ( ( new expWorkflowDbInstanceRepository() )->runningForDefinitions( array_keys( $versionOf ) ) as $instance )
        {
            $version = $versionOf[(int) $instance->definitionId] ?? null;
            if ( $version !== null )
                $counts[$version] = ( $counts[$version] ?? 0 ) + 1;
        }
        return $counts;
    }

    /**
     * @param array[] $versions rows of listVersions() (creator_id)
     * @return array[] the rows with creator_name where the user is found
     */
    protected static function withCreatorNames( array $versions )
    {
        $names = array();
        foreach ( $versions as $i => $row )
        {
            $id = (int) ( $row['creator_id'] ?? 0 );
            if ( $id <= 0 )
                continue;
            if ( !isset( $names[$id] ) )
            {
                $object = eZContentObject::fetch( $id );
                $names[$id] = $object instanceof eZContentObject ? (string) $object->attribute( 'name' ) : '';
            }
            $versions[$i]['creator_name'] = $names[$id];
        }
        return $versions;
    }
}
