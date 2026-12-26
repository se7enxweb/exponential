{* Library tag law_reference (content.ini [law_reference], family layout): a reference to a statute or regulation, such as § 5 (2) TMG, optionally linked to its text.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
{if $customtag.attr.url|ne( '' )}<a class="exp-tag exp-tag-law-reference" data-exp-tag="law_reference" href="{$customtag.attr.url}">{$content}</a>{else}<span class="exp-tag exp-tag-law-reference" data-exp-tag="law_reference">{$content}</span>{/if}{$customtag.assets}
