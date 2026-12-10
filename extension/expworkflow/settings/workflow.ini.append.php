<?php /* #?ini charset="utf-8"?

# Copyright CJW Network and Exponential Foundation. All rights reserved.

# The publish gate event type. D:add-workflow-runtime/11
[EventSettings]
ExtensionDirectories[]=expworkflow
AvailableEventTypes[]=event_expworkflowgate

# The change gate for delete, move, hide and removelocation. D:add-workflow-content-change-gates/4
AvailableEventTypes[]=event_expworkflowchangegate

# The account gate for user/register and user/activation. D:add-workflow-registration-approval/3
AvailableEventTypes[]=event_expworkflowaccountgate

# The hide operation runs its pre_hide trigger, where the gate reviews the release of a page in preparation.
# Without a content/hide trigger the operation runs as before.
[OperationSettings]
AvailableOperationList[]=content_hide

*/ ?>
