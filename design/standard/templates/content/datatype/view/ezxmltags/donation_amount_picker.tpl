{* Library tag donation_amount_picker (content.ini [donation_amount_picker]). Preset donation amounts the reader picks, each a link to the donation page with that amount.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-donation-amount-picker exp-cm exp-cm--block" data-exp-tag="donation_amount_picker"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-donation-amount-picker__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.amounts|ne( '' )}<ul class="exp-cm__list exp-cm__list--inline exp-cm__list--amounts">{foreach $customtag.value.amounts|explode( ';' ) as $exp_cm_amounts}{if $exp_cm_amounts|trim|ne( '' )}<li>{if $customtag.attr.url|ne( '' )}<a class="exp-cm__action exp-cm__action--secondary" href="{$customtag.attr.url}?amount={$exp_cm_amounts|trim|wash}">{$exp_cm_amounts|trim|wash} {$customtag.attr.currency|upcase}</a>{else}{$exp_cm_amounts|trim|wash} {$customtag.attr.currency|upcase}{/if}</li>{/if}{/foreach}</ul>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
