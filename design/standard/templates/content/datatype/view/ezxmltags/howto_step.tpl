{* Library tag howto_step (content.ini [howto_step], data family): One step of a set of instructions, with an optional short name; numbered in the order of the steps.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/howto_step.md). Override per design. *}
<div class="exp-tag exp-tag-howto-step exp-tag-data exp-tag-data--entry" data-exp-tag="howto_step" itemprop="step" itemscope itemtype="https://schema.org/HowToStep">
<p class="exp-tag-data__title">{if $customtag.attr.number|ne( '' )}<span class="exp-tag-data__when">{'Step %number'|i18n( 'content/customtags', , hash( '%number', $customtag.attr.number ) )}</span>{/if}{if $customtag.attr.name|ne( '' )}<span itemprop="name">{$customtag.attr.name}</span>{/if}</p>
<div class="exp-tag-data__body" itemprop="text">{$content}</div>
</div>{$customtag.assets}
