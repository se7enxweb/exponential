{* Shared e-mail template of image collections (galleries, carousels, stories): the first image and a link to the page
   that has them all; $images is the list from fetch( 'customtag', 'media_images' ). *}
{def $mti=fetch( 'customtag', 'media_texts' )}<table role="presentation" class="exp-tag-email" data-exp-tag="{$customtag.tag}" width="100%"><tr><td>
{if and( is_set( $customtag.attr.title ), $customtag.attr.title|ne( '' ) )}<p><strong>{$customtag.attr.title}</strong></p>{/if}
{if $images|count}<p><img src="{$images.0.url|wash}" width="{$images.0.width}" alt="{$images.0.alt|wash}" /></p><p>{concat( $mti['%count images'], '' )|explode( '%count' )|implode( $images|count )}</p>{/if}
{$content}
</td></tr></table>{undef $mti}
