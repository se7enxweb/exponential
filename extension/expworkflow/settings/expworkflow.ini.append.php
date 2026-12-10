<?php /* #?ini charset="utf-8"?

# Copyright CJW Network and Exponential Foundation. All rights reserved.

# expworkflow: the workflow designer of Exponential. Override in settings/override/expworkflow.ini.append.php
# (or a siteaccess); never edit this file on a site.

[Runtime]
# The user object states are set as, for every transition (D:add-workflow-runtime/5). 14 is the administrator of a
# clean installation; install-gate --check reports a missing user.
SystemUserID=14
# Seconds between two looks of a watcher at its running action job (D:add-workflow-jobs-and-timers/4).
WatchInterval=30
# Rows the cron sweep handles per run (D:add-workflow-jobs-and-timers/9).
CronSweepLimit=200
# Seconds an overdue row or a waiting stage is left to its live job before the sweep steps in.
SweepGrace=300
# Failed sweep attempts per timer row or wait job before the sweep gives up and notes it in the history; 0 never
# gives up (D:fix-workflow-runtime-robustness/10).
SweepMaxAttempts=5

[PublishGate]
# Pages in preparation: a hidden node whose object has the remote id prefix expai-page- (set by expai). Both
# settings must be enabled, content_hide must be an operation (workflow.ini [OperationSettings], set by this
# extension) and the gate must be in the content/hide/before workflow (install-gate), or nothing passes.
# A page counts only with the site data row expai writes with it (expai-page-prepared-<object id>).
# enabled: a publication whose every location lies below such a page (or is the page itself) passes the gate.
PassHiddenPreparation=enabled
# enabled: showing such a page (content/hide, trigger pre_hide) waits for the workflow bound to the page.
ReviewRelease=enabled

[Overview]
# Seconds after which a content stuck in a stage is flagged in the publishing overview. D:add-workflow-admin-ui/10
WatcherWarnAfter=3600

[Editor]
# How many versions the editor's Versions section lists, newest first.
VersionListLimit=20

[ContentTab]
# How many ended (finished or cancelled) instances of an object the Workflow tab lists, the one that ended last first.
EndedInstanceLimit=10
# Most reviewer candidates the tab lists by name as checkboxes; a larger group gets the field for user ids.
ReviewerCandidateLimit=50

[SiteEvents]
# Events an extension reports with expWorkflowSiteEvents::emit() and a hook may subscribe to
# (D:add-newsletter-subscriber-webhooks/2). A name needs a dot and lower-case letters, digits and "_".
# Scope names what the hook's scope value is (shown in the hook form); Sample is a JSON example for the test button.
# No bare "List[]" reset here: it would clear the names other extensions register (D:add-newsletter-subscriber-webhooks/2).
#List[]=newsletter.subscribed
#
#[SiteEvent_newsletter.subscribed]
#Label=Newsletter: subscribed
#Scope=list
#Sample={"list":{"id":1}}

[Actions]
# The action names a workflow definition may use. Validation accepts exactly these; the classes that run them
# come with a later milestone ([Action_<name>] Class=).
List[]
List[]=notify
List[]=hide
List[]=unhide
List[]=webhook
List[]=expai.draft
List[]=expai.translation.check
List[]=approval_mail
List[]=newsletter.send


[Action_notify]
Class=expWorkflowNotifyAction

[Action_approval_mail]
Class=expWorkflowApprovalMailAction

[Action_hide]
Class=expWorkflowHideAction

[Action_unhide]
Class=expWorkflowUnhideAction

[Action_webhook]
Class=expWorkflowWebhookAction

[Action_newsletter.send]
Class=expWorkflowNewsletterSendAction

[Action_expai.draft]
Class=expWorkflowExpAiDraftAction

[Action_expai.translation.check]
Class=expWorkflowTranslationCheckAction

[Webhook]
# Secrets[<ref>]=<value> belongs in the secrets override, never here; env:<VARIABLE> reads the environment.
Secrets[]
# env:<VARIABLE> resolves only for names starting with this prefix; empty switches env: off. D:fix-workflow-security-hardening/1
SecretEnvPrefix=EXPWF_
Timeout=10
AllowLoopbackHttp=disabled
PrivateHosts[]
KeepDeliveryDays=30

[MailApproval]
# Reference into [Webhook] Secrets[] or env:<NAME>, at least 32 bytes, not the callback key. D:add-workflow-mail-approval-links/11
LinkKeyRef=
# Absolute site URL used in mail links; empty means no mail is sent.
BaseURL=
# Hours a link stays valid, 1 to 720 (larger values are clamped).
LinkLifetime=72
# Requests per minute and client before the link page answers with a refusal.
MaxRequestsPerMinute=20

[Callback]
# The endpoint answers 404 while this is not enabled; enable it per installation in an override. D:add-workflow-inbound-callbacks/12
Enabled=disabled
# A reference into [Webhook] Secrets[] or env:; the value lives in the secrets override, at least 32 bytes, not a hook secret.
TokenKeyRef=
# Scheme and host the external system calls, e.g. https://admin.example.com; empty means no callback is offered.
BaseURL=
# Seconds the signed timestamp of a request may differ from the server clock.
ClockSkew=300
# Largest request body in bytes; a larger body is refused.
MaxBodyBytes=16384
# Requests per minute and client address before the endpoint answers 429.
MaxRequestsPerMinute=30
# Refused requests per instance before further requests for it answer 429.
MaxFailuresPerInstance=10
# One refused request in this many also deletes up to 50 idle failure counters (cron deletes the rest); 0 = cron only.
# The cron siteaccess must use the same VarDir as the endpoint, or its part finds no counters. D:add-workflow-inbound-callbacks/6
FailurePruneOneIn=500

[Outward]
# Every outward delivery (webhooks, later mail and channel posts) passes the gate; off means nothing leaves the site.
# Enable it in a siteaccess or override file. Read in the worker, so switching it off stops queued jobs.
# D:add-workflow-outward-action-safeguards/3
Delivery=disabled
# Basenames of CLI scripts whose publishes count as bulk and deliver nothing. D:add-workflow-outward-action-safeguards/6
BulkScripts[]
BulkScripts[]=ezpm.php

[ReplaceableExtensions]
# Extensions[<directory>]=<replacement>: shown in the overview while the extension or one of its event types is
# present. import:<source> is an importer (--from=<source>), feature:<name> a feature of this extension.
# D:add-workflow-webhooks-and-importers/15
Extensions[]
Extensions[ezapprove2]=import:ezapprove2
Extensions[oweditorial]=import:oweditorial
Extensions[xrowworkflow]=import:xrowworkflow
Extensions[hideuntildate]=import:xrowworkflow
Extensions[ezapprovetanta]=feature:notify
Extensions[ocwebhookserver]=feature:hooks
Extensions[oceditorialstuff]=feature:dashboard

*/ ?>
