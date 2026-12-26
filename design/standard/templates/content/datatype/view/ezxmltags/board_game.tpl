{* Library tag board_game (content.ini [board_game], data family): A board or card game with players, playing time, age, designer and publisher.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/board_game.md). Override per design. *}
<article class="exp-tag exp-tag-board-game exp-tag-data exp-tag-data--record" data-exp-tag="board_game"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.players|ne( '' ), $customtag.attr.minutes|ne( '' ), $customtag.attr.age|ne( '' ), $customtag.attr.designer|ne( '' ), $customtag.attr.publisher|ne( '' ), $customtag.attr.year|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.players|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--players"><dt>{'Players'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.players}</dd></div>{/if}
{if $customtag.attr.minutes|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--minutes"><dt>{'Playing time'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.minutes} {'min'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.age|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--age"><dt>{'Age from'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.age}</dd></div>{/if}
{if $customtag.attr.designer|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--designer"><dt>{'Designer'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.designer}</dd></div>{/if}
{if $customtag.attr.publisher|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--publisher"><dt>{'Publisher'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.publisher}</dd></div>{/if}
{if $customtag.attr.year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--year"><dt>{'Year'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
