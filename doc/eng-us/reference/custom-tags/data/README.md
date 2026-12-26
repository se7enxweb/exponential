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

## The tags (250)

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
- [Cross table](pivot_summary.md) (`pivot_summary`): A cross table of values by two categories with row and column totals, such as sales by region and quarter.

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
- [Growth rate](growth_rate.md) (`growth_rate`): Computes the change between two values: absolute, in percent and, over several years, the compound annual growth rate.
- [Uptime summary](uptime_summary.md) (`uptime_summary`): The availability of services over a period in percent with the downtime it allows, compared with a target.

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
- [Event series](event_series.md) (`event_series`): A recurring series of events with its frequency, period and place; the single dates can be listed inside, marked up as a schema.org EventSeries.
- [Venue](venue_info.md) (`venue_info`): The facts of a venue: address, capacity, rooms, parking, public transport and accessibility, marked up as a schema.org EventVenue.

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
- [Estimate](estimate.md) (`estimate`): An inline estimated value with its range or margin, such as 1.2 million (1.0 to 1.4) or 42 ± 3.
- [Checksum](checksum.md) (`checksum`): The checksum of a download, such as SHA-256, shown in full with a button to copy it.
- [Vehicle specifications](vehicle_specs.md) (`vehicle_specs`): The specifications of a vehicle: make, model, year, drive, power, consumption, range and seats, marked up as a schema.org Vehicle.
- [Country facts](country_facts.md) (`country_facts`): The key facts of a country: capital, population, area, languages, currency, calling code and time zone, marked up as a schema.org Country.
- [Language facts](language_info.md) (`language_info`): The key facts of a language: family, speakers, script, where it is spoken and its ISO code, marked up as a schema.org Language.
- [Building facts](building_info.md) (`building_info`): The facts of a building: architect, years built, height, floors, style and use, and whether it is listed.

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
- [Age](age.md) (`age`): An inline age in years computed from a date of birth or founding, so it is always current when the page is rendered.
- [Public holidays](public_holidays.md) (`public_holidays`): A list of public holidays with their dates and the regions where they apply.
- [Seasonal calendar](seasonal_calendar.md) (`seasonal_calendar`): Which months something is in season, such as fruit and vegetables or bird migration, as a table of the twelve months.

### Measures, science and statistics

- [Quantity](quantity.md) (`quantity`): An inline value with its unit, such as 42 km or 3.5 kg, machine readable as a schema.org quantitative value.
- [Unit conversion](unit_conversion.md) (`unit_conversion`): An inline value with its conversion into another unit, such as 10 km (6.2 mi) or 20 °C (68 °F), computed on the server.
- [Coordinates](geo_coordinates.md) (`geo_coordinates`): An inline latitude and longitude written in degrees, minutes and seconds, linked to a map, marked up as schema.org coordinates.
- [Chemical formula](chemical_formula.md) (`chemical_formula`): An inline chemical formula such as H2O or CO2 with the digits set as subscripts and charges as superscripts.
- [Weather report](weather_report.md) (`weather_report`): Current weather at a place: condition, temperature, wind, humidity and precipitation, as observed at a time.
- [Emissions summary](emissions_summary.md) (`emissions_summary`): The greenhouse gas emissions of an organization or product by scope, with the total and the year.
- [Financial summary](financial_summary.md) (`financial_summary`): The key financial figures of a period: revenue, operating result, net income, cash flow and the change from the year before.
- [Stock quote](stock_quote.md) (`stock_quote`): The price of a share or index at a time with its change, stated by hand from a source, such as in an investor news item.
- [Survey results](survey_results.md) (`survey_results`): The answers to one survey question as bars with their share, the number of respondents and the question asked.
- [Vote results](vote_results.md) (`vote_results`): The result of a vote or election: votes per option or candidate, their share, the turnout and whether a majority was reached.
- [Statistical figure](statistical_observation.md) (`statistical_observation`): One official statistical figure with what was measured, where, when and by whom, marked up as a schema.org Observation.
- [Energy label](energy_label.md) (`energy_label`): The EU energy efficiency class of a product from A to G with its yearly consumption, the class named in text beside the colored scale.
- [Chemical element](periodic_element.md) (`periodic_element`): The data of a chemical element: symbol, atomic number, atomic mass, group, period, category and state.
- [Celestial body](celestial_body.md) (`celestial_body`): The data of a planet, moon, star or other body: type, mass, radius, distance, orbital period and discovery.
- [Significance test](significance_test.md) (`significance_test`): The result of a statistical test: the test used, statistic, degrees of freedom, p-value, effect size and whether it is significant at the level chosen.
- [Weather forecast](weather_forecast.md) (`weather_forecast`): A forecast for the coming days with condition, highest and lowest temperature and chance of rain, entered by hand or from a source.
- [Climate table](climate_table.md) (`climate_table`): The climate of a place month by month: average high and low temperature, precipitation and sunshine hours.
- [Tide table](tide_table.md) (`tide_table`): High and low water times and heights at a place for one or more days.

### Content from the site

- [Content list](content_list.md) (`content_list`): Lists the content below a folder, newest first, filtered by content class.
- [Latest content](latest_content.md) (`latest_content`): Lists the newest content anywhere below a folder and its subfolders, such as the latest news of a site.
- [Recently updated](recently_updated.md) (`recently_updated`): Lists the content changed most recently below a folder, with the date of the change.
- [Related content](related_content.md) (`related_content`): Lists the content an object links to through its relations, such as further reading chosen by the editor.
- [Linked from](reverse_related.md) (`reverse_related`): Lists the content that links to an object, such as every article that mentions a product page.
- [Popular content](popular_content.md) (`popular_content`): Lists the most viewed content of a section of the site, from the view counter.
- [Section search](content_search.md) (`content_search`): A search field that searches only one section of the site, such as the help pages or a product catalogue.
- [Keyword index](keyword_list.md) (`keyword_list`): Lists the keywords used in content, from the keyword field, each linked to the content that carries it.
- [Content tree](content_tree.md) (`content_tree`): Shows the folders and pages below a node as a nested list, a few levels deep, such as a sitemap of a section.
- [Archive by month](content_archive.md) (`content_archive`): Lists the content below a folder grouped by the month it was published, such as a blog archive.
- [Content field](content_field.md) (`content_field`): Shows one field of another content object, such as the price of a product or the opening hours of an office, so it is kept in one place.
- [Author box](author_box.md) (`author_box`): Shows the author of a page with name, picture and short biography, from the user account, and links to their other articles.
- [Last updated](last_updated.md) (`last_updated`): States when a page or another content object was last changed, read from the content itself so it is never out of date.
- [Available translations](available_translations.md) (`available_translations`): Lists the languages a page is available in, each linked to that translation.
- [Content count](content_count.md) (`content_count`): An inline number of content objects below a folder, such as the number of recipes or open positions.
- [Content statistics](content_statistics.md) (`content_statistics`): A table of how many content objects of each class lie below a folder, such as articles, images and files.
- [Member list](member_list.md) (`member_list`): Lists the members of a user group, such as the editorial team or a club board, by name.
- [Event list](event_list.md) (`event_list`): Lists the events stored below a folder, such as the dates of a calendar, newest first.
- [A to Z index](a_to_z_index.md) (`a_to_z_index`): Lists the content below a folder alphabetically under its first letter, such as a lexicon or a staff directory.
- [Comment list](comment_list.md) (`comment_list`): Lists the comments stored below a page, oldest first, with author and date.
- [Content of a class](content_by_class.md) (`content_by_class`): Lists every content object of one class anywhere below a node, such as all products or all locations, by name.

### External data

- [Feed list](feed_list.md) (`feed_list`): Lists the newest entries of an external RSS or Atom feed, read on the server from an allowed host and cached.
- [Remote data list](data_list.md) (`data_list`): Lists records from an external JSON or CSV source as a list of label and value, read on the server from an allowed host.
- [Service status](service_status.md) (`service_status`): Shows whether services are operational, degraded, down or in maintenance, entered by hand or read from an external status source.
- [Remote record](remote_record.md) (`remote_record`): Shows the fields of one record from an external JSON source, such as the figures of a public registry entry.

### Education

- [Course](course.md) (`course`): A course with its provider, code, level, duration, language and price, marked up as a schema.org Course.
- [Syllabus](syllabus.md) (`syllabus`): The units of a course in order, each with its topics and the week or session it is taught in.
- [Lesson plan](lesson_plan.md) (`lesson_plan`): The plan of one lesson: subject, grade, duration, objectives, materials and the course of the lesson inside.
- [Learning objective](learning_objective.md) (`learning_objective`): One thing a learner can do after a unit, stated with an action verb and, if wanted, its level in Bloom's taxonomy.
- [Study program](study_program.md) (`study_program`): A degree program with its degree, duration, credits, language, start and admission, marked up as a schema.org EducationalOccupationalProgram.
- [Credential](credential_info.md) (`credential_info`): A degree, certificate or badge someone holds, with its issuer, date and an address to verify it.
- [Vocabulary list](vocabulary_list.md) (`vocabulary_list`): Words in one language with their translation and an optional example, such as for a language lesson.
- [Grading scale](grade_scale.md) (`grade_scale`): A grading scale with the grades, their names and the points or percentages needed for each.
- [Rubric](rubric.md) (`rubric`): An assessment rubric: criteria in rows, levels in columns and the description of each level in the cells.
- [Conjugation table](conjugation_table.md) (`conjugation_table`): The forms of a verb by person in one or more tenses, such as for a language course.

### People, organizations and work

- [Job posting](job_posting.md) (`job_posting`): A job offer with employer, place, type of employment, salary range and closing date, marked up as a schema.org JobPosting.
- [Occupation profile](occupation_profile.md) (`occupation_profile`): Describes an occupation: tasks, qualifications, typical salary and outlook, marked up as a schema.org Occupation.
- [Organization profile](organization_profile.md) (`organization_profile`): The key facts of an organization: legal name, founding year, headquarters, size, sector and registration, marked up as a schema.org Organization.
- [Team roster](team_roster.md) (`team_roster`): The members of a team with their roles, each as a card with name, role and contact.
- [Team member](team_member.md) (`team_member`): One member of a team roster with name, role, department and a contact address.
- [Award list](award_list.md) (`award_list`): The awards received by a person, organization or work, each with its year and the awarding body.
- [Award](award_entry.md) (`award_entry`): One award with its year, category and the body that gave it.
- [Grant](grant_info.md) (`grant_info`): States the funding of a project: funder, program, grant number, amount and period, marked up as a schema.org Grant.
- [Research project](research_project.md) (`research_project`): A research project with its lead, partners, period, status and funding, marked up as a schema.org ResearchProject.

### Books, film, music and culture

- [Book](book.md) (`book`): A book with author, publisher, year, ISBN, pages and edition, marked up as a schema.org Book.
- [Movie](movie.md) (`movie`): A film with director, year, running time, cast, country and age rating, marked up as a schema.org Movie.
- [TV series](tv_series.md) (`tv_series`): A TV series with network, years, seasons and episodes, marked up as a schema.org TVSeries.
- [TV episode](tv_episode.md) (`tv_episode`): One episode of a TV series with its season, number, air date and director, marked up as a schema.org TVEpisode.
- [Music album](music_album.md) (`music_album`): A music album with artist, label, release year, tracks and running time, marked up as a schema.org MusicAlbum.
- [Music track](music_track.md) (`music_track`): One track of an album or playlist with its number, artist and length.
- [Playlist](music_playlist.md) (`music_playlist`): A list of music tracks in order, such as a radio show or an event set, marked up as a schema.org MusicPlaylist.
- [Video game](video_game.md) (`video_game`): A video game with developer, publisher, platforms, year and age rating, marked up as a schema.org VideoGame.
- [Board game](board_game.md) (`board_game`): A board or card game with players, playing time, age, designer and publisher.
- [Artwork](artwork_info.md) (`artwork_info`): The label of an artwork: artist, year, medium, dimensions, collection and inventory number, marked up as a schema.org VisualArtwork.
- [Series](series_info.md) (`series_info`): Describes a series of books, films or events: its number of parts, years and the reading order.
- [Publication issue](publication_issue.md) (`publication_issue`): One issue of a magazine or journal with volume, number, date and pages, marked up as a schema.org PublicationIssue.
- [Archive record](archive_record.md) (`archive_record`): An archival record with its reference code, dates, extent, creator and access conditions, after ISAD(G).
- [Cast and crew](cast_list.md) (`cast_list`): The cast and crew of a production: role or function and the person, such as for a play, film or concert.

### Software and operations

- [Software application](software_application.md) (`software_application`): An application with its category, operating systems, version, license and price, marked up as a schema.org SoftwareApplication.
- [Software release](software_release.md) (`software_release`): A release of a software with version, date, stability and download, and its notes inside.
- [System requirements](system_requirements.md) (`system_requirements`): The minimum and recommended requirements of a software: system, processor, memory, disk and more.
- [API endpoint](api_endpoint.md) (`api_endpoint`): Documents one endpoint of a web API: method, path, authentication, parameters and an example response.
- [Keyboard shortcuts](shortcut_list.md) (`shortcut_list`): A table of keyboard shortcuts with their keys and what they do, with separate keys for macOS if wanted.
- [Error codes](error_codes.md) (`error_codes`): A reference table of error codes with their meaning and what to do, such as for an API or a device.
- [Dependencies](dependency_list.md) (`dependency_list`): A table of the packages a software depends on, with version constraint, license and purpose.
- [Configuration reference](config_reference.md) (`config_reference`): A reference table of configuration settings with their type, default and description.
- [File tree](file_tree.md) (`file_tree`): A directory structure as a nested list, such as the layout of an extension or a project, with optional comments.

### Sports

- [Sports team](sports_team.md) (`sports_team`): A team with its sport, league, home ground, coach and founding year, marked up as a schema.org SportsTeam.
- [Match result](match_result.md) (`match_result`): The result of a match: both teams, the score, date, venue and competition, marked up as a schema.org SportsEvent.
- [Fixture list](fixture_list.md) (`fixture_list`): The coming matches of a team or competition with date, time, opponent and venue.
- [Athlete profile](athlete_profile.md) (`athlete_profile`): The key facts of an athlete: sport, team, position, nationality, height and major achievements.
- [Race results](race_results.md) (`race_results`): The finishing order of a race with times, gaps and points, such as a marathon or a motor race.
- [Pace](pace.md) (`pace`): Computes pace and speed from a distance and a time, such as 5:15 min/km and 11.4 km/h for a 10 km run in 52:30.
- [Line-up](match_lineup.md) (`match_lineup`): The line-up of a team for a match: shirt number, player and position, with substitutes after them.
- [Medal table](medal_table.md) (`medal_table`): Gold, silver and bronze medals per country or team with the total, in the order given.
- [Records](record_list.md) (`record_list`): A list of records with the holder, the mark, the date and the place, such as club or world records.

### Health and life sciences

- [Medical condition](medical_condition.md) (`medical_condition`): Describes a condition: other names, symptoms, causes, risk factors, diagnosis and treatment, marked up as a schema.org MedicalCondition.
- [Medicine](drug_info.md) (`drug_info`): The key facts of a medicine: active substance, form, strength, prescription status and manufacturer, marked up as a schema.org Drug.
- [Exercise plan](exercise_plan.md) (`exercise_plan`): A training plan with its goal, level and frequency; the exercises are listed inside.
- [Exercise](workout_set.md) (`workout_set`): One exercise of a training plan with sets, repetitions, load and rest.
- [Diet plan](diet_plan.md) (`diet_plan`): A diet plan with its purpose, daily energy and duration; the meals or rules are listed inside.
- [Clinical trial](clinical_trial.md) (`clinical_trial`): A clinical trial with registry number, phase, condition, status, sponsor and enrollment, marked up as a schema.org MedicalTrial.
- [Species profile](species_profile.md) (`species_profile`): The profile of a species: scientific name, family, distribution, habitat, size and conservation status.
- [Chemical substance](chemical_substance.md) (`chemical_substance`): The key data of a substance: formula, CAS number, molar mass, melting and boiling point, density and hazards.
- [Gene](gene_info.md) (`gene_info`): The key data of a gene: symbol, full name, organism, chromosome location and the protein it encodes, marked up as a schema.org Gene.
- [Reference range](reference_range.md) (`reference_range`): A table of laboratory or measured values with their normal ranges, such as blood values, with values outside marked.
- [Allergen information](allergen_info.md) (`allergen_info`): Marks which of the 14 major food allergens a dish or product contains or may contain, in text and not by symbol alone.
- [Dosage schedule](dosage_schedule.md) (`dosage_schedule`): When to take which medicine: morning, noon, evening and night, with notes, such as from a medication plan.
- [Workout log](workout_log.md) (`workout_log`): A log of training sessions with date, activity, duration, distance and effort, with the totals below.

### Public sector and law

- [Public service](government_service.md) (`government_service`): A public service with the office responsible, who may apply, fees, processing time and the documents needed, marked up as a schema.org GovernmentService.
- [Legal reference](legislation_reference.md) (`legislation_reference`): An inline reference to a law or regulation and its section, such as § 5 TMG or Art. 6 GDPR, linked to its official text.
- [Public notice](public_notice.md) (`public_notice`): An official notice with its issuing authority, reference, date of publication and the period it is displayed.
- [Candidate](election_candidate.md) (`election_candidate`): A candidate in an election with party, constituency, list position, profession and age.
- [Standard](standard_reference.md) (`standard_reference`): An inline reference to a technical standard such as ISO 9001:2015 or EN 301 549, with its title and status.
- [Patent](patent_info.md) (`patent_info`): A patent with its number, title, inventors, holder, filing and grant dates and status.
- [Accessibility facts](accessibility_facts.md) (`accessibility_facts`): States the accessibility features of a place or event, such as step-free access, accessible toilets, hearing loops and sign language.
- [Product recall](recall_notice.md) (`recall_notice`): A product recall with the product, batch numbers, period sold, the hazard and what customers should do.
- [Incident report](incident_report.md) (`incident_report`): A report on an incident: what was affected, when it began and ended, impact, cause and the steps taken.
- [Maintenance window](maintenance_window.md) (`maintenance_window`): Announces planned maintenance: the services affected, start and end and the expected impact.
- [Emergency numbers](emergency_numbers.md) (`emergency_numbers`): Emergency and help numbers with what they are for, each number a link that calls it on a phone.
- [Tender notice](tender_notice.md) (`tender_notice`): A public procurement notice with the contracting authority, reference, procedure, estimated value, deadline and the place to get the documents.
- [Office holder](office_holder.md) (`office_holder`): A person in public office with the office, the term, party and predecessor and successor.

### Travel, places and weather

- [Attraction](tourist_attraction.md) (`tourist_attraction`): A place to visit with address, opening hours, admission, accessibility and website, marked up as a schema.org TouristAttraction.
- [Itinerary](travel_itinerary.md) (`travel_itinerary`): The course of a trip day by day, each stop with its place, time and activities.
- [Itinerary stop](itinerary_stop.md) (`itinerary_stop`): One stop or day of an itinerary with day, place, overnight stay and distance.
- [Flight](flight_info.md) (`flight_info`): A flight with its number, airline, departure and arrival airports and times, and terminal.
- [Transit connection](transit_connection.md) (`transit_connection`): A public transport connection with its legs: lines, departure and arrival times and changes.
- [Trail](trail_info.md) (`trail_info`): A hiking or cycling route with length, ascent, duration, difficulty, start and finish.
- [Distance table](distance_table.md) (`distance_table`): A table of distances between places, each place a row and a column, such as road distances between cities.

### Planning and decisions

- [Objective](objective.md) (`objective`): An objective with its owner and period; its key results are listed inside, with their progress.
- [Key result](key_result.md) (`key_result`): One measurable key result of an objective with start, current and target value and the progress between them.
- [Risk register](risk_matrix.md) (`risk_matrix`): A register of risks with likelihood and impact from 1 to 5, their score and the response planned; high scores are marked in text.
- [SWOT analysis](swot_analysis.md) (`swot_analysis`): Strengths, weaknesses, opportunities and threats in four labelled quadrants, as a list in narrow screens and in print.
- [RACI matrix](raci_matrix.md) (`raci_matrix`): Who is responsible, accountable, consulted and informed for each task, with the letters explained for screen readers.
- [Decision record](decision_record.md) (`decision_record`): Records a decision: its status, date, the people deciding, the context, the options considered and the consequences inside.
- [Meeting minutes](meeting_minutes.md) (`meeting_minutes`): The minutes of a meeting: date, place, chair, attendees and apologies; agenda items, decisions and action items go inside.
- [Action item](action_item.md) (`action_item`): A task agreed in a meeting or plan with the person responsible, the due date and its status.
- [Cost breakdown](cost_breakdown.md) (`cost_breakdown`): How a total amount is made up of its items, with each share and the total, such as the cost of a project.
- [Budget and actual](budget_vs_actual.md) (`budget_vs_actual`): Planned against actual amounts per item with the difference, over-runs marked in text.
