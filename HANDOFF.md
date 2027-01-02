# Handoff

Where the work stands, so anyone can pick it up. Update it at the end of every session. Working rules are in `AGENTS.md`.

## Current state

- The plugin is **Event Badge Designer** (`event-badge-designer`, prefix `ctbd`) since 2026-12-22. Before that it was CampTix Badge Designer, and first Camptix Badge Generator. Why, and how it is published, are in "Event Badge Designer" and "Name, and the road to WordCamp.org" in `docs/decisions.md`. The GitHub repository was renamed too; never create one again with an old name, or the published demo link breaks.
- Milestones 0 to 8 are done. Milestone 9 (public demo) is done and waiting for Nilo's review. Milestone 10 (present it) is almost done: the user guide on GitHub Pages (`guide/`, https://nilovelez.github.io/event-badge-designer/), the README, the proposal issue WordPress/wordcamp.org#2286, the comment on PR #2278 (closed by the WordCamp.org team, with #1701 and #572), the editor made translatable, the small-screen notice, the `{username}` variable and folded badges. The call for testing was published on the Make/Community blog on 2026-11-06. Milestone 11 (refinement, from bor0's review in #2286) is done and waiting for Nilo's review. Milestone 12 (before the integration pull request, from bor0's second review) is done and waiting for Nilo's review: activity tickets left out, the Fix names option, Move them inside to the safe area, the ellipsis, the WordPress.org account's Gravatar and profile URL on WordCamp.org (untested until the integration: `docs/integration-tests.md`), the new demo background without hole marks and new guide screenshots. After it, asked for by Nilo: the lanyard hole mark on by default (and in the sample design), custom text colors (solid), Tickets › Badge Designer moved right after Setup, the note that inactive Font Library fonts still work in the editor, and the sandbox and demo pinned to WordPress/wordcamp.org `254bad3` (production on 2026-11-05). Nilo posted a summary of all this in #2286 on 2026-11-05. Milestone 13 (names in other scripts, from bor0's third review) is done and waiting for Nilo's review: the fix for Indic fonts leaving the editor blank, the check of every attendee's text against each box's font, the automatic fallback in a fixed order (the box's font, Inter, then the installed Noto font of the script), the warning as a checklist of fonts to install, the scripts table in the Attendees panel, the canvas showing empty boxes as the PDF prints them, sandbox attendees with names in other scripts and Noto Sans JP installed in the sandbox, and JavaScript tests. The planned milestone 14 (a fallback font chosen per script) was dropped by Nilo. The minimum WordPress version is now 7.0 (the Font Library screen). The guide screenshots were retaken on 2026-11-06. Milestones, and the approved editor layout, are in `docs/milestones.md`.
- **Branches, since 2026-12-22** (decided by Nilo): work goes on `development`, pushed as it is made; `main` is the stable version. Milestones 14 to 17, the new name, the demo opening on the list of badge designs and the new guide text and screenshots were merged that day, with Nilo's OK. Merging to `main` needs his OK.
- WordCamp.org (bor0, #2286, 2026-11-26) agreed to run Badge Designer as a standalone plugin from the WordPress.org directory (`svn:externals`), keeping CampTix compatibility. It will load `trunk`, not a tag (bor0, #2286, 2026-12-23). Milestones 14 to 18 come from that, planned with Nilo: 14 badge designs as posts (`ctbd_badge`, list, Duplicate, Trash), 15 the new badge wizard and data source with CampTix (ticket type and admin flag filters, "Tickets without flags"), 16 standalone use with a CSV from the Media Library (columns, `sample-data/attendees-sample.csv`), 17 a default badge design (`default-design/background.pdf`). All four are done and waiting for Nilo's review; details and later changes he asked for are in `docs/milestones.md`. 18 (directory release): 1.0.0 is published since 2027-01-02, being tested from the directory.
- Texts Nilo publishes himself (issues, comments, posts) are given to him in the chat to copy, never written to the repo.
- **Public demo**: the link is in `AGENTS.md`. `sandbox/demo-blueprint.json` installs the real CampTix, the WordCamp sandbox from `main` and the built plugin from the `dist` branch, which `.github/workflows/dist.yml` rebuilds on every push to `main`. It opens on the list of badge designs, with two samples on the default badge, and Matt Mullenweg as the first attendee (real public Gravatar and username) and invented attendees after him. Details in "Public demo" in `docs/decisions.md`.
- With CampTix active, the attendees come live from `tix_attendee` (`includes/camptix.php`), as the same table as CampTix's CSV export, and the editor is under Tickets › Badge Designer. Without CampTix the menu is **Badge Designer** in the main menu, and each badge design reads a CSV file from the Media Library (`includes/csv.php`). Each badge design gets its attendees from `ctbd/v1/badges/<id>/attendees` (administrators only), filtered by its data source (`includes/source.php`), without email addresses. Tests: `php tests/php/attendees-test.php` (no WordPress needed) and `npm run test:js` (after `npm run fetch-test-fonts`).
- The editor (`src/editor/`): toolbar with the + inserter, undo, redo and the attendee pagination; canvas with guides and the elements (text boxes, Gravatar, QR code); the Document and Element sidebar. It is fixed to the window and shows a loading bar while its script downloads. The background comes from the Media Library (PDF, PNG or JPG). Each badge design is a `ctbd_badge` post (`includes/badges.php`), its design saved automatically in post meta through `ctbd/v1/badges/<id>/design` (`includes/design.php`, which also validates the elements). The JSON import/export panel was removed: designs are exported as posts (Tools › Export). Fonts (Inter and the Font Library) and the site palette come from `includes/fonts.php`. Preview badge and Generate PDF build the PDF in the browser (`src/editor/build-pdf.js`).
- `src/shared/` holds the text layout, the QR path and the Gravatar URL, shared by the editor and the PDF generator so screen and paper match.
- Ideas for later are in `docs/backlog.md`.
- Test backgrounds, all invented, are in `tests/fixtures/` (`tools/make-fixtures.mjs` rebuilds the PDFs).
- Playground mounts the whole repo, so the CSV in `test-data/` can be downloaded from the test site by URL. Nilo accepted this: test sites are only reachable locally.
- A real CampTix export for testing is in `test-data/` (ignored by Git: it holds real names and emails).
- `composer lint` is clean; `npm run lint:js` has no errors (a few warnings). Plugin Check passes with no errors or warnings on a release-like copy (`git archive` plus `build/`), run in a second Playground with the plugin-check plugin (milestone 7).
- A Studio site exists at `~/Studio/camptix-badge-designer` (http://camptix-badge-designer.local/, PHP 8.3), with the repo linked as the plugin through a junction. The WordCamp sandbox in Playground is the usual test site now.

## Next steps

1. Nilo's review of the default badge design with his own background (in place since 2026-12-22; element positions in `includes/default-design.php`).
   - Fixed the same day, from MakarandMane's feedback in #2286 (2026-12-03): the editor going blank before WordPress 7.2 when the "text is cut" notice showed or hid while the font notice was on screen (`FontNotice` needed a plain-text `spokenMessage`), and the attendee number field, too narrow for three digits. His suggestions, decided by Nilo on 2026-12-22: the print size keeps the proportions of the background, notes in the guide about Canva and a "Name on badge" ticket question, and a background per role is covered by one badge design per role.
   - The Playground blueprints use the latest WordPress and ignore `--wp`: to test 7.0 or 7.1, use a copy of the blueprint with that version in `preferredVersions`.
2. Nilo's review of milestones 14 to 17, already in `main`.
3. Milestone 18, the WordPress.org directory release: submitted on 2026-12-23, waiting for the review (below).
4. Nilo's review of milestones 9 to 13, still pending, and presenting milestone 10.
### Directory release (milestone 18)

`development` was merged into `main` on 2026-12-23, and the public demo and the guide are published from it. The tag `1.0.0` was moved that day to the final version (`c28bb5d`), and the zip made from it, tested and clean in Plugin Check, is the one submitted.

Tested on 2026-12-22 with the zip on WordPress 7.2 and 7.0, with and without CampTix: editor, PDF, CSV files, list actions, export and import, permissions, uninstall. Plugin Check 2.2.0 is clean.

Done on 2026-12-23: the seven directory screenshots and the banner, on a site without CampTix and with the test user Manolito (Manuel Stone); `readme.txt`, with the CSV file first and CampTix as an integration; and `assets/blueprints/blueprint.json`, for the Live Preview button of the directory. The blueprint was tested with the plugin zip in place of the directory download, which can only be tested once the plugin is published. The scripts are `make.py` and `dir2.mjs`, in `test-data/scripts/`.

Also done that day: the screenshots of the guide, on a site without CampTix and with the default background without the logo, and a second set in `guide/images/camptix/`, with CampTix and the logo, for the WordCamp handbooks (not linked from the guide). Only the first step of a new design is shown with CampTix in the guide, for the ticket types and the flags. The scripts are `guide.py` and `shots2.mjs`, in `test-data/scripts/`. `guide/images/editor.webp` never changes: the issue #2286 shows it from GitHub Pages. The guide and the README use `editor-overview.webp`.

The default backgrounds have 3 mm of bleed since 2026-12-23 (5 mm before), like a new design and what the guide says: 106 × 156 mm files, the same artwork, and every screenshot taken again. Their source is `assets-src/default_background.ai`. The JPG previews are still those of the 5 mm version, on purpose (Nilo): they look the same.

Nilo tested the public demo and its PDF files in Firefox (Windows) and Safari (Mac) that day: all fine. Nilo also printed a badge, cut it and hung it from a lanyard: the cut, the hole mark and the QR code, read with a phone, are fine.

Then:

- **Submitted by Nilo on 2026-12-23**, as a community plugin, as agreed with the Plugins team. It passed the automatic checks and has the temporary slug `event-badge-designer`. That day 1,005 plugins were waiting for their first review, and those sent before 2026-12-16 had been answered. The answer comes by email to Nilo: if it asks for changes, make them on `development`.
- **First review received on 2026-12-28**, automated. Decisions in "First review of the plugin directory" in `docs/decisions.md`. Done, checked by Nilo and in `main`, with the tag `1.0.0` moved to it: the consent for Gravatar with a CSV file, and no core file loaded by hand. Tested on WordPress 7.0 and 7.2, with and without CampTix (`g1.mjs` and `g2.mjs` in `test-data/scripts/e2e/`). **Nilo uploaded the new zip and replied to the email on 2026-12-28**, explaining that the generic name is deliberate. Waiting for the answer of the Plugins team, by email to Nilo.
- **Second question about Gravatar, answered by Nilo on 2027-01-01**: the Plugins team said that with CampTix Gravatar is used without an explicit opt-in. The answer: "with CampTix" means the WordPress events multisite (WordCamp, WordPress Event and WordPress Campus Connect sites), the only place where CampTix runs, and those sites already use Gravatar by default (attendees block, speakers). On any other site it is off until the user accepts the "Use Gravatar?" dialog; a screenshot of it was mentioned in the answer. No code changed: the submitted zip is still the one of 2026-12-28.
- **Approved and published on 2027-01-02**: https://wordpress.org/plugins/event-badge-designer/, with the slug `event-badge-designer`. Nilo committed 1.0.0 to the SVN (revision 3909357): `trunk/` and `tags/1.0.0/` are the submitted zip, and `assets/` is the folder of this repository. The working copy is in `~/repos-svn/event-badge-designer` on Bender. The MIME types of the JPG, PDF and TTF files were set after it (revision 3909372). Tested the same day installed from the directory, on the latest WordPress, with CampTix (`t1.mjs`) and without it (`t3.mjs`, `g1.mjs`, `g2.mjs`): all fine, no PHP errors. Next: bor0 loads `trunk` in the WordCamp.org sandbox (Nilo tells them in #2286).
- **Then, turn it into a community plugin** (decided by Nilo), so that it does not depend only on him; he stays as author and contributor: add `wordpressdotorg` as a committer (Advanced View of the plugin's page), ask plugins@wordpress.org for the "Community" label, and ask in a Meta Trac ticket to move this repository to the WordPress organization, which needs a sponsoring Make team. Before the move, plan the new addresses of the guide (GitHub Pages does not redirect), the demo, `dist` and Guppy.
- **Live Preview list, done on 2027-01-02** (`assets/blueprints/blueprint.json`, chosen by Nilo): Matt Mullenweg, Wapuu Kaneuchi (`wapuu@wordpress.example`, the address of the sample comment of WordPress, which has a Gravatar; the surname is a nod to Kazuko Kaneuchi, who drew Wapuu; username `wordpressdotorg`), Manuel Stone, and 27 invented attendees with `test01@example.com` to `test27@example.com`, which have no Gravatar and get a robot each. Those 27 have no username (made-up ones could belong to somebody) and show hard cases that Inter covers: long names that shrink, one that is cut (number 19), other alphabets and accents, all capitals, all lowercase, no job title. Locations are "city, country". The email column is assigned, so the photos show. Tested in Playground. Nilo committed it to the SVN (revision 3909563), tried it and is making the button public. On the directory pages in other languages, WordPress.org adds a `setSiteLanguage` step to the blueprint by itself, so the preview is translated once the language pack of the plugin exists; Nilo is publishing the Spanish translation.
- **Sample CSV** (`sample-data/attendees-sample.csv`): Wapuu instead of Matt Mullenweg (asked for by Nilo on 2027-01-02). Published with the Live Preview list, in `trunk/` and `tags/1.0.0/`, without a new version (decided by Nilo: nobody had installed 1.0.0 yet). The Git tag `1.0.0` was moved to match.
- **Spanish images of the directory page, 2027-01-02** (asked for by Nilo): the banner and the seven screenshots, with the suffix `-es`, for every Spanish locale. Only the interface is in Spanish: the attendee data, the design titles and the site name stay in English, as in the demo. Made with `dir-es.mjs` and `shots-es.json` (`test-data/scripts/`) on a site with the plugin and its `es_ES` language pack, and `assets-src/banner-es.html` with `editor-es.png`. Published by Nilo in the SVN the same day, with the Spanish translation of the plugin and its readme. If the English images change, make these again.
- The demo can now install the plugin from the directory, and then the `dist` branch can go.

The guide stays as one for both cases for now. If it is split, this one is the plugin's, and the part about CampTix goes to the WordCamp handbooks (Nilo, 2026-12-22).

### Working on the Mac

- `test-data/scripts/` (ignored by Git) has the scripts of the guide (`shots.mjs`) and directory (`dir.mjs`) screenshots, with the temporary sites `prep.py` and `dirprep.py` prepare (run `site.mjs` before `dir.mjs`), and the browser tests, in `e2e/`.
- `assets-src/render-assets.mjs` uses Edge unless told otherwise: `node assets-src/render-assets.mjs chrome`.
- Still to add to `docs/lessons-learned.md` in `wp-agentic-workflow`:
  - The Playground CLI on Windows cannot run Plugin Check 2.2.0 (WordPress/wordpress-playground#4998); on macOS it can.
  - A blueprint's `preferredVersions` wins over `--wp`.
  - Before WordPress 7.2, a `Notice` with JSX children needs a plain-text `spokenMessage` or it can crash the editor.
  - Wait for "Ready!" in the Playground output, since the port answers earlier.
  - Playground logs every visitor in: to test without a session, send the cookie `playground_auto_login_already_happened=1`.
  - A running Playground site is updated, keeping its content, by uploading the new zip in Plugins.
  - Many servers make no preview images of PDF files.

### Decided for the directory release (Nilo, 2026-12-22)

- New name: **Event Badge Designer**, because it no longer depends on CampTix and later may read other event plugins. The slug `event-badge-designer` was free on that date.
- First published version: 1.0.0.
- He submits it to the plugin directory for review; the review takes its time, so submitted is not published.

## Open questions

- None at the moment. (The minimum WordPress version is 7.0, decided by Nilo in milestone 13: see `AGENTS.md`.)

## Resume

1. Read `AGENTS.md`.
2. `composer install`, then `composer lint`.
3. `npm install`, then `npm run build` (the build is not in Git).
4. Start a test site as described in `AGENTS.md` (usually the WordCamp sandbox) and give Nilo its URL. The editor is under **Tickets › Badge Designer**, or **Badge Designer** on a site without CampTix.
