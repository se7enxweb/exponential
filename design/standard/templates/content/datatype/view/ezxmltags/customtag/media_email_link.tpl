{* Shared e-mail template of media tags with a consent facade or an interactive player: the preview or poster image (if
   any) as a link, the title as a link to the content, then the caption. No script, no frame. *}
{def $poster=fetch( 'customtag', 'media_image', hash( 'node_id', $customtag.value.poster, 'alias', 'medium' ) )}{def $href=''}{if $customtag.consent}{set $href=$customtag.consent.link}{/if}<table role="presentation" class="exp-tag-email" data-exp-tag="{$customtag.tag}" width="100%"><tr><td>
{if $poster}<p>{if $href|ne( '' )}<a href="{$href}">{/if}<img src="{$poster.url|wash}" width="{$poster.width}" alt="{if is_set( $customtag.attr.title )}{$customtag.attr.title}{/if}" />{if $href|ne( '' )}</a>{/if}</p>{/if}
<p>{if $href|ne( '' )}<a href="{$href}">{if is_set( $customtag.attr.title )}{$customtag.attr.title}{else}{$customtag.label}{/if}</a> ({$customtag.consent.provider_name}){else}<strong>{if is_set( $customtag.attr.title )}{$customtag.attr.title}{else}{$customtag.label}{/if}</strong>{/if}</p>
{$content}
</td></tr></table>{undef $poster $href}
