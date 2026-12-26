{* Shared e-mail template of media players (video, audio, playlists): each file as a link, with its poster when it has one.
   $files is a list of hashes from fetch( 'customtag', 'media_file' ). *}
{def $mtf=fetch( 'customtag', 'media_texts' )}<table role="presentation" class="exp-tag-email" data-exp-tag="{$customtag.tag}" width="100%"><tr><td>
{if and( is_set( $customtag.attr.title ), $customtag.attr.title|ne( '' ) )}<p><strong>{$customtag.attr.title}</strong></p>{/if}
{foreach $files as $file}{if $file}<p>{if $file.poster}<a href="{$file.url|wash}"><img src="{$file.poster.url|wash}" width="{$file.poster.width}" alt="" /></a><br />{/if}<a href="{$file.url|wash}">{if $file.mime|begins_with( 'video' )}{$mtf['Watch']}{else}{$mtf['Listen']}{/if}: {$file.name|wash}</a></p>{/if}{/foreach}
{$content}
</td></tr></table>{undef $mtf}
