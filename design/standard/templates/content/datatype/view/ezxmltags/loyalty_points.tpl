{* Library tag loyalty_points (content.ini [loyalty_points]). How many loyalty points a purchase earns, inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-loyalty-points exp-cm exp-cm--inline" data-exp-tag="loyalty_points">{if $customtag.attr.points|ne( '' )}<span class="exp-cm__say">{'Earn %1 points'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.points ) )}</span>{/if}</span>{$customtag.assets}
