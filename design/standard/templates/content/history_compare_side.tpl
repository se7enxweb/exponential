{* One field of two versions in the same language, side by side (content/history): the older version in the left
   column, the newer one in the right column. A datatype whose diff has a list of changes shows it twice, the removed
   words in the left column only and the added words in the right column only; a datatype whose diff has the two
   contents shows them as they are; any other diff has nothing to split and shows a note. The diff comes from the
   view, no new comparison is made here.
   Parameters: $diff (the diff of the field), $old and $new (the version numbers), $old_language and $new_language
   (the locales of the two sides). *}
{def $changes = first_set( $diff.changes, false() )
     $old_content = first_set( $diff.old_content, false() )
     $new_content = first_set( $diff.new_content, false() )}
{if $changes}
<div class="a4-content-history-columns">
    <div class="a4-content-history-column" data-side="old">
        <p class="a4-meta">{'Version %number (%language)'|i18n( 'design/admin/content/history',, hash( '%number', $old, '%language', $old_language ) )|wash}</p>
        <div class="block">
        {foreach $changes as $change}
            {if eq( $change.status, 0 )}{$change.unchanged|wash}
            {elseif eq( $change.status, 1 )}<del>{$change.removed|wash}</del>
            {/if}
        {/foreach}
        </div>
    </div>
    <div class="a4-content-history-column" data-side="new">
        <p class="a4-meta">{'Version %number (%language)'|i18n( 'design/admin/content/history',, hash( '%number', $new, '%language', $new_language ) )|wash}</p>
        <div class="block">
        {foreach $changes as $change}
            {if eq( $change.status, 0 )}{$change.unchanged|wash}
            {elseif eq( $change.status, 2 )}<ins>{$change.added|wash}</ins>
            {/if}
        {/foreach}
        </div>
    </div>
</div>
{elseif and( $old_content, $new_content )}
<div class="a4-content-history-columns">
    <div class="a4-content-history-column" data-side="old">
        <p class="a4-meta">{'Version %number (%language)'|i18n( 'design/admin/content/history',, hash( '%number', $old, '%language', $old_language ) )|wash}</p>
        {attribute_view_gui attribute=$old_content}
    </div>
    <div class="a4-content-history-column" data-side="new">
        <p class="a4-meta">{'Version %number (%language)'|i18n( 'design/admin/content/history',, hash( '%number', $new, '%language', $new_language ) )|wash}</p>
        {attribute_view_gui attribute=$new_content}
    </div>
</div>
{else}
<div class="a4-content-history-columns">
    <div class="a4-content-history-column" data-side="new">
        <p class="a4-meta">{'This field is shown in the inline layout only.'|i18n( 'design/admin/content/history' )}</p>
    </div>
</div>
{/if}
{undef $changes $old_content $new_content}
