{* Library tag pros_and_cons (content.ini [pros_and_cons]). The advantages and disadvantages of a product or option in two lists.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-pros-and-cons exp-cm exp-cm--block" data-exp-tag="pros_and_cons"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-pros-and-cons__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.pros|ne( '' )}<p class="exp-cm__list-title">{'Pros'|i18n( 'design/standard/content/datatype/customtag' )}</p><ul class="exp-cm__list exp-cm__list--pros">{foreach $customtag.value.pros|explode( ';' ) as $exp_cm_pros}{if $exp_cm_pros|trim|ne( '' )}<li>{$exp_cm_pros|trim|wash}</li>{/if}{/foreach}</ul>{/if}{if $customtag.attr.cons|ne( '' )}<p class="exp-cm__list-title">{'Cons'|i18n( 'design/standard/content/datatype/customtag' )}</p><ul class="exp-cm__list exp-cm__list--cons">{foreach $customtag.value.cons|explode( ';' ) as $exp_cm_cons}{if $exp_cm_cons|trim|ne( '' )}<li>{$exp_cm_cons|trim|wash}</li>{/if}{/foreach}</ul>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
