{* Library tag diff_block (content.ini [diff_block], family layout): changes to a file as a diff, with added and removed lines marked.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<figure class="exp-tag exp-tag-diff-block" data-exp-tag="diff_block">{if $customtag.attr.filename|ne( '' )}<figcaption class="exp-tag-diff-block__filename">{$customtag.attr.filename}</figcaption>{/if}<pre class="exp-tag-diff-block__pre"><code class="language-diff">{$content}</code></pre></figure>{$customtag.assets}
