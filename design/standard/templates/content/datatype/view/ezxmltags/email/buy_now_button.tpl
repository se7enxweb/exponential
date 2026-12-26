{* Library tag buy_now_button (content.ini [buy_now_button]) in e-mail (static: no script, no form, no button). A button that puts a product of the shop in the basket and opens the basket to check out.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-buy-now-button exp-cm exp-cm--block" data-exp-tag="buy_now_button">
{if $customtag.attr.quantity|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.quantity|ne( '' )}<div class="exp-cm__fact"><dt>{'Quantity'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.quantity}</dd></div>{/if}</dl>{/if}
<p class="exp-cm__lead">{'Order this product in our shop.'|i18n( 'design/standard/content/datatype/customtag' )}</p>
</div>
