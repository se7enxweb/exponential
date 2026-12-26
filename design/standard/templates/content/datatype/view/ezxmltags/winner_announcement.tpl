{* Library tag winner_announcement (content.ini [winner_announcement]). The announcement of the winners of a giveaway, with the date.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-winner-announcement exp-cm exp-cm--block" data-exp-tag="winner_announcement"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-winner-announcement__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.date|ne( '' ), $customtag.attr.prize|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.date|ne( '' )}<div class="exp-cm__fact"><dt>{'Date'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}{if $customtag.attr.prize|ne( '' )}<div class="exp-cm__fact"><dt>{'Prize'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.prize}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
