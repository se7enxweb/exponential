{* Library tag update_note (content.ini [update_note], data family): States that an article was updated after publication, when, and what was added or changed.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/update_note.md). Override per design. *}
<aside class="exp-tag exp-tag-update-note exp-tag-data exp-tag-data--record" data-exp-tag="update_note" role="note">
<p class="exp-tag-data__title">{'Update'|i18n( 'content/customtags' )} · <time datetime="{$customtag.attr.date}{if $customtag.attr.time|ne( '' )}T{$customtag.attr.time}{/if}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}{if $customtag.attr.time|ne( '' )} {$customtag.attr.time}{/if}</time></p>
<div class="exp-tag-data__body">{$content}</div>
</aside>{$customtag.assets}
