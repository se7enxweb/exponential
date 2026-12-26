{* Library tag difficulty_level (content.ini [difficulty_level], data family): Shows a level on a short scale, such as the difficulty of a recipe, a hike or a course.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/difficulty_level.md). Override per design. *}
<span class="exp-tag exp-tag-difficulty-level exp-tag-data exp-tag-data--inline" data-exp-tag="difficulty_level">
<span class="exp-tag-data__levels" aria-hidden="true">{for 1 to $customtag.value.max as $dl_i}<span class="exp-tag-data__level{if $dl_i|le( $customtag.value.level )} exp-tag-data__level--on{/if}"></span>{/for}</span> {if $customtag.attr.label|ne( '' )}{$customtag.attr.label} {/if}<span class="exp-tag-data__sr">{'Level %level of %max'|i18n( 'content/customtags', , hash( '%level', $customtag.attr.level, '%max', $customtag.attr.max ) )}</span>
</span>{$customtag.assets}
