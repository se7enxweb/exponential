{* Library tag forward_to_friend (content.ini [forward_to_friend]). A link in a newsletter that lets the reader recommend it to someone else.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<p class="exp-tag exp-tag-forward-to-friend exp-cm exp-cm--block" data-exp-tag="forward_to_friend">
{if $customtag.attr.url|ne( '' )}<a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Forward to a friend'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}
</p>{$customtag.assets}
