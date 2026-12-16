{* Folder - Admin preview *}
<div class="content-view-full">
    <div class="class-folder">

        <h1>{$node.data_map.name.content|wash()}</h1>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.name node=$node}

        {* Short description. *}
        {if $node.data_map.short_description.has_content}
            <div class="attribute-short">
                {attribute_view_gui attribute=$node.data_map.short_description}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.short_description node=$node}
            </div>
        {/if}

        {* Description *}
        {if $node.data_map.description.has_content}
            <div class="attribute-long">
                {attribute_view_gui attribute=$node.data_map.description}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.description node=$node}
            </div>
        {/if}

        {* Children. *}
        <div class="content-control">
            <h6>{'Show children'|i18n( 'design/admin/preview/folder' )}:</h6>
            {if $node.data_map.show_children.content}
                <p>{'Yes'|i18n( 'design/admin/preview/folder' )}</p>
                {else}
                <p>{'No'|i18n( 'design/admin/preview/folder' )}</p>
            {/if}
        </div>

    </div>
</div>
