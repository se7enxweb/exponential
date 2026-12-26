{* Library tag survey_results (content.ini [survey_results], data family): The answers to one survey question as bars with their share, the number of respondents and the question asked.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/survey_results.md). Override per design. *}
<figure class="exp-tag exp-tag-survey-results exp-tag-data exp-tag-data--chart" data-exp-tag="survey_results">
<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.question}{if $customtag.attr.respondents|ne( '' )} <span class="exp-tag-data__asof">(n = {$customtag.attr.respondents})</span>{/if}</figcaption>
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='hbar' layout='single' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
