<?php /* #?ini charset="utf-8"?

# Copyright CJW Network and Exponential Foundation. All rights reserved.

# expworkflow: the job types of the workflow runtime (D:add-workflow-jobs-and-timers/10).

[JobType_expworkflow.action]
Handler=expWorkflowActionHandler
Class=editorial
Description=Runs one workflow action (notify, hide, AI draft ...) in a worker

[JobType_expworkflow.watch]
Handler=expWorkflowWatchHandler
Class=editorial
Description=Waits for the result of a workflow's job action and fires its done or failed transition

[JobType_expworkflow.timer]
Handler=expWorkflowTimerHandler
Class=editorial
Description=Fires a workflow's timer transition or reminder when it is due

[JobType_expworkflow.check]
Handler=expWorkflowCheckHandler
Class=editorial
Description=Fires a workflow's state transition when the object holds the state (D:add-workflow-object-state-trigger/3)

[JobType_expworkflow.join]
Handler=expWorkflowJoinHandler
Class=editorial
Description=Fires the join transition of a waiting source when every language of its translation round is finished (D:add-workflow-translation-join/5)

[JobType_expworkflow.webhook]
Handler=expWorkflowWebhookHandler
Class=editorial
Description=Delivers a workflow event to a webhook (signed POST, retried with backoff)
MaxAttempts=6
RetryBase=60
MaxBackoff=3600
Timeout=30

*/ ?>
