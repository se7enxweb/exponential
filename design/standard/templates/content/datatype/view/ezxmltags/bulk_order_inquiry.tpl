{* Library tag bulk_order_inquiry (content.ini [bulk_order_inquiry]). An invitation to ask for prices of large quantities, from a minimum quantity.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-bulk-order-inquiry exp-cm exp-cm--block" data-exp-tag="bulk_order_inquiry"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-bulk-order-inquiry__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.quantity|ne( '' ), $customtag.attr.email|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.quantity|ne( '' )}<div class="exp-cm__fact"><dt>{'Quantity'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.quantity}</dd></div>{/if}{if $customtag.attr.email|ne( '' )}<div class="exp-cm__fact"><dt>{'E-mail address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="mailto:{$customtag.attr.email}">{$customtag.attr.email}</a></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Ask for a quote'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
