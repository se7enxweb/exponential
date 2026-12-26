{* Library tag time_estimate (content.ini [time_estimate], family layout): how long a task or guide takes, such as "15 min".
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-time-estimate" data-exp-tag="time_estimate"><time datetime="PT{$customtag.attr.minutes}M">{'%minutes min'|i18n( 'design/standard/content/datatype/customtag', , hash( '%minutes', $customtag.attr.minutes ) )}</time></span>{$customtag.assets}
