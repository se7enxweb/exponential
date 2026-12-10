{* Copyright CJW Network and Exponential Foundation. All rights reserved. D:add-workflow-integrations/2
   The mail of a workflow notify item (the kernel fetches view/<type>/participant.tpl for the standard role). Variables: collaboration_item. *}
{set-block scope=root variable=subject}{'[%sitename] Workflow: %message'|i18n( 'extension/expworkflow',, hash( '%sitename', ezini( 'SiteSettings', 'SiteURL' ), '%message', $collaboration_item.data_text3|explode( "\n" )|extract_left( 1 )|implode( '' ) ) )}{/set-block}
{$collaboration_item.data_text3}

http://{ezini( 'SiteSettings', 'SiteURL' )}{concat( 'collaboration/item/full/', $collaboration_item.id )|ezurl( no )}

{'If you do not want to receive these notifications, change your settings at:'|i18n( 'design/standard/notification' )}
http://{ezini( 'SiteSettings', 'SiteURL' )}{'notification/settings/'|ezurl( no )}
