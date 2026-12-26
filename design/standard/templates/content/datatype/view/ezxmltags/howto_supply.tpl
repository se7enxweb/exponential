{* Library tag howto_supply (content.ini [howto_supply], data family): Something used up by a set of instructions, such as paint or screws, with the amount needed.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/howto_supply.md). Override per design. *}
<p class="exp-tag exp-tag-howto-supply exp-tag-data exp-tag-data--entry" data-exp-tag="howto_supply" itemprop="supply" itemscope itemtype="https://schema.org/HowToSupply">
<span itemprop="name">{$customtag.attr.name}</span>{if $customtag.attr.amount|ne( '' )}: <span itemprop="requiredQuantity">{$customtag.attr.amount}</span>{/if}
</p>{$customtag.assets}
