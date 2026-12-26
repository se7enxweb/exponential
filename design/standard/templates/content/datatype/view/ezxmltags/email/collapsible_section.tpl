{* Library tag collapsible_section in e-mail: nothing opens and closes in a mail, so the summary is a heading and
   the section is shown open. *}
<div class="exp-tag-collapsible"><p><strong>{if $customtag.attr.title|ne( '' )}{$customtag.attr.title}{else}{$customtag.label}{/if}</strong></p>{$content}</div>
