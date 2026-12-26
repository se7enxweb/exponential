{* Shared base template of interactive library tags in static outputs (e-mail, print) that have no template of their
   own for it: the tag's title (a link to the content where there is one) and its content, nothing that needs
   JavaScript. A video becomes a link to the video. *}
<div class="exp-tag exp-tag-fallback" data-exp-tag="{$customtag.tag}">
{if $customtag.consent}<p class="exp-tag-fallback__link"><a href="{$customtag.consent.link}">{if and( is_set( $customtag.attr.title ), $customtag.attr.title|ne( '' ) )}{$customtag.attr.title}{else}{$customtag.label}{/if}</a> ({$customtag.consent.provider_name})</p>{elseif and( is_set( $customtag.attr.title ), $customtag.attr.title|ne( '' ) )}<p class="exp-tag-fallback__title"><strong>{$customtag.attr.title}</strong></p>{/if}
{$content}
</div>
