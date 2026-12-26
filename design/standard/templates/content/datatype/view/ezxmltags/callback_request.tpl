{* Library tag callback_request (content.ini [callback_request]). An invitation to ask for a call back, with the hotline and a link to the request form.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-callback-request exp-cm exp-cm--block" data-exp-tag="callback_request"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-callback-request__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-callback-request__text">{$customtag.attr.text|nl2br}</p>{/if}
{if or( $customtag.attr.phone|ne( '' ), $customtag.attr.hours|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.phone|ne( '' )}<div class="exp-cm__fact"><dt>{'Phone number'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="tel:{$customtag.attr.phone}">{$customtag.attr.phone}</a></dd></div>{/if}{if $customtag.attr.hours|ne( '' )}<div class="exp-cm__fact"><dt>{'Opening hours'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.hours|nl2br}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Request a call back'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
