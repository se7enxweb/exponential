{* Library tag member_price (content.ini [member_price]). A members-only price inside a sentence, with a link to join.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-member-price exp-cm exp-cm--inline" data-exp-tag="member_price">{if $customtag.attr.url|ne( '' )}<a class="exp-cm__inline-link" href="{$customtag.attr.url}">{$content}</a>{else}{$content}{/if} {if $customtag.attr.price|ne( '' )}<span class="exp-cm__say">{'Member price: %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.price, ' ', $customtag.attr.currency|upcase ) ) )}</span>{/if}</span>{$customtag.assets}
