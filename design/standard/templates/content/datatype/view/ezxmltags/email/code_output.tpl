{* Library tag code_output in the e-mail output: a static form without scripts. *}
<p><strong>{if $customtag.attr.title|ne( '' )}{$customtag.attr.title}{else}{'Output'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</strong></p><pre>{$content}</pre>
