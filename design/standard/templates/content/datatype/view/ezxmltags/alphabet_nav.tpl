{* Library tag alphabet_nav (content.ini [alphabet_nav], family layout): a row of letters that jump to the entries of a glossary or index starting with that letter.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<nav class="exp-tag exp-tag-alphabet-nav" data-exp-tag="alphabet_nav" aria-label="{'Alphabet'|i18n( 'design/standard/content/datatype/customtag' )}" data-exp-letters="{$customtag.attr.letters}" hidden><ul class="exp-tag-alphabet-nav__list"></ul></nav>{$customtag.assets}
