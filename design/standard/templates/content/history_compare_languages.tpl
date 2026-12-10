{* Two versions in different languages (content/history): the fields next to each other, the content of the first
   side on the left and of the second side on the right, no marking of words. A field with the same content on both
   sides is marked as identical, a field that is not translatable is shown once and marked as shared by all languages.
   Parameters: $fields (compare_fields of the view: per class attribute id 'old', 'new', 'identical', 'translatable'),
   $old and $new (the version numbers), $old_language and $new_language (the locales of the two sides). *}
<table class="a4-table a4-content-history-languages">
    <thead>
        <tr>
            <th scope="col">{'Field'|i18n( 'design/admin/content/history' )}</th>
            <th scope="col" data-side="old">{'Version %number (%language)'|i18n( 'design/admin/content/history',, hash( '%number', $old, '%language', $old_language ) )|wash}</th>
            <th scope="col" data-side="new">{'Version %number (%language)'|i18n( 'design/admin/content/history',, hash( '%number', $new, '%language', $new_language ) )|wash}</th>
        </tr>
    </thead>
    <tbody>
    {foreach $fields as $field}
        {def $has_old = is_object( $field.old )
             $has_new = is_object( $field.new )}
        <tr>
            <th scope="row">{if $has_old}{$field.old.contentclass_attribute.name|wash}{elseif $has_new}{$field.new.contentclass_attribute.name|wash}{/if}</th>
        {if $field.translatable|not}
            <td colspan="2">
                <p class="a4-meta">{'Shared by all languages'|i18n( 'design/admin/content/history' )}</p>
                {if $has_old}{attribute_view_gui attribute=$field.old}{elseif $has_new}{attribute_view_gui attribute=$field.new}{/if}
            </td>
        {else}
            <td data-side="old">{if $has_old}{attribute_view_gui attribute=$field.old}{else}<em>{'Not in this version'|i18n( 'design/admin/content/history' )}</em>{/if}</td>
            <td data-side="new">
                {if $has_new}{attribute_view_gui attribute=$field.new}{else}<em>{'Not in this version'|i18n( 'design/admin/content/history' )}</em>{/if}
                {if eq( $field.identical, true() )}<p class="a4-meta">{'Identical in both languages'|i18n( 'design/admin/content/history' )}</p>{/if}
            </td>
        {/if}
        </tr>
        {undef $has_old $has_new}
    {/foreach}
    </tbody>
</table>
