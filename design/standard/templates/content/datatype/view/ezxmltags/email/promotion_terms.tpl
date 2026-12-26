{* Library tag promotion_terms (content.ini [promotion_terms]) in e-mail (static: no script, no form, no button). The terms of a promotion in a section the reader opens.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-promotion-terms" data-exp-tag="promotion_terms"><p><strong>{if $customtag.attr.title|ne( '' )}{$customtag.attr.title}{else}{'Terms of this promotion'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</strong></p>{$content}</div>
