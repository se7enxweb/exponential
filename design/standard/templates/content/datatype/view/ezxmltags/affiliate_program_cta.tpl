{* Library tag affiliate_program_cta (content.ini [affiliate_program_cta]). An invitation to join the affiliate program with the commission and a link to apply.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-affiliate-program-cta exp-cm exp-cm--block" data-exp-tag="affiliate_program_cta"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-affiliate-program-cta__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-affiliate-program-cta__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $customtag.attr.commission|ne( '' )}<p class="exp-cm__say">{'%1 % commission'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.commission ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Become a partner'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
