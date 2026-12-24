<?php
/**
 * File containing the expUpgradeStepMemberEzjscoreCall class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The role Member's ezjscore/call is limited to the front end's server functions (expMemberEzjscoreCall): an
 * unlimited ezjscore/call policy of the role named Member is replaced, nothing else is touched. Not applicable
 * without a role Member.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepMemberEzjscoreCall extends expUpgradeScriptStep
{
    public function id()
    {
        return '6.0.15-member-ezjscore-call-function-list';
    }

    public function description()
    {
        return 'The role Member has ezjscore/call limited to the front end\'s server functions, not unlimited';
    }

    protected function changes( expUpgradeContext $context )
    {
        $role = self::role( expMemberEzjscoreCall::ROLE_NAME );
        if ( !$role )
        {
            $this->notApplicable = true;
            $this->reason = 'no role ' . expMemberEzjscoreCall::ROLE_NAME;
            return null;
        }
        return expMemberEzjscoreCall::describe( expMemberEzjscoreCall::plan( expMemberEzjscoreCall::policiesOf( $role ) ) );
    }

    protected function write( expUpgradeContext $context )
    {
        $role = self::role( expMemberEzjscoreCall::ROLE_NAME );
        return expMemberEzjscoreCall::apply( $role, expMemberEzjscoreCall::plan( expMemberEzjscoreCall::policiesOf( $role ) ) );
    }
}
