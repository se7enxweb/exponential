{* Library tag click_to_call (content.ini [click_to_call]). A phone number inside a sentence that starts a call when tapped.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-click-to-call exp-cm exp-cm--inline" data-exp-tag="click_to_call">{if $customtag.attr.phone|ne( '' )}<a class="exp-cm__inline-link" href="tel:{$customtag.attr.phone}">{if $content|trim|ne( '' )}{$content}{else}{$customtag.attr.phone}{/if}</a>{else}{$content}{/if}</span>{$customtag.assets}
