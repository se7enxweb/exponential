{* Library tag rating_criteria (content.ini [rating_criteria]). One criterion of an editorial rating with its score.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-rating-criteria exp-cm exp-cm--block" data-exp-tag="rating_criteria">
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-rating-criteria__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.rating|ne( '' )}<p class="exp-cm__rating"><meter class="exp-cm__meter" min="0" max="5" value="{$customtag.attr.rating}" aria-hidden="true"></meter> <span>{'%1 out of 5'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.rating ) )}</span></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</div>{$customtag.assets}
