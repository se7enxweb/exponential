{* Library tag status_indicator (content.ini [status_indicator], family layout): a colored dot with a word for a state, such as online, busy or offline.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-status-indicator exp-tag-status-indicator--state-{$customtag.attr.state}" data-exp-tag="status_indicator"><span class="exp-tag-status-indicator__dot" aria-hidden="true"></span>{$content}</span>{$customtag.assets}
