{* Library tag preformatted (content.ini [preformatted], family layout): text whose spaces and line breaks are kept exactly, such as text art or aligned columns.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
{if $customtag.attr.description|ne( '' )}<pre class="exp-tag exp-tag-preformatted" data-exp-tag="preformatted" role="img" aria-label="{$customtag.attr.description}">{$content}</pre>{else}<pre class="exp-tag exp-tag-preformatted" data-exp-tag="preformatted">{$content}</pre>{/if}{$customtag.assets}
