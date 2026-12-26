{* Library tag price_on_request (content.ini [price_on_request]). A "price on request" note inside a sentence that links to the inquiry.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-price-on-request exp-cm exp-cm--inline" data-exp-tag="price_on_request">{if $customtag.attr.url|ne( '' )}<a class="exp-cm__inline-link" href="{$customtag.attr.url}">{$content}</a>{else}{$content}{/if} {if true()}<span class="exp-cm__say">{'Price on request'|i18n( 'design/standard/content/datatype/customtag' )}</span>{/if}</span>{$customtag.assets}
