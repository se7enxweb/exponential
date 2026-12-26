{* Library tag last_reviewed (content.ini [last_reviewed], data family): States when the content was last checked by an expert, and by whom, such as for medical or legal pages.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/last_reviewed.md). Override per design. *}
<p class="exp-tag exp-tag-last-reviewed exp-tag-data exp-tag-data--record" data-exp-tag="last_reviewed">
{'Last reviewed on %date'|i18n( 'content/customtags', , hash( '%date', concat( '<time datetime="', $customtag.attr.date, '">', $customtag.value.date.timestamp|l10n( 'shortdate' ), '</time>' ) ) )}{if $customtag.attr.reviewer|ne( '' )} {'by %name'|i18n( 'content/customtags', , hash( '%name', $customtag.attr.reviewer ) )}{/if}.
</p>{$customtag.assets}
