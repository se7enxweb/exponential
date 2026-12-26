{* Library tag support_contact (content.ini [support_contact]). How to reach customer service: phone, e-mail, opening hours and a contact page.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-support-contact exp-cm exp-cm--block" data-exp-tag="support_contact"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-support-contact__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.phone|ne( '' ), $customtag.attr.email|ne( '' ), $customtag.attr.hours|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.phone|ne( '' )}<div class="exp-cm__fact"><dt>{'Phone number'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="tel:{$customtag.attr.phone}">{$customtag.attr.phone}</a></dd></div>{/if}{if $customtag.attr.email|ne( '' )}<div class="exp-cm__fact"><dt>{'E-mail address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="mailto:{$customtag.attr.email}">{$customtag.attr.email}</a></dd></div>{/if}{if $customtag.attr.hours|ne( '' )}<div class="exp-cm__fact"><dt>{'Opening hours'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.hours|nl2br}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Contact us'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.jsonld}{$customtag.assets}
