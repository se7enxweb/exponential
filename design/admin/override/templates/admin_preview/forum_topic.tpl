{* Forum topic - Admin preview *}

<div class="content-view-full">
    <div class="class-forum_topic">

    <h1>{$node.name|wash}</h1>

    <div class="attribute-long">
    {attribute_view_gui attribute=$node.data_map.message}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.message node=$node}
    </div>

    <div class="content-control">
        <h6>{'Sticky:'|i18n( 'design/admin/preview/forum_topic' )}</h6>
        {attribute_view_gui attribute=$node.data_map.sticky}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.sticky node=$node}
        </div>
    </div>

    </div>
</div>
