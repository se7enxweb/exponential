{* Library tag artwork_info (content.ini [artwork_info], data family): The label of an artwork: artist, year, medium, dimensions, collection and inventory number, marked up as a schema.org VisualArtwork.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/artwork_info.md). Override per design. *}
<figure class="exp-tag exp-tag-artwork-info exp-tag-data exp-tag-data--card" data-exp-tag="artwork_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.artist|ne( '' ), $customtag.attr.date|ne( '' ), $customtag.attr.medium|ne( '' ), $customtag.attr.dimensions|ne( '' ), $customtag.attr.collection|ne( '' ), $customtag.attr.inventory|ne( '' ), $customtag.attr.credit|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.artist|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--artist"><dt>{'Artist'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.artist}</dd></div>{/if}
{if $customtag.attr.date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--date"><dt>{'Date'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.date}</dd></div>{/if}
{if $customtag.attr.medium|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--medium"><dt>{'Medium'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.medium}</dd></div>{/if}
{if $customtag.attr.dimensions|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--dimensions"><dt>{'Dimensions'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.dimensions}</dd></div>{/if}
{if $customtag.attr.collection|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--collection"><dt>{'Collection'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.collection}</dd></div>{/if}
{if $customtag.attr.inventory|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--inventory"><dt>{'Inventory number'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.inventory}</dd></div>{/if}
{if $customtag.attr.credit|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--credit"><dt>{'Credit line'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.credit}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</figure>{$customtag.jsonld}{$customtag.assets}
