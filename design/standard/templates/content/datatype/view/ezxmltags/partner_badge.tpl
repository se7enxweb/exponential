{* Library tag partner_badge (content.ini [partner_badge]). A badge that shows an official partnership and its level.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-partner-badge exp-cm exp-cm--block" data-exp-tag="partner_badge">
{if $customtag.attr.partner|ne( '' )}<h3 class="exp-cm__title exp-tag-partner-badge__title" id="{$customtag.id}">{$customtag.attr.partner}</h3>{/if}
<p class="exp-cm__badges"><span class="exp-cm__status exp-cm__status--{$customtag.attr.tier}">{if eq( $customtag.attr.tier, 'bronze' )}{'Bronze'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.tier, 'silver' )}{'Silver'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.tier, 'gold' )}{'Gold'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.tier, 'platinum' )}{'Platinum'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</span></p>
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</div>{$customtag.assets}
