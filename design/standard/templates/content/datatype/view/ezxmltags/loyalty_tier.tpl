{* Library tag loyalty_tier (content.ini [loyalty_tier]). A tier of a loyalty program with its benefits.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-loyalty-tier exp-cm exp-cm--block" data-exp-tag="loyalty_tier"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-loyalty-tier__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<p class="exp-cm__badges"><span class="exp-cm__status exp-cm__status--{$customtag.attr.tier}">{if eq( $customtag.attr.tier, 'bronze' )}{'Bronze'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.tier, 'silver' )}{'Silver'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.tier, 'gold' )}{'Gold'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.tier, 'platinum' )}{'Platinum'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</span></p>
{if $customtag.attr.points|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.points|ne( '' )}<div class="exp-cm__fact"><dt>{'Points'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.points}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
