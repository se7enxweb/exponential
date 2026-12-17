{* The marks of one field in a class's admin preview: the templates of content.ini [AdminPreviewSettings] AttributeTemplates[],
   included with the field as $attribute and the node as $node, as node/view/admin_preview.tpl does for every field.
   Input: $attribute, $node. *}
{if ezini_hasvariable( 'AdminPreviewSettings', 'AttributeTemplates', 'content.ini' )}{foreach ezini( 'AdminPreviewSettings', 'AttributeTemplates', 'content.ini' ) as $exp_mark_template}{include uri=concat( 'design:', $exp_mark_template ) attribute=$attribute node=$node}{/foreach}{/if}
