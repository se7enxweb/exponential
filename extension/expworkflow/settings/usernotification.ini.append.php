<?php /* #?ini charset="utf-8"?

# Copyright CJW Network and Exponential Foundation. All rights reserved.

# expworkflow: the notification types and the outward guard. D:add-notification-channels/14
# No `email` by default: the collaboration mail of a task already goes out; add it when that mail is off.

[Types]
List[]=workflow.task_waiting
List[]=workflow.registration_waiting
List[]=workflow.timer_expired
List[]=workflow.request_refused
List[]=workflow.submitted

[Type_workflow.task_waiting]
Class=expWorkflowTaskWaitingType
MailCategory=collaboration

[Type_workflow.registration_waiting]
Class=expWorkflowRegistrationWaitingType
MailCategory=collaboration

[Type_workflow.timer_expired]
Class=expWorkflowTimerExpiredType
MailCategory=collaboration

[Type_workflow.request_refused]
Class=expWorkflowRequestRefusedType
MailCategory=collaboration

[Type_workflow.submitted]
Class=expWorkflowSubmittedType

[Subscriptions]
Channels[workflow.task_waiting]=system;browser
Channels[workflow.registration_waiting]=system;browser
Channels[workflow.timer_expired]=system;browser
Channels[workflow.request_refused]=system;browser
# Browser only: a stored unlisted row the next admin page shows once. D:fix-workflow-browser-findings/5
Channels[workflow.submitted]=browser

[Outward]
Guards[expworkflow]=expWorkflowNotifications::outwardAllowed

*/ ?>
