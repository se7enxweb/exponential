{* Library tag stamp_card (content.ini [stamp_card]). A loyalty stamp card with the stamps collected and the stamps needed for the reward.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-stamp-card exp-cm exp-cm--block" data-exp-tag="stamp_card"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-stamp-card__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.reward|ne( '' )}<p class="exp-cm__lead exp-tag-stamp-card__reward">{$customtag.attr.reward}</p>{/if}
{if and( $customtag.attr.stamps|ne( '' ), $customtag.attr.collected|ne( '' ) )}<p class="exp-cm__progress"><progress class="exp-cm__bar" max="{$customtag.attr.stamps}" value="{$customtag.attr.collected}" aria-hidden="true"></progress> <span>{'%1 of %2'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.collected, '%2', $customtag.attr.stamps ) )}</span></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
