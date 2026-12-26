{* Library tag exercise_plan (content.ini [exercise_plan], data family): A training plan with its goal, level and frequency; the exercises are listed inside.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/exercise_plan.md). Override per design. *}
<section class="exp-tag exp-tag-exercise-plan exp-tag-data exp-tag-data--entries" data-exp-tag="exercise_plan"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/ExercisePlan">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<p class="exp-tag-data__when">{if $customtag.attr.goal|ne( '' )}{$customtag.attr.goal}{/if}{if $customtag.attr.per_week|ne( '' )} · {'%count sessions per week'|i18n( 'content/customtags', , hash( '%count', $customtag.attr.per_week ) )}{/if}</p>
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
