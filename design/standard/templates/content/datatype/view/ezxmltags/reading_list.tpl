{* Library tag reading_list (content.ini [reading_list], data family): A curated list of further reading with a short introduction, such as books and articles on a topic.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/reading_list.md). Override per design. *}
<section class="exp-tag exp-tag-reading-list exp-tag-data exp-tag-data--record" data-exp-tag="reading_list"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.level|ne( '' )}<dl class="exp-tag-data__fields">
{if $customtag.attr.level|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--level"><dt>{'Level'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.level|eq( '' )}{'Any'|i18n( 'content/customtags' )}{/if}{if $customtag.value.level|eq( 'beginner' )}{'Beginner'|i18n( 'content/customtags' )}{/if}{if $customtag.value.level|eq( 'intermediate' )}{'Intermediate'|i18n( 'content/customtags' )}{/if}{if $customtag.value.level|eq( 'expert' )}{'Expert'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
