{* Image - Admin preview *}
<div class="content-view-full">
    <div class="class-image">

        <div class="attribute-image">
            <p>{attribute_view_gui attribute=$node.data_map.image image_class=large}</p>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.image node=$node}
        </div>

        <div class="attribute-caption">
            {attribute_view_gui attribute=$node.data_map.caption}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.caption node=$node}
        </div>

    </div>
</div>
