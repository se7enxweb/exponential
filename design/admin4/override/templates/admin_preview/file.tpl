{* File - Admin preview *}

<div class="content-view-full">
    <div class="class-file">

    <h1>{$node.data_map.name.content|wash()}</h1>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.name node=$node}

    {if $node.data_map.description.content.is_empty|not}
        <div class="attribute-long">
            {attribute_view_gui attribute=$node.data_map.description}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.description node=$node}
        </div>
    {/if}

    <div class="attribute-file">
        <p>{attribute_view_gui attribute=$node.data_map.file icon_title=$node.name|wash}</p>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.file node=$node}
    </div>
    
    </div>
</div>
