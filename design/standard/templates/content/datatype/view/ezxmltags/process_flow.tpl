{* Library tag process_flow (content.ini [process_flow], family layout): the stages of a process shown in a row with arrows between them.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<ol class="exp-tag exp-tag-process-flow" data-exp-tag="process_flow"{if $customtag.attr.label|ne( '' )} aria-label="{$customtag.attr.label}"{/if}>{$content}</ol>{$customtag.assets}
