# The data family of the custom tag library

Tags that present data and content: charts and tables from typed data or from an external source, figures and
progress, structured content with schema.org (questions, instructions, recipes, events, datasets ...), dates and
times, and lists of the site's own content. Every tag is a library tag of the kernel (`settings/content.ini`,
`Family=data`, `Since=6.0.15`); the format is in the [custom tag definition reference](../../custom-tag-definition.md).

## Data in an attribute

Chart and table tags read their rows from the `data` attribute: rows separated by `;`, the label of a row before
`=`, its values separated by `,`.

```
Jan=12,8;Feb=18,9;Mar=9,11
```

`series` names the value columns (`2025,2026`), `unit` is printed after each value. A value that is not a number
counts as 0 in the chart and is shown as written in the table.

## Data from a source

The same tags read a JSON, CSV or RSS/Atom address given in `source`, on the server, through
`fetch( 'customtag', 'data', hash( 'url', ..., 'format', 'json', 'path', 'data.items' ) )`:

- `format`: `json`, `csv` (header row; comma, semicolon or tab) or `feed` (RSS 2.0, Atom);
- `path`: for JSON, the dotted path to the list inside the document (`data.items`, `results`);
- `label_field` and `value_fields`: the columns used as label and values (default: the first column and the rest).

Nothing is read until an administrator lists the host in `content.ini`:

```ini
[CustomTagDataSettings]
AllowedHosts[]=data.example.org
AllowedHosts[]=*.statistics.example.net
```

Only https addresses are read (`AllowHttp`), never a host that resolves to a private or reserved address
(`AllowPrivateAddresses`), within `Timeout` seconds and `MaxBytes` bytes, without following redirects. A good answer
is kept for `CacheTTL` seconds on the cluster file handler, so every node shares it; when the source fails, the last
good answer is shown with a note, and without one the tag says that the data could not be loaded. A chart then states
when the data was read ("Data as of").

## Content from the site

The content tags (`content_list`, `related_content`, `content_tree` ...) use the kernel's fetch functions, so they
show only what the reader may read and are cached with the page's view cache like any other content.

## Accessibility, styles and outputs

- Charts are server-side SVG marked decorative; their numbers are always in a table below them ("Show the data")
  or in the chart's own legend, so the chart is never the only form of the data.
- Styles use the design tokens of `customtags.css` and the family's `customtags/data.css`, in light and dark mode,
  with `prefers-reduced-motion` respected. No inline CSS, no inline script.
- Scripts are vanilla modules loaded only by the tags that need them, and the tags read well without them.
- E-mail gets static forms: charts become their tables, interactive tags the shared fallback.

## The tags (100)

### Charts

- [Bar chart](bar_chart.md) (`bar_chart`): Compares values across categories as bars, one or more series, side by side or stacked.
- [Line chart](line_chart.md) (`line_chart`): Shows how one or more values change over an ordered sequence such as time.
- [Pie chart](pie_chart.md) (`pie_chart`): Shows how parts make up a whole, as a pie, a donut, a grid of squares or one segmented bar.
- [Sparkline](sparkline.md) (`sparkline`): A word-sized line chart inside a sentence that shows the trend of a few values.
- [Scatter plot](scatter_plot.md) (`scatter_plot`): Shows the relation between two measures as points, with an optional third measure as the size of the point.
- [Histogram](histogram.md) (`histogram`): Shows how a list of values is distributed by counting them into equal ranges.
- [Waterfall chart](waterfall_chart.md) (`waterfall_chart`): Shows how a starting value is changed by a series of increases and decreases to its end value.
- [Funnel chart](funnel_chart.md) (`funnel_chart`): Shows how many remain at each stage of a process, such as visitors who become customers.
- [Pareto chart](pareto_chart.md) (`pareto_chart`): Shows causes as columns from largest to smallest with their running share, to find the few that matter most.
- [Slope chart](slope_chart.md) (`slope_chart`): Compares each category at two points, such as two years, with a line from the first value to the second.
- [Population pyramid](population_pyramid.md) (`population_pyramid`): Shows two groups by age band as bars to the left and right of a middle line.
- [Survey scale chart](likert_chart.md) (`likert_chart`): Shows answers on an agreement scale as bars that spread left for disagreement and right for agreement.
- [Box plot](box_plot.md) (`box_plot`): Summarizes distributions by their minimum, quartiles, median and maximum, one box per category.
- [Candlestick chart](candlestick_chart.md) (`candlestick_chart`): Shows the opening, highest, lowest and closing value of a price for each period.
- [Range chart](range_chart.md) (`range_chart`): Shows the span from a low to a high value for each category, such as daily temperatures.
- [Heat map](heatmap.md) (`heatmap`): Shows a grid of values with cells shaded from the smallest to the largest value.
- [Gantt chart](gantt_chart.md) (`gantt_chart`): Shows tasks of a plan as bars from their start to their end on one time scale.
- [Venn diagram](venn_diagram.md) (`venn_diagram`): Shows how two groups overlap: the members of each group and of both.
- [Bullet chart](bullet_chart.md) (`bullet_chart`): Shows one measure against its target and against bands for poor, satisfactory and good.
- [Organization chart](org_chart.md) (`org_chart`): Shows the structure of an organization as a tree of boxes drawn from a nested list.

### Tables

- [Data table](data_table.md) (`data_table`): A table of rows and columns from typed data or a source, which readers can sort and filter.
- [Property list](key_value_table.md) (`key_value_table`): A list of properties and their values, such as the specification of a device.
- [Decision matrix](decision_matrix.md) (`decision_matrix`): Scores options against weighted criteria and shows the weighted total of each option.
- [Frequency table](frequency_table.md) (`frequency_table`): Lists categories with their counts and computes the share and the cumulative share of each.
- [Change table](change_table.md) (`change_table`): Compares a before and an after value per row and computes the change and the change in percent.
- [Summary statistics](summary_statistics.md) (`summary_statistics`): Computes the count, sum, mean, median, minimum, maximum and standard deviation of a list of values.
- [Data dictionary](data_dictionary.md) (`data_dictionary`): Describes the fields of a dataset or a form: name, type, whether it is required, and what it means.
- [Standings table](standings_table.md) (`standings_table`): The standings of a league or competition: rank, team, games played, won, drawn, lost and points.
- [Timetable](timetable.md) (`timetable`): A grid of times and days with what happens in each slot, such as classes, shifts or opening slots.
- [Conversion table](conversion_table.md) (`conversion_table`): Lists values in one unit next to their equivalents in another unit, computed with a factor.
- [Compatibility matrix](compatibility_matrix.md) (`compatibility_matrix`): Shows which versions or products work together, with supported, partly supported and not supported marks.
- [Ranking](ranking_list.md) (`ranking_list`): An ordered list of entries by rank with their score, such as a top ten or a leaderboard.
- [Benchmark results](benchmark_results.md) (`benchmark_results`): Compares measured results of systems or versions as bars, stating whether higher or lower is better.

### Figures and progress

- [Statistic](stat.md) (`stat`): One figure with its label and source, such as a population or a share, typed or read from a data source.
- [Key figures](key_figures.md) (`key_figures`): A group of statistics shown side by side, such as the main facts of a report.
- [Performance indicator](kpi_card.md) (`kpi_card`): A key performance indicator with its current value, target and change from the previous period.
- [Trend indicator](trend_indicator.md) (`trend_indicator`): An inline change in percent with an arrow that says whether a value went up or down.
- [Counting figure](count_up.md) (`count_up`): A figure that counts up from zero when it comes into view, then stays as the final value.
- [Progress bar](progress_bar.md) (`progress_bar`): Shows how far a task or project has come, as a bar with the percentage in words.
- [Goal progress](goal_progress.md) (`goal_progress`): Shows an amount reached against a goal, such as funds raised or signatures collected, with the share and what remains.
- [Gauge](gauge.md) (`gauge`): Shows one value on a scale from a minimum to a maximum, as a half-circle dial with the value in words.
- [Ratio](ratio.md) (`ratio`): An inline share such as 3 of 4, computed into a percentage in the sentence.
- [Comparison figure](versus_stat.md) (`versus_stat`): Compares two figures side by side, such as this year against last year or one option against another.
- [Difficulty level](difficulty_level.md) (`difficulty_level`): Shows a level on a short scale, such as the difficulty of a recipe, a hike or a course.
- [Running counter](rate_counter.md) (`rate_counter`): An estimate that grows at a known rate per second from a starting value, such as energy used since the year began.
- [Word cloud](word_cloud.md) (`word_cloud`): Shows terms sized by their weight, such as the most frequent words of answers, with the weights in words.

### Questions, instructions and recipes

- [Frequently asked questions](faq.md) (`faq`): A list of questions and answers, marked up as a schema.org FAQ page for search engines.
- [Question and answer](faq_item.md) (`faq_item`): One question with its answer inside a list of frequently asked questions; the reader opens the answer.
- [Instructions](howto.md) (`howto`): Step-by-step instructions with total time, cost and the supplies and tools needed, marked up as a schema.org HowTo.
- [Instruction step](howto_step.md) (`howto_step`): One step of a set of instructions, with an optional short name; numbered in the order of the steps.
- [Instruction tip](howto_tip.md) (`howto_tip`): A tip that belongs to a set of instructions, such as a shortcut or a warning about a common mistake.
- [Supply](howto_supply.md) (`howto_supply`): Something used up by a set of instructions, such as paint or screws, with the amount needed.
- [Tool](howto_tool.md) (`howto_tool`): A tool needed for a set of instructions and not used up, such as a drill or a ladder.
- [Recipe](recipe.md) (`recipe`): A recipe with times, servings, category and cuisine; ingredients and steps go inside, marked up as a schema.org Recipe.
- [Ingredient](recipe_ingredient.md) (`recipe_ingredient`): One ingredient of a recipe with its amount, such as 200 g flour.
- [Nutrition facts](nutrition_facts.md) (`nutrition_facts`): The nutrition facts of a serving: energy, fat, carbohydrates, sugar, protein, fiber and salt.
- [Question with answers](question_answer.md) (`question_answer`): A question asked by a reader with the answers given to it, marked up as a schema.org question and answer page.
- [Answer](qa_answer.md) (`qa_answer`): One answer to a question, with its author, date and votes; an accepted answer is marked as such.

### Events and schedules

- [Event](event.md) (`event`): An event with its dates, place, organizer and status, marked up as a schema.org Event.
- [Agenda](agenda.md) (`agenda`): The program of an event or meeting, with its sessions in order of time.
- [Agenda item](agenda_item.md) (`agenda_item`): One session of an agenda with its time, title, speaker and room.

### Editorial notes and fact checks

- [Fact check](claim_review.md) (`claim_review`): Reviews a claim and states a verdict such as true, misleading or false, marked up as a schema.org ClaimReview.
- [Correction notice](correction_notice.md) (`correction_notice`): States that an article was corrected, when, and what was wrong, as a schema.org correction comment.
- [Update note](update_note.md) (`update_note`): States that an article was updated after publication, when, and what was added or changed.
- [Review date](last_reviewed.md) (`last_reviewed`): States when the content was last checked by an expert, and by whom, such as for medical or legal pages.
- [Methodology note](methodology_note.md) (`methodology_note`): Explains how data was gathered: the method, the period, the sample size and the margin of error.
- [Live blog](live_blog.md) (`live_blog`): Running coverage of an event with timed updates, newest first, marked up as a schema.org LiveBlogPosting.
- [Live blog update](live_blog_update.md) (`live_blog_update`): One timed update of a live blog with an optional headline.

### Data publishing and citation

- [Dataset](dataset.md) (`dataset`): Describes a published dataset with its license, coverage, version and keywords, marked up as a schema.org Dataset.
- [Data download](data_download.md) (`data_download`): A file of a dataset to download, with its format and size, marked up as a schema.org DataDownload.
- [Data source](data_source.md) (`data_source`): Names the source of the data shown nearby, with its publisher, address and the date it was retrieved.
- [Document information](document_metadata.md) (`document_metadata`): The metadata of a document: identifier, version, status, language, author and dates.
- [License notice](license_info.md) (`license_info`): States under which license a work may be reused, who holds the rights, and links the license text.
- [Persistent identifier](persistent_identifier.md) (`persistent_identifier`): An inline DOI, ORCID, ISBN, ISSN, ROR or Handle identifier, linked to its resolver where there is one.
- [Citation suggestion](cite_this.md) (`cite_this`): Gives readers a ready citation of the page in APA, MLA or Chicago style, with a button to copy it.

### References and glossaries

- [Bibliography](bibliography.md) (`bibliography`): A numbered list of works cited or recommended, each entry with its author, title, year and publisher.
- [Bibliography entry](bibliography_entry.md) (`bibliography_entry`): One work in a bibliography: author, title, container, year, publisher, pages, DOI and address.
- [Reading list](reading_list.md) (`reading_list`): A curated list of further reading with a short introduction, such as books and articles on a topic.
- [Glossary](glossary.md) (`glossary`): A list of terms with their definitions, marked up as a schema.org DefinedTermSet.
- [Glossary entry](glossary_entry.md) (`glossary_entry`): One term of a glossary with its definition, abbreviation and other names.
- [Defined term](defined_term.md) (`defined_term`): Marks the place in the text where a term is defined, optionally linked to its glossary page.

### Dates, times and history

- [Timeline](timeline.md) (`timeline`): A sequence of dated events along a line, such as the history of a company or a project.
- [Timeline entry](timeline_entry.md) (`timeline_entry`): One dated event of a timeline with a title; the date may be a year, a day or a span.
- [Changelog](changelog.md) (`changelog`): The history of versions of a product with what each version added, changed, fixed or removed.
- [Changelog entry](changelog_entry.md) (`changelog_entry`): One version in a changelog with its date and kind of change; the changes are listed inside.
- [Roadmap](roadmap.md) (`roadmap`): The planned course of a product or project, with items marked planned, in progress, done or cancelled.
- [Roadmap item](roadmap_item.md) (`roadmap_item`): One item of a roadmap with its status and target period.
- [Countdown](countdown.md) (`countdown`): Counts down the days, hours, minutes and seconds to a date and time, and says when it has passed.
- [Date](formatted_date.md) (`formatted_date`): An inline date written in the reader-facing format of the site language, machine readable for search engines.
- [Relative time](relative_time.md) (`relative_time`): An inline point in time that reads as "3 days ago" or "in 2 hours" for the reader, with the exact time kept.
- [Local time](local_time.md) (`local_time`): An inline date and time given in UTC and shown in the time zone of each reader.
- [Date range](date_range.md) (`date_range`): An inline span from a start date to an end date, written compactly and machine readable.
- [Duration](duration.md) (`duration`): An inline length of time such as 1 h 30 min, machine readable as an ISO 8601 duration.
- [World clock](world_clock.md) (`world_clock`): Shows the current time in several places at once, such as the offices of a company.
- [Month calendar](date_calendar.md) (`date_calendar`): A calendar of one month with marked days, such as opening days, deadlines or school holidays.
- [Elapsed time](elapsed_time.md) (`elapsed_time`): Shows how long ago something began, in years or days, such as the age of a company or a record streak.
- [Deadline notice](deadline_notice.md) (`deadline_notice`): States a deadline and whether it is open, closing soon or closed, such as for applications or comments.
- [Broadcast schedule](broadcast_schedule.md) (`broadcast_schedule`): The program of a TV or radio channel or a live stream for a day, with its shows in order of time.
- [Broadcast](broadcast_item.md) (`broadcast_item`): One show in a broadcast schedule with its start time, title, episode and whether it is live.

### Measures, science and statistics

- [Quantity](quantity.md) (`quantity`): An inline value with its unit, such as 42 km or 3.5 kg, machine readable as a schema.org quantitative value.
