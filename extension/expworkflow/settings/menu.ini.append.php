<?php /* #?ini charset="utf-8"?

# Copyright CJW Network and Exponential Foundation. All rights reserved.

# Setup > Workflow: the designer's list and the publishing overview, both behind expworkflow/design. D:add-workflow-admin-ui/10
[Leftmenu_setup]
Links[expworkflow_list]=expworkflow/list
LinkNames[expworkflow_list]=Editorial workflows
PolicyList_expworkflow_list[]=expworkflow/design
LinkIcons[expworkflow_list]=diagram-3
LinkDescriptions[expworkflow_list]=Design the stages and transitions of editorial workflows.
Links[expworkflow_overview]=expworkflow/overview
LinkNames[expworkflow_overview]=Publishing overview
PolicyList_expworkflow_overview[]=expworkflow/design
LinkIcons[expworkflow_overview]=eye
LinkDescriptions[expworkflow_overview]=Where contents stand in their workflows.
Links[expworkflow_dashboard]=expworkflow/dashboard
LinkNames[expworkflow_dashboard]=Editorial dashboard
PolicyList_expworkflow_dashboard[]=expworkflow/dashboard
LinkIcons[expworkflow_dashboard]=journal-check
LinkDescriptions[expworkflow_dashboard]=Contents awaiting review and the stages of their workflows.
Links[expworkflow_hooks]=expworkflow/hooks
LinkNames[expworkflow_hooks]=Webhooks
PolicyList_expworkflow_hooks[]=expworkflow/hooks
LinkIcons[expworkflow_hooks]=link-45deg
LinkDescriptions[expworkflow_hooks]=Notify other systems when a workflow event fires.
GroupLinks_workflow[]=expworkflow_list
GroupLinks_workflow[]=expworkflow_overview
GroupLinks_workflow[]=expworkflow_dashboard
GroupLinks_workflow[]=expworkflow_hooks

*/ ?>
