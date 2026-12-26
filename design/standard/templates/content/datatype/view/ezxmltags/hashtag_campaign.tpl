{* Library tag hashtag_campaign (content.ini [hashtag_campaign]). The hashtag of a campaign inside a sentence, optionally linked.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-hashtag-campaign exp-cm exp-cm--inline" data-exp-tag="hashtag_campaign">{if $customtag.attr.url|ne( '' )}<a class="exp-cm__inline-link" href="{$customtag.attr.url}">{$content}</a>{else}{$content}{/if} {if $customtag.attr.hashtag|ne( '' )}<span class="exp-cm__fact"><span class="exp-cm__fact-label">{'Hashtag'|i18n( 'design/standard/content/datatype/customtag' )}</span> {$customtag.attr.hashtag}</span>{/if}</span>{$customtag.assets}
