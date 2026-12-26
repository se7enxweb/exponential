{* Library tag platform_label (content.ini [platform_label], family layout): says on which system a passage applies, such as Linux, Windows or macOS.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-platform-label" data-exp-tag="platform_label">{'Only on %platform'|i18n( 'design/standard/content/datatype/customtag', , hash( '%platform', $customtag.attr.platform ) )}</span>{$customtag.assets}
