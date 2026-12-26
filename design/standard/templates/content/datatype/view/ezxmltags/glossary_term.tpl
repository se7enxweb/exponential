{* Library tag glossary_term (content.ini [glossary_term], family layout): the place where a term is defined, with a short definition for readers and search engines.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<dfn class="exp-tag exp-tag-glossary-term" data-exp-tag="glossary_term"{if $customtag.attr.definition|ne( '' )} title="{$customtag.attr.definition}"{/if}>{if $customtag.attr.url|ne( '' )}<a href="{$customtag.attr.url}">{$content}</a>{else}{$content}{/if}</dfn>{$customtag.assets}{$customtag.jsonld}
