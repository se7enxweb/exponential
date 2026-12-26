{* Library tag margin_heading (content.ini [margin_heading], family layout): a short heading set in the margin beside its passage, as in reports and legal texts.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<section class="exp-tag exp-tag-margin-heading" data-exp-tag="margin_heading" aria-labelledby="{$customtag.id}"><p class="exp-tag-margin-heading__title" id="{$customtag.id}">{$customtag.attr.title}</p><div class="exp-tag-margin-heading__body">{$content}</div></section>{$customtag.assets}
