{* Library tag workout_set (content.ini [workout_set], data family): One exercise of a training plan with sets, repetitions, load and rest.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/workout_set.md). Override per design. *}
<p class="exp-tag exp-tag-workout-set exp-tag-data exp-tag-data--entry" data-exp-tag="workout_set">
<strong>{$customtag.attr.title}</strong>{if $customtag.attr.sets|ne( '' )}: {$customtag.attr.sets} × {$customtag.attr.reps}{/if}{if $customtag.attr.load|ne( '' )}, {$customtag.attr.load}{/if}{if $customtag.attr.rest|ne( '' )} <span class="exp-tag-data__asof">({'Rest'|i18n( 'content/customtags' )} {$customtag.attr.rest}&nbsp;s)</span>{/if}
</p>{$customtag.assets}
