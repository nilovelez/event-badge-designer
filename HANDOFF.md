# Handoff

Where the work stands, so anyone can pick it up. Update it at the end of every session. Working rules are in `AGENTS.md`.

## Current state

- The plugin is **Event Badge Designer** (`event-badge-designer`, prefix `ctbd`) since 2026-12-22. Before that it was CampTix Badge Designer, and first Camptix Badge Generator. Why, and how it is published, are in "Event Badge Designer" and "Name, and the road to WordCamp.org" in `docs/decisions.md`. The GitHub repository was renamed too; never create one again with an old name, or the published demo link breaks.
- Milestones 0 to 8 are done. Milestone 9 (public demo) is done and waiting for Nilo's review. Milestone 10 (present it) is almost done: the user guide on GitHub Pages (`guide/`, https://nilovelez.github.io/event-badge-designer/), the README, the proposal issue WordPress/wordcamp.org#2286, the comment on PR #2278 (closed by the WordCamp.org team, with #1701 and #572), the editor made translatable, the small-screen notice, the `{username}` variable and folded badges. The call for testing was published on the Make/Community blog on 2026-11-06. Milestone 11 (refinement, from bor0's review in #2286) is done and waiting for Nilo's review. Milestone 12 (before the integration pull request, from bor0's second review) is done and waiting for Nilo's review: activity tickets left out, the Fix names option, Move them inside to the safe area, the ellipsis, the WordPress.org account's Gravatar and profile URL on WordCamp.org (untested until the integration: `docs/integration-tests.md`), the new demo background without hole marks and new guide screenshots. After it, asked for by Nilo: the lanyard hole mark on by default (and in the sample design), custom text colors (solid), Tickets › Badge Designer moved right after Setup, the note that inactive Font Library fonts still work in the editor, and the sandbox and demo pinned to WordPress/wordcamp.org `254bad3` (production on 2026-11-05). Nilo posted a summary of all this in #2286 on 2026-11-05. Milestone 13 (names in other scripts, from bor0's third review) is done and waiting for Nilo's review: the fix for Indic fonts leaving the editor blank, the check of every attendee's text against each box's font, the automatic fallback in a fixed order (the box's font, Inter, then the installed Noto font of the script), the warning as a checklist of fonts to install, the scripts table in the Attendees panel, the canvas showing empty boxes as the PDF prints them, sandbox attendees with names in other scripts and Noto Sans JP installed in the sandbox, and JavaScript tests. The planned milestone 14 (a fallback font chosen per script) was dropped by Nilo. The minimum WordPress version is now 7.0 (the Font Library screen). The guide screenshots were retaken on 2026-11-06. Milestones, and the approved editor layout, are in `docs/milestones.md`.
- **Branches, since 2026-12-22** (decided by Nilo): work goes on `development`, pushed as it is made; `main` is the stable version. Milestones 14 to 17, the new name, the demo opening on the list of badge designs and the new guide text and screenshots were merged that day, with Nilo's OK. Merging to `main` needs his OK.
- WordCamp.org (bor0, #2286, 2026-11-26) agreed to run Badge Designer as a standalone plugin from the WordPress.org directory (`svn:externals`), keeping CampTix compatibility. Milestones 14 to 18 come from that, planned with Nilo: 14 badge designs as posts (`ctbd_badge`, list, Duplicate, Trash), 15 the new badge wizard and data source with CampTix (ticket type and admin flag filters, "Tickets without flags"), 16 standalone use with a CSV from the Media Library (columns, `sample-data/attendees-sample.csv`), 17 a default badge design (`default-design/background.pdf`). All four are done and waiting for Nilo's review; details and later changes he asked for are in `docs/milestones.md`. 18 (directory release) is planned.
- Texts Nilo publishes himself (issues, comments, posts) are given to him in the chat to copy, never written to the repo.
- **Public demo**: the link is in `AGENTS.md`. `sandbox/demo-blueprint.json` installs the real CampTix, the WordCamp sandbox from `main` and the built plugin from the `dist` branch, which `.github/workflows/dist.yml` rebuilds on every push to `main`. It opens on a sample design on the WordCamp Europe 2025 badge, with Matt Mullenweg as the first attendee (real public Gravatar and username) and invented attendees after him. Details in "Public demo" in `docs/decisions.md`.
- With CampTix active, the attendees come live from `tix_attendee` (`includes/camptix.php`), as the same table as CampTix's CSV export, and the editor is under Tickets › Badge Designer. Without CampTix the menu is **Badge Designer** in the main menu, and each badge design reads a CSV file from the Media Library (`includes/csv.php`). Each badge design gets its attendees from `ctbd/v1/badges/<id>/attendees` (administrators only), filtered by its data source (`includes/source.php`), without email addresses. Tests: `php tests/php/attendees-test.php` (no WordPress needed) and `npm run test:js` (after `npm run fetch-test-fonts`).
- The editor (`src/editor/`): toolbar with the + inserter, undo, redo and the attendee pagination; canvas with guides and the elements (text boxes, Gravatar, QR code); the Document and Element sidebar. It is fixed to the window and shows a loading bar while its script downloads. The background comes from the Media Library (PDF, PNG or JPG). Each badge design is a `ctbd_badge` post (`includes/badges.php`), its design saved automatically in post meta through `ctbd/v1/badges/<id>/design` (`includes/design.php`, which also validates the elements). The JSON import/export panel was removed: designs are exported as posts (Tools › Export). Fonts (Inter and the Font Library) and the site palette come from `includes/fonts.php`. Preview badge and Generate PDF build the PDF in the browser (`src/editor/build-pdf.js`).
- `src/shared/` holds the text layout, the QR path and the Gravatar URL, shared by the editor and the PDF generator so screen and paper match.
- Ideas for later are in `docs/backlog.md`.
- Test backgrounds, all invented, are in `tests/fixtures/` (`tools/make-fixtures.mjs` rebuilds the PDFs). The demo background, `sandbox/demo-background.pdf`, is the real WordCamp Europe 2025 badge, provided by Nilo.
- Playground mounts the whole repo, so the CSV in `test-data/` can be downloaded from the test site by URL. Nilo accepted this: test sites are only reachable locally.
- A real CampTix export for testing is in `test-data/` (ignored by Git: it holds real names and emails).
- `composer lint` is clean; `npm run lint:js` has no errors (a few warnings). Plugin Check passes with no errors or warnings on a release-like copy (`git archive` plus `build/`), run in a second Playground with the plugin-check plugin (milestone 7).
- A Studio site exists at `~/Studio/camptix-badge-designer` (http://camptix-badge-designer.local/, PHP 8.3), with the repo linked as the plugin through a junction. The WordCamp sandbox in Playground is the usual test site now.

## Next steps

1. Nilo's review of the default badge design with his own background (in place since 2026-12-22; element positions in `includes/default-design.php`).
   - Fixed the same day, from MakarandMane's feedback in #2286 (2026-12-03): the editor going blank before WordPress 7.2 when the "text is cut" notice showed or hid while the font notice was on screen (`FontNotice` needed a plain-text `spokenMessage`), and the attendee number field, too narrow for three digits. His suggestions are not decided yet: scale a PDF background proportionally, a note in the guide about exporting from Canva with bleed and no crop marks, and a documented "Name on badge" ticket question. A background per role is covered by one badge design per role.
   - The Playground blueprints use the latest WordPress and ignore `--wp`: to test 7.0 or 7.1, use a copy of the blueprint with that version in `preferredVersions`.
2. Nilo's review of milestones 14 to 17, already in `main`.
3. Milestone 18, the WordPress.org directory release: done, waiting for Nilo's review (below).
4. Nilo's review of milestones 9 to 13, still pending, and presenting milestone 10.
### Directory release (milestone 18)

In `main` and tagged `1.0.0` since 2026-12-22, not submitted yet: imported badge designs keep only the files that are the same (`includes/import.php`), `readme.txt`, contributing notes, version 1.0.0, `npm run release`, and the images in `assets/`. Plugin Check is clean on the zip, and the zip works on a clean WordPress 7.0.

Left:

- Nilo's OK for the banner, the directory screenshots and the new guide screenshots, made with the test user Manolito.
- Thorough testing before the submission (Nilo): with the plugin installed from the zip, with and without CampTix, and on WordPress 7.0.
- Make the 1.0.0 zip again and move the `1.0.0` tag: the CSV reader and the build changed after it (no zip was sent).
- Nilo tells the Plugins team about the new name and submits the zip to the directory.
- After the approval: the first SVN commit (see "Releases" in `AGENTS.md`). Then the demo can install the plugin from the directory and the `dist` branch can go.

### Moving to another computer (2026-12-22)

Nilo is moving the project from a Windows computer to a Mac, copying the folder as it is. On the Mac:

- Install the dependencies again, since `node_modules/` and `vendor/` come from Windows: `rm -rf node_modules vendor && npm ci && composer install && npm run build`. Then run the checks in `README.md`.
- The Studio site is not in the folder: create it again if needed, now as `event-badge-designer`.
- `assets-src/render-assets.mjs` uses Edge unless told otherwise: `node assets-src/render-assets.mjs chrome`.
- `test-data/scripts/` (ignored by Git) has the working scripts of the guide (`shots.mjs`) and directory (`dir.mjs`) screenshots, with the temporary sites `prep.py` and `dirprep.py` prepare (run `site.mjs` before `dir.mjs`), adapted to the Mac, and the ones for the import test and the demo, which still have Windows paths.
- Plugin Check was run with version 2.1.0, in Studio. Run it again on the zip with the latest version, which failed here only because of Playground on Windows.
- To add to `docs/lessons-learned.md` in `wp-agentic-workflow`, which was not on the Windows computer: the Playground CLI on Windows cannot run Plugin Check 2.2.0 (WordPress/wordpress-playground#4998); a blueprint's `preferredVersions` wins over `--wp`; before WordPress 7.2, a `Notice` with JSX children needs a plain-text `spokenMessage` or it can crash the editor; wait for "Ready!" in the Playground output, since the port answers earlier.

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
