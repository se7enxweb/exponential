<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Resolves action names to expWorkflowAction objects from [Actions] List[] and [Action_<name>] Class=.
 * An extension adds an action by ini alone. D:add-workflow-jobs-and-timers/1
 */
class expWorkflowActionRegistry
{
    /** @var string[] */
    protected $names;

    /** @var array name => class */
    protected $classes;

    /**
     * @param string[] $names
     * @param array $classes name => class name
     */
    public function __construct( array $names, array $classes )
    {
        $this->names = array_values( array_unique( $names ) );
        $this->classes = $classes;
    }

    /**
     * Reads expworkflow.ini; needs the kernel.
     *
     * @return expWorkflowActionRegistry
     */
    public static function fromIni()
    {
        $ini = eZINI::instance( 'expworkflow.ini' );
        $names = $ini->hasVariable( 'Actions', 'List' ) ? array_values( array_filter( (array) $ini->variable( 'Actions', 'List' ), 'strlen' ) ) : array();
        $classes = array();
        foreach ( $names as $name )
        {
            $group = 'Action_' . $name;
            if ( $ini->hasVariable( $group, 'Class' ) && $ini->variable( $group, 'Class' ) !== '' )
                $classes[$name] = $ini->variable( $group, 'Class' );
        }
        return new self( $names, $classes );
    }

    /**
     * @return string[]
     */
    public function names()
    {
        return $this->names;
    }

    /**
     * @param string $name
     * @return bool True when the name has a Class= entry.
     */
    public function hasClass( $name )
    {
        return isset( $this->classes[$name] ) && $this->classes[$name] !== '';
    }

    /**
     * @param string $name
     * @return expWorkflowAction|null Null for an unlisted name or one without Class=.
     * @throws RuntimeException When the class is missing, does not implement expWorkflowAction, or is outward without expWorkflowOutwardAction.
     */
    public function get( $name )
    {
        if ( !in_array( $name, $this->names, true ) || !$this->hasClass( $name ) )
            return null;
        $class = $this->classes[$name];
        if ( !class_exists( $class ) )
            throw new RuntimeException( "Action '$name': class $class does not exist" );
        if ( !is_subclass_of( $class, 'expWorkflowAction' ) )
            throw new RuntimeException( "Action '$name': class $class does not implement expWorkflowAction" );
        $action = new $class();
        if ( $action->isOutward() && !( $action instanceof expWorkflowOutwardAction ) )
            throw new RuntimeException( "Action '$name': class $class is outward but does not implement expWorkflowOutwardAction" );
        return $action;
    }
}
