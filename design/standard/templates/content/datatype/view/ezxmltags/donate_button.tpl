{* Library tag donate_button (content.ini [donate_button]). A button that leads to the donation page.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<p class="exp-tag exp-tag-donate-button exp-cm exp-cm--block" data-exp-tag="donate_button">
{if $customtag.attr.url|ne( '' )}<a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Donate'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}
</p>{$customtag.assets}
