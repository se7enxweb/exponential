{* Library tag award_badge (content.ini [award_badge]). An award or prize won by the company or product, with year and issuer.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-award-badge exp-cm exp-cm--block" data-exp-tag="award_badge">
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-award-badge__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if or( $customtag.attr.year|ne( '' ), $customtag.attr.issuer|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.year|ne( '' )}<div class="exp-cm__fact"><dt>{'Year'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}{if $customtag.attr.issuer|ne( '' )}<div class="exp-cm__fact"><dt>{'Awarded by'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.issuer}</dd></div>{/if}</dl>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</div>{$customtag.assets}
