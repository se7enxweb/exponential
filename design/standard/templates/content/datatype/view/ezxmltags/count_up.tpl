{* Library tag count_up (content.ini [count_up], data family): A figure that counts up from zero when it comes into view, then stays as the final value.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/count_up.md). Override per design. *}
<figure class="exp-tag exp-tag-count-up exp-tag-data exp-tag-data--card" data-exp-tag="count_up" data-exp-duration="{$customtag.attr.duration}">
<span class="exp-tag-data__figure">{$customtag.attr.prefix}<span class="exp-tag-count-up__number" data-exp-value="{$customtag.attr.value}">{$customtag.attr.value}</span>{$customtag.attr.suffix}</span><figcaption class="exp-tag-data__caption">{$customtag.attr.label}</figcaption>
</figure>{$customtag.assets}
