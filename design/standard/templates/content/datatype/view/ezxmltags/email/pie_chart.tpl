{* Library tag pie_chart in e-mail: a static form without script or SVG. *}
<div class="exp-tag-data exp-tag-data--chart">{if $customtag.attr.title|ne( '' )}<p><strong>{$customtag.attr.title}</strong></p>{/if}{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='table' layout='single' style=$customtag.value.style dataonly=true()}{$content}</div>
