{* Library tag waitlist_signup (content.ini [waitlist_signup]) in e-mail (static: no script, no form, no button). A form to join the waiting list for a product or service that is not available yet.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-waitlist-signup exp-cm exp-cm--block" data-exp-tag="waitlist_signup"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-waitlist-signup__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-waitlist-signup__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Join the waiting list'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>
