{* Library tag tinted_section (content.ini [tinted_section], family layout): a section on a colored background to set it apart.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-tinted-section exp-tag-tinted-section--color-{$customtag.attr.color}" data-exp-tag="tinted_section">{if $customtag.attr.title|ne( '' )}<p class="exp-tag-tinted-section__title" id="{$customtag.id}">{$customtag.attr.title}</p>{/if}<div class="exp-tag-tinted-section__body">{$content}</div></div>{$customtag.assets}
