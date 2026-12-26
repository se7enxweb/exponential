{* Library tag sticky_cta_bar (content.ini [sticky_cta_bar]). A bar with a call to action that stays at the bottom or top of the screen while the reader scrolls, until closed.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-sticky-cta-bar exp-cm exp-cm--block exp-tag-sticky-cta-bar--{$customtag.attr.position} exp-cm--{$customtag.attr.position} exp-tag-sticky-cta-bar--{$customtag.attr.color} exp-cm--{$customtag.attr.color} exp-cm--dismissible" data-exp-tag="sticky_cta_bar" role="note">
<button type="button" class="exp-cm__dismiss" data-exp-dismiss aria-label="{'Close'|i18n( 'design/standard/content/datatype/customtag' )}" hidden><span aria-hidden="true">&times;</span></button>
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Learn more'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
