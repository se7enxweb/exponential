{* Library tag text_direction (content.ini [text_direction], family layout): isolates text written right to left, such as Arabic or Hebrew, inside left-to-right text, or the reverse.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<bdi class="exp-tag exp-tag-text-direction exp-tag-text-direction--dir-{$customtag.attr.dir}" data-exp-tag="text_direction" dir="{$customtag.attr.dir}">{$content}</bdi>{$customtag.assets}
