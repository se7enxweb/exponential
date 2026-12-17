{* Article - Admin preview *}
<div class="content-view-full">
    <div class="class-article">

        <h1>{$node.data_map.title.content|wash()}</h1>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.title node=$node}

        {* Author. *}
        {if $node.data_map.author.has_content}
            <div class="attribute-byline">
                <p class="author">{attribute_view_gui attribute=$node.data_map.author}</p>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.author node=$node}
                <p class="date">{$node.object.published|l10n(date)}</p>
                <div class="break"></div>
            </div>
        {/if}

        {* Image. *}
        {if $node.data_map.image.has_content}
            <div class="attribute-image">
                {attribute_view_gui attribute=$node.data_map.image align=right}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.image node=$node}
            </div>
        {/if}

        {* Intro. *}
        {if $node.data_map.intro.has_content}
            <div class="attribute-short">
                {attribute_view_gui attribute=$node.data_map.intro}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.intro node=$node}
            </div>
        {/if}

        {* Body. *}
        {if $node.data_map.body.has_content}
            <div class="attribute-long">
                {attribute_view_gui attribute=$node.data_map.body}{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.body node=$node}
            </div>
        {/if}

        {* Comments. *}
        <div class="content-control">
            <h6>{'Comments allowed'|i18n( 'design/admin/preview/article' )}:</h6>
            {if $node.data_map.enable_comments.content}
                <p>{'Yes'|i18n( 'design/admin/preview/article' )}</p>
                {else}
                <p>{'No'|i18n( 'design/admin/preview/article' )}</p>
            {/if}
        </div>

    </div>
</div>
