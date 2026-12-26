{* Library tag daily_specials (content.ini [daily_specials]). The dish or offer of the day of a restaurant or café.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-daily-specials exp-cm exp-cm--block" data-exp-tag="daily_specials" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-daily-specials__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $customtag.attr.date|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.date|ne( '' )}<div class="exp-cm__fact"><dt>{'Date'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
