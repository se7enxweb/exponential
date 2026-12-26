{* Library tag order_cutoff_notice (content.ini [order_cutoff_notice]) in e-mail (static: no script, no form, no button). The last day to order for delivery before a holiday or date.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-order-cutoff-notice exp-cm exp-cm--block" data-exp-tag="order_cutoff_notice" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-order-cutoff-notice__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.date|ne( '' )}<p class="exp-cm__say">{'Order by %1 for delivery in time'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.value.date.timestamp|l10n( 'shortdate' ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>
