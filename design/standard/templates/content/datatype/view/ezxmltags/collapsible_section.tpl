{* Library tag collapsible_section (content.ini [collapsible_section]): a section the reader opens and closes.
   <details> works without JavaScript and is read out by screen readers as expandable. Every value comes from
   $customtag, escaped by default (doc/eng-us/guides/custom-tags-developer.md). Override this template per design. *}
<details class="exp-tag exp-tag-collapsible" data-exp-tag="collapsible_section"{if $customtag.value.open} open{/if}><summary class="exp-tag-collapsible__summary">{if $customtag.attr.title|ne( '' )}{$customtag.attr.title}{else}{$customtag.label}{/if}</summary><div class="exp-tag-collapsible__body">{$content}</div></details>{$customtag.assets}
