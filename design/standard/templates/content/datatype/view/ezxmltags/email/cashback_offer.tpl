{* Library tag cashback_offer (content.ini [cashback_offer]) in e-mail (static: no script, no form, no button). Money back after a purchase, with the amount, deadline and terms.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-cashback-offer exp-cm exp-cm--block" data-exp-tag="cashback_offer" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-cashback-offer__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.amount|ne( '' )}<p class="exp-cm__say">{'Get %1 back'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.amount, ' ', $customtag.attr.currency|upcase ) ) )}</p>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Claim your cashback'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>
