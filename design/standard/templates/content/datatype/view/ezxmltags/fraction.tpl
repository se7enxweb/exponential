{* Library tag fraction (content.ini [fraction], family layout): a fraction set with a small numerator over a denominator, such as ¾.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-fraction" data-exp-tag="fraction"><span aria-hidden="true"><sup>{$customtag.attr.numerator}</sup>&frasl;<sub>{$customtag.attr.denominator}</sub></span><span class="exp-tag-sr">{$customtag.attr.numerator}/{$customtag.attr.denominator}</span></span>{$customtag.assets}
