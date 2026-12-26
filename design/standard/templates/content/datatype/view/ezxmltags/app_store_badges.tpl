{* Library tag app_store_badges (content.ini [app_store_badges]). A promotion for the mobile app with links to the App Store and Google Play, without store badges loaded from elsewhere.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-app-store-badges exp-cm exp-cm--block" data-exp-tag="app_store_badges"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-app-store-badges__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-app-store-badges__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if or( $customtag.attr.app_store_url|ne( '' ), $customtag.attr.play_store_url|ne( '' ) )}<p class="exp-cm__links">{if $customtag.attr.app_store_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.app_store_url}">{'Download on the App Store'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}{if $customtag.attr.play_store_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.play_store_url}">{'Get it on Google Play'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</section>{$customtag.assets}
