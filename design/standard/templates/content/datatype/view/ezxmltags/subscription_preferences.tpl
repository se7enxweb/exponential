{* Library tag subscription_preferences (content.ini [subscription_preferences]). A link in a newsletter to change the topics and frequency the reader receives.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<p class="exp-tag exp-tag-subscription-preferences exp-cm exp-cm--block" data-exp-tag="subscription_preferences">
{if $customtag.attr.url|ne( '' )}<a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Change your preferences'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}
</p>{$customtag.assets}
