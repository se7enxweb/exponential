{* Library tag press_quote (content.ini [press_quote]). A quote from a newspaper, magazine or review site, with source and link.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<figure class="exp-tag exp-tag-press-quote exp-cm exp-cm--block" data-exp-tag="press_quote">
{if $customtag.attr.quote|ne( '' )}<blockquote class="exp-cm__quote"><p>{$customtag.attr.quote|nl2br}</p></blockquote>{/if}
{if $customtag.attr.source|ne( '' )}<figcaption class="exp-cm__attribution">{if $customtag.attr.source|ne( '' )}<span class="exp-cm__author">{$customtag.attr.source}</span>{/if}</figcaption>{/if}
{if $customtag.attr.date|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.date|ne( '' )}<div class="exp-cm__fact"><dt>{'Date'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}</dl>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{'Read the article'|i18n( 'design/standard/content/datatype/customtag' )}</a></p>{/if}
</figure>{$customtag.assets}
