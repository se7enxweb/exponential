{* Library tag timeline_entry (content.ini [timeline_entry], data family): One dated event of a timeline with a title; the date may be a year, a day or a span.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/timeline_entry.md). Override per design. *}
<div class="exp-tag exp-tag-timeline-entry exp-tag-data exp-tag-data--entry" data-exp-tag="timeline_entry">
<p class="exp-tag-data__when">{if $customtag.attr.date|ne( '' )}<time datetime="{$customtag.attr.date}">{$customtag.attr.when}</time>{else}{$customtag.attr.when}{/if}</p>
<p class="exp-tag-data__title">{$customtag.attr.title}</p>
<div class="exp-tag-data__body">{$content}</div>
</div>{$customtag.assets}
