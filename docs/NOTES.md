# Notes

What was done and what is left open, one section per day, newest first.

## 2026-12-04

- WordPress.org approved the plugin. Released 0.6.2 as its first version there: `/prerelease-check` passed on staging, then the `v0.6.2` tag push deployed trunk, `tags/0.6.2` and the listing's assets, and made the GitHub release. The listing shows the banner, icon, screenshots and FAQ; WordPress.org holds a new version for 6 hours before sites get it.
- `trunk` brought up to `main`.
- The readme's description now starts with the GitHub and Slack links (#44, PR #45). Released through `trunk` only: the asset and readme action updated `readme.txt` in SVN's `trunk/` and `tags/0.6.2/`, no new version, and the listing showed both links within minutes. `trunk` is one commit ahead of `main` until #45 is merged.
- The 0.5.2 with two tables that was in review never reached WordPress.org, so no site there needs the move to one table.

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
