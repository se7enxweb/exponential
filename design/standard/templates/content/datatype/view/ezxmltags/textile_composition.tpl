{* Library tag textile_composition (content.ini [textile_composition]). The fibre composition of a textile product in percent.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-textile-composition exp-cm exp-cm--inline" data-exp-tag="textile_composition">{if $customtag.attr.materials|ne( '' )}<span class="exp-cm__say">{'Material: %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.materials ) )}</span>{/if}</span>{$customtag.assets}
