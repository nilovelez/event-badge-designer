# Event Badge Designer

Design printed badges for your event's attendees in wp-admin, and get one print-ready PDF generated in the browser. The attendees come from a CSV file or, on sites with [CampTix](https://github.com/WordPress/wordcamp.org/tree/production/public_html/wp-content/plugins/camptix), live from its ticket sales.

- **User guide** for organizers and testers: https://nilovelez.github.io/event-badge-designer/
- **Live demo** in WordPress Playground, no install needed: [open it](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/nilovelez/event-badge-designer/main/sandbox/demo-blueprint.json) (about 40 seconds to load)

![The editor in wp-admin, showing the default badge with a photo, name, job title, city and QR code](guide/images/editor-overview.webp)

## What it is

Organizers place the attendees' data over their own badge artwork, or the default one, in a visual editor under Tickets › Badge Designer (Badge Designer in the main menu without CampTix), with one badge design for each kind of badge they need: text boxes with the name and any ticket question, the attendee's Gravatar, and a QR code to their WordPress.org profile. The plugin turns that into a PDF with one badge per page, with bleed and crop marks, ready for the print shop. Badges to fold in half get the design twice per page, the top one upside down.

The PDF is built in the organizer's browser. The server only sends the design and the attendee data: no images are fetched, generated or stored on it, however big the event.

### Status and plan

In testing, and not published yet. It will be published in the WordPress.org plugin directory as a community plugin, and WordCamp.org will run it from there, next to CampTix (agreed in [WordPress/wordcamp.org#2286](https://github.com/WordPress/wordcamp.org/issues/2286), where feedback goes). The name was CampTix Badge Designer until December 2026: it no longer depends on CampTix, and later it may read other event plugins.

This is the development repository. Work goes on the `development` branch; `main` is the stable version, which the public demo and the user guide show. Background and history: [`docs/decisions.md`](docs/decisions.md).

## How it works

```mermaid
flowchart LR
	subgraph Server["WordPress (PHP)"]
		CT["CampTix<br>tix_attendee posts"] --> AT["includes/camptix.php<br>includes/attendees.php"]
		AT -->|"ctbd/v1/badges/id/attendees"| API(("REST API"))
		DS["includes/design.php<br>ctbd_badge post meta"] <-->|"ctbd/v1/badges/id/design"| API
	end
	subgraph Browser["Browser (JavaScript)"]
		ED["Editor<br>src/editor/"] --> PDF["build-pdf.js<br>pdf-lib"]
		SH["src/shared/<br>text layout, QR, Gravatar URL"] --> ED
		SH --> PDF
	end
	API <--> ED
	GR["gravatar.com"] --> ED
	GR --> PDF
	PDF --> FILE["badges-1-140.pdf"]
```

### Server

- **Attendees** (`includes/camptix.php`, `includes/attendees.php`): with CampTix active, read live from its `tix_attendee` posts and built as the same table CampTix's own CSV export produces, with the same functions and filters, so both sources go through one reader. Without CampTix, read from a CSV file in the Media Library (`includes/csv.php`): a CampTix export or a file of the organizer's own, with its columns assigned in the wizard (`sample-data/attendees-sample.csv` is a model). Only paid tickets get a badge, numbered in `Attendee ID` order so new tickets never shift printed ones; activity tickets (Contributor Day) belong to the main ticket and get none. Names written all in capitals or all in lowercase are normalized, unless the design turns it off.
- **What reaches the browser** (REST route `ctbd/v1/badges/<id>/attendees`, `manage_options` only): the badge number, the attendee ID, the normalized names (and the names as typed), the validated WordPress.org username and profile URL, the SHA-256 Gravatar hash (on WordCamp.org, also the WordPress.org account's), the answers to the event's own questions (no other export column becomes a variable) and the CampTix admin flags. Never email addresses, buyer or payment data, or the sensitive common questions (allergies, accessibility needs).
- **Badge designs** (`includes/badges.php`): each badge design is a post of the `ctbd_badge` type, listed in a normal WordPress list table (Tickets › Badge Designer, or Badge Designer in the main menu without CampTix) with the actions Edit design, Data source, Duplicate and Trash. New badges go through a wizard (`src/wizard/`): the title and the attendees, then the background: the default badge design included in the plugin (`includes/default-design.php`, background in `default-design/`, copied once to the Media Library) or one of the organizer's own.
- **Data source** (`includes/source.php`): which attendees get each badge design. With CampTix, filters by ticket type and admin flag; without it, a CSV file, its columns and a ticket type filter when a column holds it; stored, with what is unchecked, in the `_ctbd_source` post meta; the editor gets only those attendees from `ctbd/v1/badges/<id>/attendees`.
- **Moving a badge design to another site** (`includes/import.php`): Tools › Export adds a fingerprint (SHA-256) of each file a badge design uses, and an imported one only keeps the files that are the same on the new site. The editor asks for the others again.
- **Fonts and colors** (`includes/fonts.php`): Inter, shipped in `fonts/inter/`, plus every font installed with the Font Library, active or not, and the site's color palette (any custom color can be picked too). Every attendee's text is checked against the box's font (`src/shared/scripts.js`): when the font lacks characters, the text prints in the first fallback that has them all, Inter and then the Noto font of the script if it is installed, loaded only when needed; otherwise the editor warns, with a checklist by script of the Noto fonts to install, linked to the Font Library screen (WordPress 7.0) unless the site turns it off. The editor loads WordPress's `regenerator-runtime`, which fontkit's Indic shaper needs.

### Browser

- **Editor** (`src/editor/`): React with `@wordpress/components`, built with `@wordpress/scripts`. Toolbar, canvas and a Document/Element sidebar; drag, resize, snap, nudge, undo and redo; text boxes with variables; Gravatar and QR code options. Every string is translatable (`@wordpress/i18n`).
- **Same result on screen and on paper** (`src/shared/`): one text layout, measured with fontkit from the same font files the PDF embeds, one QR path and one Gravatar URL builder, used by the editor and the PDF generator.
- **PDF** (`src/editor/build-pdf.js`): [pdf-lib](https://pdf-lib.js.org/). A PDF background is embedded once as a vector object and reused on every page; fonts are subset; each Gravatar is downloaded and embedded once; QR codes are vector paths. Text that does not fit its box shrinks to 80% at most, then is cut at a whole character and ends with an ellipsis, exactly as in the editor. pdf-lib is loaded only when a PDF is made, so the editor loads without it. A folded badge draws the same face twice per page, the top one turned 180°, both clipped at the fold. WOFF2 fonts from the Font Library are converted to TTF first.
- **Preview**: [PDF.js](https://mozilla.github.io/pdf.js/) shows the PDF background in the editor and the one-page preview.

Measured: 140 badges with Gravatars, 11 MB, in 6 to 8 seconds; 300 badges in about 11 seconds, most of it downloading Gravatars. A stress test with 3,000 badges, all with a photo, took 22 seconds and made a 214 MB PDF: big events print in batches. Details and the reasons behind each choice are in [`docs/decisions.md`](docs/decisions.md); what the plugin does, in [`docs/specification.md`](docs/specification.md).

## Repository

| Path | What it is |
|---|---|
| `event-badge-designer.php`, `includes/` | The plugin's PHP. |
| `src/editor/`, `src/shared/` | The editor and the PDF generator. Built into `build/`, which is not in Git. |
| `src/vendor/ladyqr/` | QR encoder from [LadyQR](https://github.com/nilovelez/ladyqr). |
| `fonts/inter/` | Inter 4.1, static TTF, with its license. |
| `sandbox/` | WordCamp sandbox for Playground: the real CampTix from `WordPress/wordcamp.org`, invented attendees and a sample design. It also installs CampTix Admin Flags, with Volunteer and Organizer flags on some attendees. `demo-blueprint.json` is the public demo. |
| `guide/` | The user guide, published to GitHub Pages. |
| `docs/` | Specification, decisions, milestones and backlog. |
| `assets/`, `assets-src/` | Images of the WordPress.org page and their sources, and the blueprint of its Live Preview button (`assets/blueprints/`). |
| `tests/` | PHP and JavaScript tests and invented fixtures. |
| `AGENTS.md`, `HANDOFF.md` | Working rules and current state, for anyone picking up the work (people or AI agents). |

## Development

Requirements: PHP 8.3+, Composer, Node.js 20.18+ and, optionally, [WordPress Studio](https://developer.wordpress.com/studio/).

```bash
composer install && composer lint
npm install && npm run build
```

The build (`build/`) is not in Git: run `npm run build` after cloning and after changing `src/`, or `npm start` to rebuild on every change.

### Test sites

Both run in [WordPress Playground](https://wordpress.org/playground/), mount the repository as the plugin, and log in as `admin` / `password`:

```bash
# WordCamp sandbox: the real CampTix with invented attendees and a sample design.
# The editor is at Tickets › Badge Designer.
npx @wp-playground/cli@latest server --blueprint ./sandbox/blueprint.json --mount-dir . /wordpress/wp-content/plugins/event-badge-designer

# Without CampTix: the blueprint uploads the newest CSV in test-data/ (ignored by Git) to the Media Library.
npx @wp-playground/cli@latest server --blueprint ./blueprint.json --mount-dir . /wordpress/wp-content/plugins/event-badge-designer
```

Then open http://127.0.0.1:9400/. The sandbox creates the same data every time; raise `CTBD_SANDBOX_VERSION` in `sandbox/wordcamp-sandbox.php` to rebuild it.

### Checks

- `composer lint`: WordPress Coding Standards for the PHP.
- `npm run lint:js`: ESLint, including the i18n rules.
- `php tests/php/attendees-test.php`: the attendee reader, without WordPress.
- `npm run test:js`: the scripts check and the Inter fallback, with the Noto fonts the Font Library installs. Run `npm run fetch-test-fonts` once first: it downloads them (about 9 MB) into `tests/fonts/`, ignored by Git.
- Plugin Check passes on the release zip (`npm run release`).

### Builds and publishing

- `.github/workflows/dist.yml` builds the plugin on every push to `main` and publishes it, ready to install, to the [`dist`](https://github.com/nilovelez/event-badge-designer/tree/dist) branch: `git archive` (development files are excluded in `.gitattributes`) plus `build/`. The public demo installs it from there. Never commit to `dist` by hand.
- `npm run release` makes the release zip, `event-badge-designer-<version>.zip`, from the committed files plus a fresh `build/`. It stops if there are uncommitted changes, or if the version is not the same in the plugin header, `CTBD_VERSION`, the `Stable tag` of `readme.txt` and `package.json`, with its changelog. The WordPress.org version is that zip.
- `assets/` holds the icon, banner and screenshots of the WordPress.org page; `assets-src/`, the pages they are made from.
- `.github/workflows/pages.yml` publishes `guide/` to GitHub Pages.

## Contributing

Bug reports, ideas and pull requests are welcome.

- **Report a problem or suggest something:** [open an issue](https://github.com/nilovelez/event-badge-designer/issues). Say which WordPress version and browser you use, and whether the attendees come from CampTix or a CSV file. Never attach a real attendee list: it has personal data. The [demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/nilovelez/event-badge-designer/main/sandbox/demo-blueprint.json) is a good place to reproduce it.
- **Send a change:** open the pull request against `development`, not `main`. For anything bigger than a fix, open an issue first, so we can agree on it.
- **Before sending it:** run the checks above, and try the change on both test sites, with and without CampTix.
- Code, comments and texts are in US English, every string is translatable, and PHP follows the WordPress Coding Standards.

## Credits

- [pdf-lib](https://github.com/Hopding/pdf-lib) and [@pdf-lib/fontkit](https://github.com/Hopding/fontkit) (MIT), [PDF.js](https://github.com/mozilla/pdf.js) (Apache-2.0), [woff2-encoder](https://www.npmjs.com/package/woff2-encoder) (MIT).
- QR encoder from [LadyQR](https://github.com/nilovelez/ladyqr) (GPL-2.0).
- [Inter](https://rsms.me/inter/) by Rasmus Andersson (SIL Open Font License).

## License

GPL-2.0-or-later.
