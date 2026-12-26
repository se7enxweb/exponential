{* Library tag versus_stat (content.ini [versus_stat], data family): Compares two figures side by side, such as this year against last year or one option against another.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/versus_stat.md). Override per design. *}
<figure class="exp-tag exp-tag-versus-stat exp-tag-data exp-tag-data--card" data-exp-tag="versus_stat"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<dl class="exp-tag-data__grid"><div><dt class="exp-tag-data__caption">{$customtag.attr.a_label}</dt><dd class="exp-tag-data__figure">{$customtag.attr.a_value}</dd></div><div><dt class="exp-tag-data__caption">{$customtag.attr.b_label}</dt><dd class="exp-tag-data__figure">{$customtag.attr.b_value}</dd></div></dl>
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
