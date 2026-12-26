{* Library tag code_output (content.ini [code_output], family layout): the output a program or command produced, set apart from the code.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<figure class="exp-tag exp-tag-code-output" data-exp-tag="code_output"><figcaption class="exp-tag-code-output__title">{if $customtag.attr.title|ne( '' )}{$customtag.attr.title}{else}{'Output'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</figcaption><pre class="exp-tag-code-output__pre"><samp>{$content}</samp></pre></figure>{$customtag.assets}
