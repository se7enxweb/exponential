{* Library tag quote_request (content.ini [quote_request]). An invitation to ask for a price quote, by form or by e-mail.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-quote-request exp-cm exp-cm--block" data-exp-tag="quote_request"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-quote-request__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-quote-request__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $customtag.attr.email|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.email|ne( '' )}<div class="exp-cm__fact"><dt>{'E-mail address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="mailto:{$customtag.attr.email}">{$customtag.attr.email}</a></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Request a quote'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
