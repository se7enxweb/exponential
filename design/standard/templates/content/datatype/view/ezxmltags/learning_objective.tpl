{* Library tag learning_objective (content.ini [learning_objective], data family): One thing a learner can do after a unit, stated with an action verb and, if wanted, its level in Bloom's taxonomy.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/learning_objective.md). Override per design. *}
<div class="exp-tag exp-tag-learning-objective exp-tag-data exp-tag-data--entry{if $customtag.attr.level|ne( '' )} exp-tag-learning-objective--{$customtag.attr.level}{/if}" data-exp-tag="learning_objective">
<p>{if $customtag.value.level|ne( '' )}<span class="exp-tag-data__badge">{$customtag.value.level|upcase|wash}</span> {/if}<span class="exp-tag-data__body">{$content}</span></p>
</div>{$customtag.assets}
