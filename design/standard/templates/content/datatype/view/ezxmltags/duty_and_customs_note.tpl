{* Library tag duty_and_customs_note (content.ini [duty_and_customs_note]). A note on import duties and taxes for orders shipped abroad.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-duty-and-customs-note exp-cm exp-cm--block" data-exp-tag="duty_and_customs_note" role="note">
{if $customtag.attr.region|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.region|ne( '' )}<div class="exp-cm__fact"><dt>{'Region'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.region}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
