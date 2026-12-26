{* Library tag promo_code (content.ini [promo_code]) in e-mail (static: no script, no form, no button). A promotion code inside a sentence, with a button that copies it.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-promo-code exp-cm exp-cm--inline" data-exp-tag="promo_code">{if $customtag.attr.code|ne( '' )}<span class="exp-cm__code-row"><code class="exp-cm__code" id="{$customtag.id}-code">{$customtag.attr.code}</code></span>{/if}</span>
