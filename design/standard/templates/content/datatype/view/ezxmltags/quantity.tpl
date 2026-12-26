{* Library tag quantity (content.ini [quantity], data family): An inline value with its unit, such as 42 km or 3.5 kg, machine readable as a schema.org quantitative value.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/quantity.md). Override per design. *}
<span class="exp-tag exp-tag-quantity exp-tag-data exp-tag-data--inline" data-exp-tag="quantity" itemscope itemtype="https://schema.org/QuantitativeValue">
<data itemprop="value" value="{$customtag.attr.value}">{$customtag.attr.value}</data>&nbsp;<span itemprop="unitText">{$customtag.attr.unit}</span>{if $customtag.attr.unit_code|ne( '' )}<meta itemprop="unitCode" content="{$customtag.attr.unit_code}">{/if}
</span>{$customtag.assets}
