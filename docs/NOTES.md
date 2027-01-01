# Notes

What was done and what is left open, one section per day, newest first.

## 2027-01-02

- 0.7.0: visits from links tagged with `utm_source` (#66). Checked on nhrrob-dev.test: a tag, a tag with a referrer, a referrer only and a junk tag each count once, in the right row.

## 2026-12-17

- Closed #4: no count of separate readers, views and time only. `.ai/PRD.md` no longer lists it as decided for a daily salted hash.
- `.ai/skills/review_pr.md` gave way to the shared `review-pr` skill in `nhrrob/.github`; this plugin's branch, blockers and commands are under "Reviews" in `CLAUDE.md`.
- 0.6.4 was tagged before `prerelease-check` ran on nhrrob-staging.test; it was run after the release and passed. The release steps now come from the shared `plugin-release` skill (`nhrrob/.github`), which has that check in its gate, and `CLAUDE.md` keeps this plugin's own Release gate.
- Moved to NHR Secure's flow (#52): pull requests into `dev`, the `merged-to-dev` label and workflow, CI on pull requests into `dev`, and the release steps in `CLAUDE.md` now go through `dev` and end by closing the released issues. Took in #43's status update: the plugin is on WordPress.org since 0.6.2.
- Brought `main` into `dev`: #48, #49, #50, #57 and #58 had gone into `main` while `dev` held #54 and #55. The two review skills became one: `dev`'s flow (pull requests into `dev`, issues closed at release, #52) with `main`'s blocker list and commands. `triage.yml` starts working once `dev` is released into `main`, the default branch.
- Trimmed #50's decision log: dropped the row that recorded the logging rule inside the log, put the intro back to one sentence (the rule is in `CLAUDE.md`), and left "Who" empty on the twelve rows whose reason was never recorded, since it isn't known who decided them.

## 2026-12-16

- Added `.ai/skills/review_pr.md`, adapted from NHR Social Share's, for the first outside pull requests (#48, #49, #50). Its blocker list follows this plugin's rules: visitor privacy, outside requests, the open tracking routes, the `/stats` gate, `Installer`, `uninstall.php` and anything run on every request.

## 2026-12-04

- WordPress.org approved the plugin, and 0.6.2 was released there as its first version on 2026-12-03 (the `v0.6.2` tag deployed `trunk`, `tags/0.6.2` and the listing assets). The 0.5.2 with two tables that was in review never reached WordPress.org, so no site there needed the move to one table; only the blog did.
- The WordPress.org listing's name and tags now say what a user searches for: "Post Views Counter & Privacy-Friendly Analytics" after the brand, and `stats` and `cookieless` in place of `referrers` and `privacy`. The readme and its tags reach the listing with a push to `trunk`; the `Plugin Name` header goes out with the next release.
- Brought in `trunk`'s readme commit (GitHub and Slack links at the top of the description), which `main` did not have, so pushing `main` to `trunk` keeps it.
- The push to `trunk` did not update the listing: the readme workflow stops when a file other than the readme and assets changed, and the `Plugin Name` header had. Released as 0.6.3 instead, which carries the name and the tags.

## 2026-11-30

- Plugin Check warned that `$select` reached `$wpdb->query()` unescaped in `Installer::migrate()`. It was one of two fixed strings, never input; each `INSERT … SELECT` is now written out whole. The rows moved from the 0.5 tables are the same before and after.
- `/wporg-ready` before replying to the review: the canvas mockups and the paid-screens part of `.ai/DESIGN.md` are kept privately now, `package.json` ships in the zip, and `CLAUDE.md` gained rules 9 and 10. The dark-theme rules on `html`, `body` and `#wpfooter` stay and are explained to the reviewer.

## 2026-11-29

- Added `.wordpress-org/blueprints/blueprint.json` (#42), the same shape as the other NHR plugins: it installs the plugin from WordPress.org by its slug, logs in and opens Tools → Post Insights. The slug resolves only once the plugin is listed there.
- CI: `setup-php` could not set up WP-CLI on some PHP versions, so `php.yml` now downloads it in its own step.

## 2026-11-25

- 0.6.1: adopted the NHR UI contract (shared `--nhr-*` tokens with the old values as fallback, `nhr-app` class, `window.nhrUi.theme`, `nhr_admin_parent_menu`). The screen looks the same when nothing sets them.
- 0.6.2, after the WordPress.org review: `Installer` keeps its version only once the table exists, so a failed create is tried again on the next `init`. The readme's `== Section ==` headings get a blank line after them.
- The review also said the primary key passes InnoDB's 767-byte limit on old MySQL. It doesn't: 767 bytes is the limit of one column in an index (`varchar(191)` utf8mb4 is 764), the key over all its columns may be 3072 (MyISAM 1000). The table was created on MySQL 5.5, 5.6 and MariaDB 10.1 with `innodb_large_prefix` off (Antelope, Compact) and on 5.7 and MariaDB 10.2, in Docker; a single `varchar(192)` key failed on the first three.

## 2026-11-24

### Where things stood

0.5.2 was in review on WordPress.org. The counts were in two tables,
`_daily` and `_referrers`.

### What was done

- 0.6.0: one table, `{prefix}nhrrob_post_insights`, with a `kind` per row
  (`post`, `host`) and an `item` (empty, or the host). `Installer` moves the
  rows of the two old tables in on the first load after the update and drops
  them. Every read in `Store` names its kind. Another plugin can keep its own
  kind of counter in the same table. See [DECISIONS.md](DECISIONS.md).
- Checked on the dev site: the old rows moved over with the same sums, the
  old tables are gone, `/stats` and `/posts` answer as before, and the smoke
  test passes.

- Robin chose to keep one table (no tables would mean racy counts and slow
  dashboards on post meta), and asked for read functions so the blog and
  NHR Social Share stop querying the table: `Read` in 0.6.0.

### Left open

- The submitted 0.5.2 still has two tables. After approval, release 0.6.0
  to WordPress.org as usual.

### Release on a tag

- The tag push now also makes the GitHub release (a second job in
  `deploy-on-pushing-a-new-tag.yml`), so a release is only `git tag` and
  `git push` of the tag. Robin's request, the same in every plugin.
