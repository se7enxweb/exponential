{* Library tag footnote (content.ini [footnote], family layout): a note to a passage, gathered as a numbered list at the end of the text.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-footnote" data-exp-tag="footnote" id="{$customtag.id}"><span class="exp-tag-footnote__open" aria-hidden="true"> (</span><span class="exp-tag-footnote__text" role="doc-footnote">{$content}</span><span class="exp-tag-footnote__close" aria-hidden="true">)</span></span>{$customtag.assets}
