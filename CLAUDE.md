# NHR Post Insights — project notes

Slug `nhrrob-post-insights` · display name "NHR Post Insights – Post Views Counter & Privacy-Friendly Analytics" (brand, then the words people search for, as in Secure) · menu label **Post Insights** (Tools → Post Insights; never "NHR" in the UI).

Public repository, version 0.x, on WordPress.org since 0.6.2 (2026-12-03), <https://wordpress.org/plugins/nhrrob-post-insights/>. `.ai/PRD.md` holds the scope and what was left out on purpose: read it before proposing a feature, and ask Robin before building one it does not list.

**Read first:** `docs/DECISIONS.md` records why things are built this way and whether each choice can be undone. A pull request that adds a tool, script, check, dependency or rule adds a row there in the same pull request. One that reverses a decision changes its row rather than deleting it: strike the old row and add a new one.

## Issues

- **Start from an issue labelled `help wanted`.** Robin adds that label after checking an issue: it is wanted and ready to build. An issue without it is still an idea, often one an AI tool suggested, and may change or be closed, so ask on the issue before starting. Every new issue without `help wanted` gets `needs-triage` on its own (`.github/workflows/triage.yml`).
- **Pull requests go into `dev`.** A release takes `dev` into `main`, the default branch, which is tagged.
- **Reviews:** with the shared `review-pr` skill; this repo's branch, blockers and commands are under "Reviews" below. Robin merges.
- **Issues close at release, not at the merge.** On the merge into `dev`, each issue the pull request closes ("Closes #N") stays open and gets `merged-to-dev` in place of `help wanted` and `needs-triage`, on its own (`.github/workflows/merged-to-dev.yml`). When something can only be checked on a live site, the issue also gets an "After release" checklist. The release closes it ("Releases", step 4).

## Rules that are specific to this plugin

1. **Nothing identifies a visitor.** No cookie, nothing in the browser's storage, no IP address, no user agent and no full referrer address is stored. A referrer is reduced to its host by `Visit::host()` before it reaches the database, and of a tagged link only `utm_source` is kept.
2. **Nothing leaves the site.** The plugin makes no outside request, on the front end or in the dashboard.
3. **The two tracking routes are open to everyone**, because a visitor has no nonce that survives a page cache. All they can do is add to a counter of a published, public post, and they answer `204` whatever happened. Keep it that way: no route that is open may read anything or write anything else.
4. **Counting happens in the browser**, in `assets/tracker.js`, so it works behind a page cache. PHP never counts a view while building a page.
5. **The script is not loaded for someone who can edit posts**, and `Visit::is_bot()` drops crawlers on the server.
6. **`GET /stats` is behind `Rest::can_view()`** (default `manage_options`, filter `nhrrob_post_insights_capability`), with the REST nonce.
7. **The screen is a React app in the style of my other plugins** (`.ai/DESIGN.md`, `docs/design/README.md`): `@wordpress/scripts` only, no component, icon or chart library. One accent, teal. Light and dark theme.
8. **Identifiers**: namespace `NHRRob\PostInsights\`, class `NHRRob_Post_Insights`, constants `NHRROB_POST_INSIGHTS_*`, option, table and hook prefix `nhrrob_post_insights_`, CSS and HTML id prefix `nhrrob-post-insights-`, CSS tokens `--ir-*`, REST namespace `nhrrob-post-insights/v1`, JS globals `nhrrobPostInsights` (front end) and `nhrrobPostInsightsApp` (dashboard), text domain `nhrrob-post-insights`.
9. **This repository is public.** Pricing, competitor research, positioning, plans for paid features and private links stay out of it: its code, docs, issues and pull requests. They are kept privately, never here.
10. **The admin CSS stays on its own screen.** It loads only on Tools → Post Insights, and every selector starts with a `nhrrob-post-insights-` class, except the six dark-theme rules that paint `html`, `body` and `#wpfooter` behind the app (`docs/DECISIONS.md`).

## Layout

```
nhrrob-post-insights.php   main class, constants; Installer and Rest always, Admin in the dashboard, Tracker on the front end
uninstall.php              drops the table (and the two tables of 0.5 and before) and deletes the option, per site
includes/
  Installer.php    the one table, created on activation and when DB_VERSION changes; moves in the rows of the 0.5 tables once
  Visit.php        which visits count: is_bot(), host(), seconds(), counts()
  Store.php        add_view(), add_seconds(), stats(), posts()
  Filters.php      the dashboard's filters: type, from, to, search; sanitized, the range they resolve to, the WHERE of a read
  Tracker.php      enqueues assets/tracker.js on a single post or page, for visitors
  Rest.php         POST /view and /time (open), GET /stats and /posts (gated)
  Columns.php      the columns and tiles an add-on declares
  Read.php         stable reads for other plugins: totals, popular, hosts, referrals
  Admin.php        Tools → Post Insights: mount point, enqueue, boot data, Plugins row link, old address redirect
assets/tracker.js  reports the view and the time in view; plain script, not built
admin/src/         React source: index.js, app.js, api.js, format.js, sources.js (a referrer's kind), components/ (AppShell, Filters, ui, DayChart, toasts), screens/ (Overview, Posts, Post, Referrers), style.scss
docs/design/       which design was chosen and where its mockups are; not shipped
docs/wporg/        icon.html and banner.html, the sources of the WordPress.org icon and banners; render.mjs (Playwright) writes them to .wordpress-org/
.wordpress-org/    WordPress.org listing: icon, banners, screenshot-1 to 5 (captioned in readme.txt's == Screenshots ==); not shipped
admin/build/       compiled output (committed, ships)
tests/             PHPUnit + WP_Mock
.claude/settings.json      turns on the shared `nhrrob` Claude Code marketplace (`nhrrob/.github`) and its release skill; not shipped
.github/workflows/php.yml   PHPCS, then per PHP version: syntax, unit tests, smoke test
.github/workflows/plugin-check.yml  WordPress.org's Plugin Check on the zip's files, on every pull request
.github/workflows/triage.yml       a new issue without `help wanted` gets `needs-triage`
.github/workflows/merged-to-dev.yml  on the merge into `dev`, the issues a pull request closes get `merged-to-dev`
.github/workflows/deploy-on-pushing-a-new-tag.yml  a new tag (v<version>) sends that version, with .wordpress-org/, to WordPress.org (10up deploy action); as in Secure
.github/workflows/deploy-readme-asset-on-pushing-on-trunk.yml  a push to the `trunk` branch updates only readme.txt and .wordpress-org/ on WordPress.org; as in Secure
.github/ci/smoke.php        calls every GET route inside a real WordPress, fails on any PHP notice
```

## Stored data

| Where | Holds |
|---|---|
| table `{prefix}nhrrob_post_insights` (`Installer::table()`) | `day`, `post_id`, `kind`, `item`, `views`, `seconds`, one row per day, post, kind and item. Kind `post` (`Installer::POST`): the post's views and seconds of the day, `item` empty. Kind `host` (`Installer::HOST`): views from one referring site, its host in `item`. Every read names its kind. |
| option `nhrrob_post_insights_db_version` | the layout version of the table, autoloaded (read on every request). 3 since 0.6.0: one table; the rows of the 0.5 tables `_daily` and `_referrers` are moved in once and those tables dropped |

One table is the rule for this plugin and any add-on: another plugin keeps its counters in this table under a kind of its own (at most 16 characters), never in a table of its own.

A day is the site's own date (`current_time()`). Average time is `seconds / views` of the same rows.

## REST routes (`nhrrob-post-insights/v1`)

- `POST /view`: `post`, `referrer`, `source` → `204`. Counts one view today, and where it came from: `source` (the address's `utm_source`) when it is usable, else the referring host when it is another site (`Visit::source()`).
- `POST /time`: `post`, `seconds` → `204`. Adds seconds, at most `Visit::MAX_SECONDS` per request.
- Filters, on both GET routes: `type` (a public post type that is counted, empty for all), `from` and `to` (Y-m-d; a custom range used only when both are given and in order, ending today at the latest and spanning at most `Filters::MAX_DAYS`, otherwise `days` applies). On `/posts` also `search` (words in the title, at most 100 characters). An unknown value is ignored, never an error. Category, tag and author filters are planned as free (`.ai/PRD.md`).
- `GET /stats?days=30&post=0`: `days` (each with `day`, `views`, `seconds`, empty days included), `views`, `seconds`, `direct` (views with no referrer: the views less the referred views, never below zero), `read` (posts with a view), `posts` (top 50), `referrers` (top 50), `previous` (the same number of days right before: `views`, `seconds`, `direct`, `read`, and `referrers` as views by host for the hosts listed; null for all time). `days=0` is all time, from the first day with a view. `post` narrows every number to one post; 0 is the whole site.
- `GET /posts?days=30&orderby=views&order=desc&page=1`: one page (`Store::PER_PAGE`, 20) of every published, public post, also those without a view: `posts` (each with `id`, `title`, `link`, `edit`, `date`, `views`, `seconds`, `before` (views in the days right before, null for all time), `extra`), `total`, `pages`. `orderby` is `title`, `date`, `views` or `average`. Behind `Rest::can_view()`.

## Hooks for an add-on

- class `Read`, for other plugins and themes that only read: `totals( $post_id )` (views, seconds, all time), `popular( $min, $limit )` (post IDs), `hosts( $from, $to )` (host => views), `referrals( $post_ids )` (post_id, day, host, views). They never query the table themselves, so its layout can change; keep these arguments and answers stable, and migrate the data in `Installer` when the layout changes.
- table `Installer::table()`: an add-on writes and reads rows of its own `kind` there (`Filters::where()` gives the days and the post; add the kind). Uninstalling this plugin drops it.
- filter `nhrrob_post_insights_capability`: who may see the numbers.
- filter `nhrrob_post_insights_counts`: whether views of a post are counted.
- action `nhrrob_post_insights_view`: after a view was counted, with the post ID and the referring host.
- filter `nhrrob_post_insights_stats`: the numbers before they go to the app, with the days, the post (0 for the whole site) and the resolved filters (`from`, `to`, `type`, `search`, and `custom`: whether the days are a custom range), so an add-on's tiles can follow a custom range or a type. An add-on's tile values go in `extra`, by key; one post's screen shows no add-on tiles.
- filter `nhrrob_post_insights_columns`: `[ 'columns' => [...], 'tiles' => [...] ]`, each entry `key`, `label`, `kind` (`number`, `time` in seconds, or `text`). `Columns::get()` drops a malformed entry and passes the rest to the app as `nhrrobPostInsightsApp.extra`.
- filter `nhrrob_post_insights_posts`: the rows of one page of `GET /posts`, with the days and the resolved filters; fill a declared column in each row's `extra`, by key. Only that page's rows, so an add-on never loads every post.
- action `nhrrob_post_insights_enqueue`: on the app's screen only, after the app's script (handle passed). Enqueue the add-on's script here, depending on `wp-hooks` and `wp-element`; the app starts on `DOMContentLoaded`, so a footer script is in time.
- JS filter `nhrrobPostInsights.screens`: the left menu's screens, `[ { id, label, component } ]`, optionally `group` (a heading above the add-on's items) and `icon` (an element; without it a placeholder icon). A screen gets the same props as Overview (`data` of `/stats`, `range`, `against`, `query`, `extra`, `onNavigate`, `onOpen`). An entry without an id, label or component, or with an id already used, is dropped.
- JS filter `nhrrobPostInsights.postTabs`: the tabs of one post's screen, `[ { id, label, component } ]`, with the post as the second argument. The first tab is the post's own numbers; a tab gets the screen's props (`data`, `post`, `range`, `against`, `query`). One tab shows no tab bar.

## Commands

```
npm run build               # admin/build
npm run lint:js
composer phpcs
composer test:unit
```

After a change to `admin/src`, run the lint and the build and commit `admin/build`.

## Releases

A release follows the shared `plugin-release` skill from the `nhrrob` Claude Code marketplace (`nhrrob/.github`), turned on in `.claude/settings.json`: the release gate, the version on `dev`, a "Release x.y.z" pull request from `dev` into `main`, the tag `v<version>` (its push deploys to WordPress.org and makes the GitHub release), `trunk` and `dev` brought up to `main`, and the `merged-to-dev` issues closed. Nothing is tagged on a version change. To change only the readme or the listing's images between releases, push to `trunk`; that workflow stops when any other file changed.

### Release gate

What this plugin adds to the skill's gate:

- `~/Sites/nhrrob-staging/bin/prerelease-check nhrrob-post-insights` passes, with Tools → Post Insights among the screens it opens.
- When `Installer` or `DB_VERSION` changed: on nhrrob-dev.test, the copy from the 0.5 tables, both a working copy and a failing one that is tried again, and `uninstall.php` dropping the table and option.
- When `assets/tracker.js` or `Rest` changed: a visitor's page view and time are counted, and `GET /stats` answers 401 to a visitor and 200 to an administrator.
- When `admin/src` changed: Tools → Post Insights in light and dark, with no console errors.

The blog (`nhrrob/nazmulrobin_blog`) requires the plugin by these tags with Composer, so a release reaches it in Dependabot's next pull request.

## Reviews

A pull request is reviewed with the shared `review-pr` skill from the `nhrrob` Claude Code marketplace (`nhrrob/.github`, turned on in `.claude/settings.json`). Robin merges. What this repo adds:

- **Branch:** pull requests go into `dev`. Merging into `dev` leaves the issue open until the release.
- **Blockers:** anything a visitor could be identified by (cookies, storage, IP, user agent, a full referrer), an outside request, the two open tracking routes (`POST /view` and `/time`), the gate on `GET /stats` and `/posts` (`Rest::can_view()`), `Installer` (creating, migrating or dropping a table), `uninstall.php`, and anything that runs on every request.
- **Commands:** `npm run lint:js`, `npm run build`, `composer phpcs` and `composer test:unit`.
- **A "no"** is recorded in `.ai/PRD.md` and `docs/DECISIONS.md`.
- Look for anything that could store data about a visitor or lose counted views.
