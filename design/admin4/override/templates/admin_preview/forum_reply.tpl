{* Forum reply - Admin preview *}

<div class="content-view-full">
    <div class="class-forum_reply">

    <h1>{$node.name|wash}</h1>

    <div class="attribute-long">
    {attribute_view_gui attribute=$node.data_map.message}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.message node=$node}
    </div>

    </div>
</div>
