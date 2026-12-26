{* Library tag cancel_contract_button (content.ini [cancel_contract_button]). The button that leads to cancelling a contract online, as consumer law requires.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<p class="exp-tag exp-tag-cancel-contract-button exp-cm exp-cm--block" data-exp-tag="cancel_contract_button">
{if $customtag.attr.url|ne( '' )}<a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Cancel contracts here'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}
</p>{$customtag.assets}
