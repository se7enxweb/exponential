{* Library tag trademark (content.ini [trademark], family layout): a product or company name with its trademark sign.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-trademark exp-tag-trademark--sign-{$customtag.attr.sign}" data-exp-tag="trademark">{$content}{if eq( $customtag.value.sign, 'tm' )}<sup>&trade;</sup>{elseif eq( $customtag.value.sign, 'registered' )}<sup>&reg;</sup>{elseif eq( $customtag.value.sign, 'service' )}<sup>&#8480;</sup>{/if}</span>{$customtag.assets}
