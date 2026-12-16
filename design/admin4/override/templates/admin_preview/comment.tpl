{* Comment - Admin preview *}
<div class="content-view-full">
    <div class="class-comment">

    <h1>{$node.name|wash}</h1>

    <div class="attribute-byline">
        <p class="author">{$node.data_map.author.content|wash}</p>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.author node=$node}
        <p class="date">({$node.object.published|l10n(shortdatetime)})</p>
        <div class="break"></div>
    </div>

    <div class="attribute-long">
        <p>{$node.data_map.message.content|wash(xhtml)|break|wordtoimage|autolink}</p>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.message node=$node}
    </div>

    </div>
</div>
