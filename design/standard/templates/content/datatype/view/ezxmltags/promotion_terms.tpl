{* Library tag promotion_terms (content.ini [promotion_terms]). The terms of a promotion in a section the reader opens.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<details class="exp-tag exp-tag-promotion-terms exp-cm exp-cm--block" data-exp-tag="promotion_terms"><summary class="exp-cm__summary">{if $customtag.attr.title|ne( '' )}{$customtag.attr.title}{else}{'Terms of this promotion'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</summary><div class="exp-cm__body">{$content}</div></details>{$customtag.assets}
