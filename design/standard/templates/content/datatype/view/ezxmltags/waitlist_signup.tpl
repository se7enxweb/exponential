{* Library tag waitlist_signup (content.ini [waitlist_signup]). A form to join the waiting list for a product or service that is not available yet.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-waitlist-signup exp-cm exp-cm--block" data-exp-tag="waitlist_signup"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-waitlist-signup__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-waitlist-signup__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.list|ne( '' )}<form class="exp-cm__form" method="post" action={'newsletter/subscribe'|ezurl}><input type="hidden" name="Subscription_ListArray[]" value="{$customtag.attr.list}"><p class="exp-cm__field"><label for="{$customtag.id}-email">{'E-mail address'|i18n( 'design/standard/content/datatype/customtag' )}</label> <input id="{$customtag.id}-email" type="email" name="Subscription_Email" autocomplete="email" required></p><button type="submit" class="exp-cm__action" name="SubscribeButton" value="1">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Join the waiting list'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</button></form>{/if}
</section>{$customtag.assets}
