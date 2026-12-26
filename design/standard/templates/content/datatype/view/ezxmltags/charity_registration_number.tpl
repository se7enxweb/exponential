{* Library tag charity_registration_number (content.ini [charity_registration_number]). The registration number of a charity and the register it is listed in.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-charity-registration-number exp-cm exp-cm--block" data-exp-tag="charity_registration_number" role="note">
{if or( $customtag.attr.registration|ne( '' ), $customtag.attr.register|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.registration|ne( '' )}<div class="exp-cm__fact"><dt>{'Registration number'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.registration}</dd></div>{/if}{if $customtag.attr.register|ne( '' )}<div class="exp-cm__fact"><dt>{'Register'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.register}</dd></div>{/if}</dl>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
