{* Library tag changelog_entry (content.ini [changelog_entry], data family): One version in a changelog with its date and kind of change; the changes are listed inside.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/changelog_entry.md). Override per design. *}
<div class="exp-tag exp-tag-changelog-entry exp-tag-data exp-tag-data--entry{if $customtag.attr.kind|ne( '' )} exp-tag-changelog-entry--{$customtag.attr.kind}{/if}" data-exp-tag="changelog_entry">
<p class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.version}{if $customtag.value.kind|ne( 'release' )} <span class="exp-tag-data__badge">{if $customtag.value.kind|eq( 'added' )}{'Added'|i18n( 'content/customtags' )}{elseif $customtag.value.kind|eq( 'changed' )}{'Changed'|i18n( 'content/customtags' )}{elseif $customtag.value.kind|eq( 'fixed' )}{'Fixed'|i18n( 'content/customtags' )}{elseif $customtag.value.kind|eq( 'removed' )}{'Removed'|i18n( 'content/customtags' )}{else}{'Security'|i18n( 'content/customtags' )}{/if}</span>{/if}</p>
{if $customtag.attr.date|ne( '' )}<p class="exp-tag-data__when"><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></p>{/if}
<div class="exp-tag-data__body">{$content}</div>
</div>{$customtag.assets}
