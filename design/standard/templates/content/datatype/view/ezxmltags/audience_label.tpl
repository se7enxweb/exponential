{* Library tag audience_label (content.ini [audience_label], family layout): says who a passage is for, such as "For administrators".
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-audience-label" data-exp-tag="audience_label">{'For %audience'|i18n( 'design/standard/content/datatype/customtag', , hash( '%audience', $customtag.attr.audience ) )}</span>{$customtag.assets}
