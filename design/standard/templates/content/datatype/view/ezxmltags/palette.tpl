{* Library tag palette (content.ini [palette], family media): a row of color_swatch tags with an optional title. *}
<figure class="exp-tag exp-tag-palette" data-exp-tag="palette">{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-palette__title">{$customtag.attr.title}</figcaption>{/if}<div class="exp-tag-palette__swatches">{$content}</div></figure>{$customtag.assets}
