{* Library tag ad_disclosure (content.ini [ad_disclosure]). A clear notice that content is advertising, sponsored, contains affiliate links or was a gift.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-ad-disclosure exp-cm exp-cm--block exp-tag-ad-disclosure--{$customtag.attr.kind} exp-cm--{$customtag.attr.kind}" data-exp-tag="ad_disclosure" role="note">
<p class="exp-cm__badges"><span class="exp-cm__status exp-cm__status--{$customtag.attr.kind}">{if eq( $customtag.attr.kind, 'advertising' )}{'Advertisement'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.kind, 'sponsored' )}{'Sponsored'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.kind, 'affiliate' )}{'This text contains affiliate links'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.kind, 'gifted' )}{'Product provided free of charge'|i18n( 'design/standard/content/datatype/customtag' )}{elseif eq( $customtag.attr.kind, 'partnership' )}{'Paid partnership'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</span></p>
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
