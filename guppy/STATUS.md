# Status

Milestones 0 to 9 are done: a visual badge editor in the WordPress admin that reads CampTix attendees live and generates the print-ready badges PDF in the browser, and a public Playground demo. Milestone 9 waits for Nilo's review.

Milestone 10 (present it) is almost done: user guide on GitHub Pages, README, proposal issue WordPress/wordcamp.org#2286 (PR #2278 was closed in its favor), translatable editor, folded badges. The Make/Community proposal post is waiting to be published.

Milestones 11 and 12 answer bor0's two reviews in #2286 and wait for Nilo's review. After milestone 12, also: lanyard hole mark on by default, custom text colors, Badge Designer after Setup in the Tickets menu, inactive Font Library fonts documented as usable, sandbox pinned to the current wordcamp.org production commit. Nilo posted the summary in #2286.

Milestone 13 (names in other scripts, from bor0's third review) is done and published: automatic fallback to Inter and installed Noto fonts, a checklist of fonts to install, WordPress 7.0 minimum, new guide screenshots.

The call for testing ran on the Make WordPress Community blog from 2026-11-06 to 2026-11-20, with feedback in #2286. On 2026-11-26 the WordCamp.org team (bor0) agreed to run Badge Designer as a standalone plugin, hosted in the WordPress.org plugin directory (WordCamp.org pulls plugins through `svn:externals`), keeping compatibility with CampTix. Next: the standalone use without CampTix (attendee CSV in the Media Library), a default badge design and SVN deployment, all before publishing. Nilo's review of milestones 9 to 13 is still pending.

Milestones 14 to 17 are done and waiting for Nilo's review: badge designs as posts with a list, a new badge wizard with filters by ticket type and admin flag, standalone use with a CSV file from the Media Library, and a default badge design with Nilo's background. On 2026-12-22 the plugin and its repository were renamed to Event Badge Designer, and everything was merged into `main`. Work now goes on `development`. Milestone 18, version 1.0.0 for the WordPress.org directory, is in `main` and tested on WordPress 7.0 and 7.2, with and without CampTix. The images of the directory, the readme, the guide screenshots and the Live Preview blueprint are done, and Nilo tested it in Firefox, Safari and on paper. It was submitted to the directory on 2026-12-23, passed the automatic checks and got a first automated review on 2026-12-28. Its changes are done: consent for Gravatar with a CSV file, and no core files loaded by hand. Nilo uploaded the new version and replied on 2026-12-28. The team then asked about Gravatar being on by default with CampTix, and Nilo answered on 2027-01-01, with no code changes. It was approved and published on 2027-01-02 as `event-badge-designer`. Next: test it from the directory, then in the WordCamp.org sandbox, and then turn it into a community plugin.

## Log

Newest entries first. One per work session, brief.

- 2027-01-02: Tested from the directory, with and without CampTix. Live Preview with new attendees and the sample CSV with Wapuu, both in the SVN, still 1.0.0. Spanish translation, banner and screenshots published.
- 2027-01-02: Approved by the Plugins team. Nilo published 1.0.0 in the directory (SVN revision 3909357).
- 2027-01-01: The Plugins team asked why Gravatar has no explicit opt-in with CampTix. Nilo answered that CampTix only runs on the WordPress events sites, which already use Gravatar; everywhere else it asks for consent. No code changes. Waiting for the Plugins team.
- 2026-12-28: New 1.0.0 uploaded to the plugin directory and the review email answered. Waiting for the Plugins team.
- 2026-12-28: First review of the plugin directory, automated. Gravatar asks for consent with a CSV file, no core files loaded by hand, the name stays. Tested on WordPress 7.0 and 7.2, merged into `main`, new 1.0.0 zip.
- 2026-12-23: Version 1.0.0 submitted to the WordPress.org plugin directory, temporary slug `event-badge-designer`. Waiting for the first review.
- 2026-12-23: Directory screenshots, banner and readme, Live Preview blueprint, guide screenshots (with and without CampTix), default backgrounds with 3 mm bleed. Tested by Nilo in Firefox, Safari and on paper. bor0 confirmed that WordCamp.org loads `trunk`. Merged into `main`.
- 2026-12-22: Work moved to the Mac. Final icon; print size linked to the background; CSV columns in the user's language, with other separators and encodings; two default backgrounds and Use default; previews of PDF backgrounds. Full tests and Plugin Check clean, merged into `main`, demo and guide published.
- 2026-12-22: Milestone 18: version 1.0.0 prepared. Import check, `npm run release`, readme, banner and screenshots, contributing notes. Plugin Check clean on the zip.
- 2026-12-22: Renamed to Event Badge Designer (plugin, repository, guide). Default background by Nilo, editor fixes from MakarandMane's feedback, counts per badge design, new guide text and screenshots. Milestones 14 to 17 in `main`; `development` branch created.
- 2026-11-27: Milestones 14 to 17 done locally (badge designs as posts, wizard and filters, CSV without CampTix, default design). Not pushed yet.
- 2026-11-26: WordCamp.org agreed to a standalone plugin in the WordPress.org directory. Backlog updated with what comes before publishing (standalone CSV mode, default design, SVN deployment).

- 2026-11-06: Milestone 13 done (names in other scripts: Indic editor fix, fallback fonts, font checklist, WordPress 7.0). Call for testing published on Make/Community, feedback until 2026-11-20.
- 2026-11-05: Milestones 11 and 12 done (bor0's reviews), plus hole mark on by default, custom colors, menu position, new wordcamp.org pin. Paused waiting for feedback in #2286.
- 2026-11-02: Milestones 8 and 9 done; milestone 10 almost done (guide, README, issue #2286, translatable editor, folded badges; Make post pending). Milestone 11 planned.
- 2026-10-31: Milestones 1 to 7 done, from the CSV reader to PDF generation and design export. Renamed to CampTix Badge Designer; repo moved to nilovelez/camptix-badge-designer. Milestones 8 and 9 proposed.
- 2026-10-31: guppy/STATUS.md created.
