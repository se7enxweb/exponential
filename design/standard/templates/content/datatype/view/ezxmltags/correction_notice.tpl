{* Library tag correction_notice (content.ini [correction_notice], data family): States that an article was corrected, when, and what was wrong, as a schema.org correction comment.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/correction_notice.md). Override per design. *}
<aside class="exp-tag exp-tag-correction-notice exp-tag-data exp-tag-data--record" data-exp-tag="correction_notice" itemprop="correction" itemscope itemtype="https://schema.org/CorrectionComment" role="note">
<p class="exp-tag-data__title">{'Correction'|i18n( 'content/customtags' )} · <time itemprop="dateCreated" datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></p>
<div class="exp-tag-data__body" itemprop="text">{$content}</div>
</aside>{$customtag.assets}
