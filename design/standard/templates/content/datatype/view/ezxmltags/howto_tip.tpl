{* Library tag howto_tip (content.ini [howto_tip], data family): A tip that belongs to a set of instructions, such as a shortcut or a warning about a common mistake.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/howto_tip.md). Override per design. *}
<aside class="exp-tag exp-tag-howto-tip exp-tag-data exp-tag-data--entry" data-exp-tag="howto_tip" itemprop="step" itemscope itemtype="https://schema.org/HowToTip" role="note">
<p class="exp-tag-data__title">{'Tip'|i18n( 'content/customtags' )}</p>
<div class="exp-tag-data__body" itemprop="text">{$content}</div>
</aside>{$customtag.assets}
