{* Library tag buy_x_get_y (content.ini [buy_x_get_y]). A quantity offer such as buy two, get one free.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-buy-x-get-y exp-cm exp-cm--block" data-exp-tag="buy_x_get_y" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-buy-x-get-y__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if and( $customtag.attr.buy|ne( '' ), $customtag.attr.get|ne( '' ) )}<p class="exp-cm__say">{'Buy %1, get %2 free'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.buy, '%2', $customtag.attr.get ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Shop the offer'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
