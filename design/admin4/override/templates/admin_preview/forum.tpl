{* Forum - Admin preview *}

<div class="content-view-full">
    <div class="class-forum">

    <h1>{$node.name|wash}</h1>

    <div class="attribute-short">
    {attribute_view_gui attribute=$node.data_map.description}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.description node=$node}
    </div>

    </div>
</div>
