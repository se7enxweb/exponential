<?php /* #?ini charset="utf-8"?

# The Workflow tab of the content full view (D:add-workflow-admin-ui/7). The header template draws the tab only for
# users with expworkflow/transition or expworkflow/start.
[WindowControlsSettings]
AdditionalTabs[]=expworkflow

[AdditionalTab_expworkflow]
NavigationPartName=ezcontentnavigationpart
Title=Workflow
Description=Where the versions of this content are in their workflow
TranslationContext=extension/expworkflow/editor
HeaderTemplate=expworkflow_header.tpl
Template=expworkflow.tpl

*/ ?>
