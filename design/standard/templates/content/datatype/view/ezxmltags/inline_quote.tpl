{* Library tag inline_quote (content.ini [inline_quote], family layout): a short quotation inside a sentence, with the quotation marks of the language.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<q class="exp-tag exp-tag-inline-quote" data-exp-tag="inline_quote"{if $customtag.attr.cite|ne( '' )} cite="{$customtag.attr.cite}"{/if}{if $customtag.attr.lang|ne( '' )} lang="{$customtag.attr.lang}"{/if}>{$content}</q>{$customtag.assets}
