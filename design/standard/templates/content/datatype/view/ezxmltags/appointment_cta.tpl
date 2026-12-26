{* Library tag appointment_cta (content.ini [appointment_cta]). An invitation to book a meeting or consultation, with its length and a booking link.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-appointment-cta exp-cm exp-cm--block" data-exp-tag="appointment_cta"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-appointment-cta__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-appointment-cta__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $customtag.attr.duration|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.duration|ne( '' )}<div class="exp-cm__fact"><dt>{'Duration'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.duration}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Book an appointment'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
