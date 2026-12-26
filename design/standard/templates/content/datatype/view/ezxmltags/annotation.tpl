{* Library tag annotation (content.ini [annotation], family layout): a marked passage with a short comment attached to it.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-annotation" data-exp-tag="annotation"><mark class="exp-tag-annotation__text">{$content}</mark><span class="exp-tag-annotation__note" role="note"> ({$customtag.attr.note})</span></span>{$customtag.assets}
