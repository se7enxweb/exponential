{* Library tag step (content.ini [step], family layout): one step of a steps tag, with an optional short title.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<li class="exp-tag exp-tag-step" data-exp-tag="step">{if $customtag.attr.title|ne( '' )}<p class="exp-tag-step__title">{$customtag.attr.title}</p>{/if}<div class="exp-tag-step__body">{$content}</div></li>{$customtag.assets}
