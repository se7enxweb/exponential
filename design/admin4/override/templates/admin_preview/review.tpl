{* Review - Admin preview *}
<div class="content-view-full">
    <div class="class-review">

    <h1>{$node.name|wash}</h1>

    <div class="attribute-byline">
        <p class="author">{$node.data_map.author.content|wash}</p>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.author node=$node}
        <p class="date">({$node.object.published|l10n(shortdatetime)})</p>
        <div class="break"></div>
    </div>

    <div class="attribute-long">
        <p>{$node.data_map.message.content|wash(xhtml)|break|wordtoimage|autolink}</p>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.message node=$node}
    </div>

    <div class="attribute-rating">
        <p>
        <h6>{'Rating:'|i18n( 'design/admin/preview/review' )}</h6>
        {attribute_view_gui attribute=$node.data_map.rating}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.rating node=$node}
        </p>
    </div>

    </div>
</div>
