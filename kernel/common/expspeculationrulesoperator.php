<?php
/**
 * File containing the expSpeculationRulesOperator class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The template operator speculation_rules: the <script type="speculationrules"> block of site.ini
 * [SpeculationSettings] for the current request (expSpeculationRules::html()), or nothing.
 *
 *   <head>
 *   ...
 *   {speculation_rules()}
 *   </head>
 *
 * It evaluates when the template runs, never when it is compiled, so the block follows the visitor (anonymous
 * only) and the siteaccess. Keep it outside a {cache-block} that is shared by anonymous and signed-in visitors.
 * The include design:page_head_speculation_rules.tpl holds the same call for designs that include it.
 *
 * Reference: doc/eng-us/features/6.0/speculation-rules.md.
 *
 * @since 6.0.15
 * @package kernel
 */
class expSpeculationRulesOperator
{
    /** @var string[] */
    public $Operators;

    public function __construct()
    {
        $this->Operators = array( 'speculation_rules' );
    }

    /**
     * @return string[]
     */
    function operatorList()
    {
        return $this->Operators;
    }

    /**
     * @return bool
     */
    function namedParameterPerOperator()
    {
        return true;
    }

    /**
     * @return array
     */
    function namedParameterList()
    {
        return array( 'speculation_rules' => array() );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters, $placement = false )
    {
        $operatorValue = expSpeculationRules::html();
    }
}
