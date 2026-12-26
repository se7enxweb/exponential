{* Library tag faq_item (content.ini [faq_item], data family): One question with its answer inside a list of frequently asked questions; the reader opens the answer.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/faq_item.md). Override per design. *}
<details class="exp-tag exp-tag-faq-item exp-tag-data exp-tag-data--entry" data-exp-tag="faq_item" itemprop="mainEntity" itemscope itemtype="https://schema.org/Question" {if $customtag.value.open}open{/if}>
<summary class="exp-tag-data__title" itemprop="name">{$customtag.attr.question}</summary>
<div class="exp-tag-data__body" itemprop="acceptedAnswer" itemscope itemtype="https://schema.org/Answer"><div itemprop="text">{$content}</div></div>
</details>{$customtag.assets}
