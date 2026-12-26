{* Library tag nps_score (content.ini [nps_score]). The net promoter score of a company with the number of responses and the date.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-nps-score exp-cm exp-cm--block" data-exp-tag="nps_score">
{if or( $customtag.attr.score|ne( '' ), $customtag.attr.responses|ne( '' ), $customtag.attr.date|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.score|ne( '' )}<div class="exp-cm__fact"><dt>{'Score'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.score}</dd></div>{/if}{if $customtag.attr.responses|ne( '' )}<div class="exp-cm__fact"><dt>{'Responses'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.responses}</dd></div>{/if}{if $customtag.attr.date|ne( '' )}<div class="exp-cm__fact"><dt>{'Date'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}</dl>{/if}
</div>{$customtag.assets}
