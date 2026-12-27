{* Library tag content_field (content.ini [content_field], data family): Shows one field of another content object, such as the price of a product or the opening hours of an office, so it is kept in one place.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/content_field.md). Override per design. *}
<div class="exp-tag exp-tag-content-field exp-tag-data exp-tag-data--record" data-exp-tag="content_field">
{def $cf_n=false()}{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{set $cf_n=fetch( 'content', 'node', hash( 'node_id', $customtag.value.node ) )}{/if}
{if and( $cf_n, is_set( $cf_n.data_map[$customtag.value.field] ) )}{if $customtag.attr.label|ne( '' )}<span class="exp-tag-data__caption">{$customtag.attr.label}</span> {/if}{attribute_view_gui attribute=$cf_n.data_map[$customtag.value.field]}{elseif fetch( 'customtag', 'sample', hash( 'kind', 'field' ) )}{fetch( 'customtag', 'sample', hash( 'kind', 'field' ) )|wash}{else}<span class="exp-tag-data__empty">{'Nothing to show yet.'|i18n( 'content/customtags' )}</span>{/if}{undef $cf_n}
</div>{$customtag.assets}
