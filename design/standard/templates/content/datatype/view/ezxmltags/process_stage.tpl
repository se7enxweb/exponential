{* Library tag process_stage (content.ini [process_stage], family layout): one stage of a process flow.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">{$customtag.attr.title}</p><div class="exp-tag-process-stage__body">{$content}</div></li>{$customtag.assets}
