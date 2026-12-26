{* Library tag numbered_formula (content.ini [numbered_formula], family layout): a formula on its own line with a number that the text can refer to.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-numbered-formula" data-exp-tag="numbered_formula" id="formula-{$customtag.attr.number}"><span class="exp-tag-numbered-formula__body">{$content}</span> <span class="exp-tag-numbered-formula__number">({$customtag.attr.number})</span></div>{$customtag.assets}
