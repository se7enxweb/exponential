{* Library tag rate_counter (content.ini [rate_counter], data family): An estimate that grows at a known rate per second from a starting value, such as energy used since the year began.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/rate_counter.md). Override per design. *}
<figure class="exp-tag exp-tag-rate-counter exp-tag-data exp-tag-data--card" data-exp-tag="rate_counter" data-exp-start="{$customtag.value.start.timestamp}" data-exp-base="{$customtag.attr.start_value}" data-exp-rate="{$customtag.attr.rate}">
<span class="exp-tag-data__figure exp-tag-rate-counter__number" aria-live="off"></span><figcaption class="exp-tag-data__caption">{$customtag.attr.label}</figcaption>
<p class="exp-tag-data__asof">{$customtag.attr.rate}{if $customtag.attr.unit|ne( '' )} {$customtag.attr.unit}{/if} {'per second'|i18n( 'content/customtags' )} · {'Since %date'|i18n( 'content/customtags', , hash( '%date', $customtag.value.start.timestamp|l10n( 'shortdate' ) ) )}</p>
</figure>{$customtag.assets}
