<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * One binding rule: which definition applies to which content. The qualifiers class, subtree, section and
 * language are optional except the class, which is '*' for any. Plain value object; storage comes later.
 * D:add-workflow-definitions/5
 */
class expWorkflowBinding
{
    const ANY_CLASS = '*';

    /** The operations a rule can gate. D:add-workflow-content-change-gates/3 */
    // register: account approval, D:add-workflow-registration-approval/2
    const OPERATIONS = array( 'publish', 'delete', 'move', 'hide', 'removelocation', 'register' );

    const DEFAULT_OPERATION = 'publish';

    /** @var int Creation order: a lower id is an older rule. */
    public $id;

    /** @var string Identifier of the definition this rule names. */
    public $definition;

    /** @var string Class identifier or '*'. */
    public $class;

    /** @var string Subtree path string such as '/1/2/55/', empty for none. */
    public $subtree;

    /** @var int Section id, 0 for none. */
    public $section;

    /** @var string Language code such as 'fre-FR', empty for none. */
    public $language;

    /** @var string One of OPERATIONS; an unknown value is kept so the save check can refuse it. */
    public $operation;

    /** @var string '<group>/<state>' of the object state this rule starts on; '' = the publish start. D:add-workflow-object-state-trigger/2 */
    public $startState;

    /** @var int */
    public $priority;

    /** @var bool */
    public $enabled;

    /**
     * @param array $values Keys: id, definition, class, subtree, section, language, operation, start_state, priority, enabled.
     */
    public function __construct( array $values )
    {
        $this->id = (int) ( $values['id'] ?? 0 );
        $this->definition = (string) ( $values['definition'] ?? '' );
        $this->class = (string) ( $values['class'] ?? self::ANY_CLASS );
        $this->subtree = self::normalizeSubtree( (string) ( $values['subtree'] ?? '' ) );
        $this->section = (int) ( $values['section'] ?? 0 );
        $this->language = (string) ( $values['language'] ?? '' );
        $operation = (string) ( $values['operation'] ?? '' );
        $this->operation = $operation === '' ? self::DEFAULT_OPERATION : $operation;
        $this->startState = trim( (string) ( $values['start_state'] ?? '' ) );
        $this->priority = (int) ( $values['priority'] ?? 0 );
        $this->enabled = (bool) ( $values['enabled'] ?? true );
    }

    /**
     * '/1/2/55' and '1/2/55/' both become '/1/2/55/', so the prefix test cannot match '/1/2/5' to '/1/2/55/'.
     */
    public static function normalizeSubtree( $path )
    {
        $path = trim( (string) $path, '/' );
        return $path === '' ? '' : '/' . $path . '/';
    }

    /**
     * Number of path elements of the subtree; 0 without one.
     */
    public function subtreeDepth()
    {
        return $this->subtree === '' ? 0 : substr_count( $this->subtree, '/' ) - 1;
    }

    /**
     * Splits '<group>/<state>' into its two identifiers; null for anything else (the trailing newline
     * included, hence \z). D:add-workflow-object-state-trigger/2
     *
     * @return array|null array( 'group' => string, 'state' => string )
     */
    public static function parseStartState( $value )
    {
        if ( !is_string( $value ) || !preg_match( '/^([A-Za-z0-9_-]{1,45})\/([A-Za-z0-9_-]{1,45})\z/', $value, $m ) )
        {
            return null;
        }
        return array( 'group' => $m[1], 'state' => $m[2] );
    }

    public function isStateRule()
    {
        return $this->startState !== '';
    }

    public function hasValidOperation()
    {
        return in_array( $this->operation, self::OPERATIONS, true );
    }

    public function hasClass()
    {
        return $this->class !== self::ANY_CLASS;
    }

    public function hasSubtree()
    {
        return $this->subtree !== '';
    }
}
