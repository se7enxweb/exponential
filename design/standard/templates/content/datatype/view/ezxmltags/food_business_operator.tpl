{* Library tag food_business_operator (content.ini [food_business_operator]). The name and address of the business responsible for a food, as food labelling rules require.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-food-business-operator exp-cm exp-cm--block" data-exp-tag="food_business_operator">
{if or( $customtag.attr.operator|ne( '' ), $customtag.attr.address|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.operator|ne( '' )}<div class="exp-cm__fact"><dt>{'Responsible business'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.operator}</dd></div>{/if}{if $customtag.attr.address|ne( '' )}<div class="exp-cm__fact"><dt>{'Address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.address|nl2br}</dd></div>{/if}</dl>{/if}
</div>{$customtag.assets}
