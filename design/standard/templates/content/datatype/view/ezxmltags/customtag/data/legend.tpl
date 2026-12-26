{* Shared base template of the data family: the legend of a chart with several series (the swatch is decorative, the
   name is text). Parameter: $series. *}
<ul class="exp-tag-chart__legend">{foreach $series as $lg_i => $lg_name}<li><span class="exp-tag-chart__swatch exp-tag-chart__seg--{mod( $lg_i, 8 )}" aria-hidden="true"></span>{$lg_name|wash}</li>{/foreach}</ul>
