{* Library tag social_proof_stat (content.ini [social_proof_stat]). One figure that shows trust, such as the number of customers, with a caption.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-social-proof-stat exp-cm exp-cm--block" data-exp-tag="social_proof_stat">
{if $customtag.attr.caption|ne( '' )}<p class="exp-cm__lead exp-tag-social-proof-stat__caption">{$customtag.attr.caption}</p>{/if}
{if $customtag.attr.value|ne( '' )}<p class="exp-cm__stat"><data value="{$customtag.attr.value}">{$customtag.attr.value}{$customtag.attr.suffix}</data></p>{/if}
</div>{$customtag.assets}
