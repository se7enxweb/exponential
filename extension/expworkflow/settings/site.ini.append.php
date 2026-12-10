<?php /* #?ini charset="utf-8"?

# Copyright CJW Network and Exponential Foundation. All rights reserved.

# Notices states assigned by hand that differ from the stage of a running workflow. D:add-workflow-runtime/11
[Event]
Listeners[]=content/state/assign@expWorkflowDriftListener::onStateAssign
# Queues the object check: state starts and state transitions. D:add-workflow-object-state-trigger/3
Listeners[]=content/state/assign@expWorkflowStateTriggerListener::onStateAssign
# Queues an instance check after a version is stored: condition transitions. D:add-workflow-condition-transitions/5
Listeners[]=content/cache/version@expWorkflowConditionSaveListener::onVersionStored

# The page acts only on a signed link; nothing is shown without one. D:add-workflow-mail-approval-links/11
[SiteAccessSettings]
AnonymousAccessList[]=expworkflow/approve
# The signed request stands in for the sign-in; the view answers 404 while [Callback] Enabled is not enabled. D:add-workflow-inbound-callbacks/12
AnonymousAccessList[]=expworkflow/callback
[RoleSettings]
PolicyOmitList[]=expworkflow/approve
# Same entry for the policy check; the view answers 404 while [Callback] Enabled is not enabled. D:add-workflow-inbound-callbacks/12
PolicyOmitList[]=expworkflow/callback
# The link stands in for the sign-in: an account gate of a session in the same browser must not hide it. D:add-workflow-mail-approval-links/11
[PasskeySettings]
ExemptViews[]=expworkflow/approve
[PasswordChangeRequiredSettings]
ExemptViews[]=expworkflow/approve

# The translations of the admin pages (translations/<locale>/translation.ts).
[RegionalSettings]
TranslationExtensions[]=expworkflow

*/ ?>
