{* Library tag repairability_score (content.ini [repairability_score]). The repairability score of a device out of 10, with a link to the details.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-repairability-score exp-cm exp-cm--block" data-exp-tag="repairability_score">
{if $customtag.attr.repair_score|ne( '' )}<p class="exp-cm__say">{'Repairability: %1 out of 10'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.repair_score ) )}</p>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</div>{$customtag.assets}
