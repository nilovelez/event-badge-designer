# Event Badge Designer: instructions for agents

WordPress plugin to design printed badges for an event's attendees (from CampTix or a CSV file) in wp-admin, with a print-ready PDF generated in the browser.

This file is the single source of working rules for any agent or person picking up the project. `CLAUDE.md` only imports it. Read `HANDOFF.md` next: it says where the work stands and what comes next.

## Repository map

| Path | What it is |
|---|---|
| `event-badge-designer.php` | Main plugin file. |
| `readme.txt` | WordPress.org readme. |
| `AGENTS.md` | Working rules (this file). |
| `CLAUDE.md` | Imports `AGENTS.md` for Claude Code. |
| `HANDOFF.md` | Current state, next steps and how to resume. Keep it up to date. |
| `README.md` | Project overview for GitHub. |
| `docs/` | Project documentation: specification, milestones, decisions, backlog. |
| `guide/` | User guide for organizers and testers: one HTML page with its screenshots, made on a site without CampTix (`images/camptix/` has the same ones on a site with CampTix and the WordPress logo, for the WordCamp handbooks, not linked yet), published to GitHub Pages by `.github/workflows/pages.yml` (https://nilovelez.github.io/event-badge-designer/). Meant to become part of the WordCamp Organizer Handbook. |
| `guppy/` | Project status published to Guppy (see below). |
| `blueprint.json` | WordPress Playground blueprint for the test site without CampTix: it uploads the newest CSV in `test-data/` to the Media Library, to pick in the new badge wizard. |
| `sandbox/` | WordCamp sandbox: a Playground blueprint with the real CampTix from `WordPress/wordcamp.org` and a must-use plugin with invented tickets, questions and attendees (the first one is Matt Mullenweg, with his public email address and username, for a real Gravatar and QR code), some invented attendees with names in other scripts (Japanese, Korean, Hindi, Arabic and others, to show the font check) and Noto Sans JP installed in the Font Library, inactive (both blueprints download it from Google Fonts), and two sample badge designs on the default badge of the plugin, with the job title and the location added. Both blueprints also install CampTix Admin Flags, and the sandbox flags some attendees (Volunteer, Organizer). `demo-blueprint.json` is the public demo. Development only. |
| `.github/workflows/dist.yml` | Builds the plugin on every push to `main` and publishes it, ready to install, to the `dist` branch. That branch is what the public Playground demo installs: without it the demo does not work. Never commit to `dist` by hand. |
| `composer.json`, `phpcs.xml.dist` | WordPress Coding Standards (PHPCS). |
| `includes/` | PHP code loaded by the main file. `camptix.php` reads the attendees live from CampTix; `attendees.php` turns them, or a CSV export, into the badge list. |
| `images/` | Images of the plugin's own screens, included in the plugin: `document.svg`, the document icon of WordPress (GPLv2 or later), shown for a PDF without a preview image. |
| `src/` | JavaScript sources, built with `@wordpress/scripts` (`npm run build`) into `build/`, which is not in Git. |
| `webpack.config.js` | The default build configuration of `@wordpress/scripts`, changed only to keep the local path of PDF.js out of `build/editor.js`. |
| `src/vendor/ladyqr/qr.js` | QR encoder copied from LadyQR (GPLv2). |
| `fonts/inter/` | Inter 4.1 static TTF files and their license. |
| `src/editor/` | The badge editor (Badges admin page). |
| `src/shared/` | Code shared by the editor and the PDF generator: text layout, QR codes, Gravatar URLs. |
| `tools/` | Build helpers, `make-release.mjs` (`npm run release`, the release zip) and `make-fixtures.mjs` for the test backgrounds. |
| `assets/`, `assets-src/` | Icon, banner and screenshots of the WordPress.org page, `blueprints/blueprint.json` (the Playground of its Live Preview button: no CampTix, a CSV file with 30 attendees written in the blueprint, and one badge design), and the page, script and badge layout (`badge-design.json`, by Nilo) they are made with. Not in the zip: they go to the `assets/` folder of the SVN. |
| `tests/` | Test fixtures, all invented (backgrounds, a WOFF2 font), PHP tests (`php tests/php/attendees-test.php`) and JavaScript tests (`npm run test:js`, after `npm run fetch-test-fonts` downloads the Noto fonts into the ignored `tests/fonts/`). |
| `test-data/` | Real CampTix exports for testing. Ignored by Git: never commit them. |
| `sample-data/` | `attendees-sample.csv`, the sample attendee list linked from the new badge wizard and included in the plugin: one attendee, Wapuu, with the address of WordPress's own sample comment, which has a Gravatar, and the username `wordpressdotorg`. The only CSV allowed in Git. |
| `default-design/` | The background of the default badge design offered in the new badge wizard, included in the plugin: `background-camptix.pdf`, with the WordPress logo, on sites with CampTix, and `background.pdf`, without it, on the others. The JPG next to each one is its preview image, made with `tools/make-default-previews.mjs`: make them again if the artwork changes. Artwork by Nilo: 100 × 150 mm plus 3 mm bleed, vector; its Illustrator source is `assets-src/default_background.ai`. |

Everything an agent needs to resume the work lives in this repository. Do not rely on local memory, chat history or files outside the repo: if something matters, write it here.

## Language

- Everything in the repository is in US English: code, function and class names, prefixes, comments, user-facing strings, documentation, the readme and commit messages.
- The developer, Nilo, talks to agents in Spanish, and agents answer him in Spanish.

## How we work

- **Milestones.** Work is split into milestones, listed in `docs/milestones.md`. Ask Nilo for an OK before starting each one. When it is done, present it and stop: Nilo reviews it and must give an explicit, clear OK before the next one starts. Never chain milestones.
- **Branches.** Work on `development` and push it as you go. `main` holds the stable version: the public demo (`dist`), the user guide and Guppy are published from it. At a stable point, ask Nilo for his OK, then `git merge --no-ff development` into `main` and push. No feature branches or pull requests unless asked.
- **Ignored files.** Nilo will add test documents (for example real CampTix exports) that must stay out of Git. Add them to `.gitignore` as he points them out, and never commit personal data from attendee lists.
- **End of a session.** When Nilo says the session is over (usually after a milestone or a feature), unless he says otherwise:
  1. Update `HANDOFF.md` and the Guppy status (below).
  2. Check that nothing is left uncommitted, and commit what is.
  3. Push `development`, so the work can be resumed from another computer. The Guppy status only syncs from `main`: it is published with the next merge.

## WordPress development

The project follows the `wp-agentic-workflow` skill (https://github.com/nilovelez/wp-agentic-workflow), on top of the official WordPress agent skills (https://github.com/WordPress/agent-skills). Without the skill, the essentials are:

- This plugin is published on WordPress.org since 2027-01-02: https://wordpress.org/plugins/event-badge-designer/. This repository is where it is developed; each release is copied to the SVN of WordPress.org. Volunteers translate its strings, so the text, context and text domain of any translatable string in the last published version are never changed, replaced or removed without Nilo's approval, not even a typo. Strings added since that version can change freely until the next release.
- Slug and text domain: `event-badge-designer`. (CampTix Badge Designer until 2026-12-22; the prefix comes from that name and stays.) Prefix for functions, constants, options and hooks: `ctbd` (`CTBD_` for constants, `Ctbd_` or a `Ctbd` namespace for classes).
- Requires WordPress 7.0 and PHP 8.3. 7.0 is the first version with the Font Library screen for every theme (Appearance › Fonts, `font-library.php`), where organizers install the fonts the badges need (decided by Nilo, milestone 13).
- WordPress Coding Standards: `composer install` once, then `composer lint` before every commit that touches PHP (`composer fix` for automatic fixes). Plugin Check must be clean before any release.
- Readable, simple code: a plain loop or `if` over clever one-liners.
- Development files stay out of the release zip through `export-ignore` in `.gitattributes`. Add any new development file or folder there.

### Releases

1. Same version in the plugin header, `CTBD_VERSION`, `Stable tag` and `package.json`, with its changelog in `readme.txt`. Commit.
2. `npm run release` makes `event-badge-designer-<version>.zip` (ignored by Git). It stops if something does not match.
3. Plugin Check on the extracted zip. On Windows it fails in the Playground CLI (WordPress/wordpress-playground#4998); use the Studio site: `studio wp --path <site> plugin check <extracted folder> --include-experimental`.
4. With Nilo's OK: merge into `main` and tag the version in Git.
5. Once the plugin is in the directory: `trunk/` and `tags/<version>/` get the zip's files, and the SVN `assets/` folder gets the repo's `assets/`, with `blueprints/`. The Live Preview button shows only to committers until Nilo makes it public in the Advanced view of the plugin's page. `trunk` and the tag always go together, with the same tested files: WordCamp.org loads the plugin from `trunk` (confirmed by bor0), so nothing unfinished ever goes there. An agent prepares it; Nilo makes the SVN commit.

### Test sites

Login for every test site: `admin` / `password`.

Nilo often works from another computer, reaching this one through Tailscale. Every time a site is up, give him its URL and, for a Studio domain, the hosts line he needs. Use the Tailscale address (`tailscale ip -4`, a `100.x.y.z` address) when the computer is on Tailscale, otherwise the LAN IP. Check it every time: it can change.

- **Playground** (disposable), from the repo root:

  ```bash
  npx @wp-playground/cli@latest server --blueprint ./blueprint.json --mount-dir . /wordpress/wp-content/plugins/event-badge-designer --site-url http://<Tailscale or LAN IP>:9400
  ```

- **WordCamp sandbox** (Playground, disposable): the same command with `--blueprint ./sandbox/blueprint.json`. It installs the real CampTix, pinned to a commit of `WordPress/wordcamp.org`, stands in for the few WordCamp.org functions it needs, and creates the same invented data every time (`sandbox/wordcamp-sandbox.php`: raise `CTBD_SANDBOX_VERSION` to rebuild it). The editor is at Tickets › Badge Designer, with a sample design. PHP errors go to `sandbox/debug.log` (ignored by Git), because the site's own files live inside Playground.

- **Public demo** (Playground in the browser): `https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/nilovelez/event-badge-designer/main/sandbox/demo-blueprint.json`. The same sandbox, but everything comes from GitHub: the sandbox folder from `main` and the built plugin from `dist`. Changes show up there only after they are pushed and the dist build has run.

- **Studio** (persistent): created at `~/Studio/camptix-badge-designer`, with the repo linked as the plugin. Start it with `studio start --path <site> --skip-browser`; it is then at `http://camptix-badge-designer.local/` and the other computer needs `<IP> camptix-badge-designer.local` in its hosts file. WP-CLI: `studio wp --path <site> <command>`.

On Windows, use PowerShell rather than Git Bash for these commands.

## Project status (Guppy)

This project publishes its status to Guppy, Nilo's project manager (https://github.com/manuelstone/guppy). Everything Guppy-related lives in `guppy/`, written in English:

- `guppy/STATUS.md`: extended status and work log, for agents working on this project. It is never synced anywhere.
- `guppy/STATUS.json`: public summary, following the status contract (https://github.com/manuelstone/guppy/blob/main/docs/status-contract.md). `.github/workflows/guppy-sync.yml` copies it to Guppy every time it changes on the default branch, and from there it goes to a public website. Never put private information, credentials or secrets in it.

At the end of every work session on the project, even if `status` stays the same:

1. Update the Status section of `guppy/STATUS.md` and add a brief entry at the top of its Log.
2. Update `guppy/STATUS.json`: change `status` if it changed, rewrite `status_text` so it says where the project stands now, and always take new `last_update` and `last_update_unix`. They record when the status was last reported, not when `status` last changed: an `active` project gets new dates after every session. Take both dates from a single timestamp: `ts=$(date +%s); date -d "@$ts" '+%Y-%m-%d %H:%M:%S %z'; echo "$ts"` (GNU date; the contract has the macOS and PowerShell versions).
3. Commit both files with the rest of the session's changes on `development`; the sync runs when they reach `main`.

Statuses: `active` (being worked on), `blocked` (waiting for something outside the project), `inactive` (stopped by choice), `planned` (decided, not started), `archived` (closed).

`status_text`: one or two sentences, under 200 characters, plain text. Say where the project stands and what comes next; if blocked, start with what it is waiting for and from whom. Self-contained: no relative dates, name versions and third parties. Rewrite it in full each time; the history goes in the Log.

When Nilo asks to change this project's data in Guppy (its icon, title, description or status), edit `guppy/STATUS.json` following the contract, commit and push to the default branch: the sync publishes it. A change of only the icon, title or description does not touch the dates. `icon` is any public URL, ideally a square 128×128 PNG. Never edit the Guppy repo for this.

Do not use CHANGELOG.md for this: it is for users. Do not edit `guppy-sync.yml`. If the Guppy sync action fails, read its log in the Actions tab and tell Nilo.
