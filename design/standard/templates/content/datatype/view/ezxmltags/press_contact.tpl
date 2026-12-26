{* Library tag press_contact (content.ini [press_contact]). The contact for journalists: name, phone and e-mail.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-press-contact exp-cm exp-cm--block" data-exp-tag="press_contact" role="note"{if $customtag.attr.name|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-press-contact__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.job_title|ne( '' )}<p class="exp-cm__attribution">{if $customtag.attr.job_title|ne( '' )}<span class="exp-cm__author">{$customtag.attr.job_title}</span>{/if}</p>{/if}
{if or( $customtag.attr.phone|ne( '' ), $customtag.attr.email|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.phone|ne( '' )}<div class="exp-cm__fact"><dt>{'Phone number'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="tel:{$customtag.attr.phone}">{$customtag.attr.phone}</a></dd></div>{/if}{if $customtag.attr.email|ne( '' )}<div class="exp-cm__fact"><dt>{'E-mail address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="mailto:{$customtag.attr.email}">{$customtag.attr.email}</a></dd></div>{/if}</dl>{/if}
</aside>{$customtag.assets}
