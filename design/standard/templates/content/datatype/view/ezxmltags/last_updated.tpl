{* Library tag last_updated (content.ini [last_updated], data family): States when a page or another content object was last changed, read from the content itself so it is never out of date.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/last_updated.md). Override per design. *}
<p class="exp-tag exp-tag-last-updated exp-tag-data exp-tag-data--record" data-exp-tag="last_updated">
{def $lu_n=false()}{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{set $lu_n=fetch( 'content', 'node', hash( 'node_id', $customtag.value.node ) )}{/if}{if $lu_n}{'Last updated on %date'|i18n( 'content/customtags', , hash( '%date', concat( '<time datetime="', $lu_n.object.modified|datetime( 'custom', '%Y-%m-%d' ), '">', $lu_n.object.modified|l10n( 'shortdate' ), '</time>' ) ) )}{/if}{undef $lu_n}
</p>{$customtag.assets}
