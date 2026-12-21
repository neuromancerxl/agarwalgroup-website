# Release notes

## 2.0.0 — 20 December 2026

Prepared for review and deployment through the existing Penn WordPress workflow. This workspace update does not deploy to the Penn host or publish its content.

### Content integration

- Connected Publications, People, News, and Media Cards using the exact exported Pod/field keys. Schemas and entries remain owned by Pods/WordPress; no activation hook resets them.
- Replaced the PHP/browser publication JSON readers with the same WordPress-generated catalog. Removed the bundled publication database and seeded citation/student/news records from starting layouts.
- Publication **Name** is the public formatted title; native Title remains an identifier. Preserved semicolon author entry and the existing initials / three-other-authors / *et al.* / Ritesh-last display rule.
- Added full Publication date sorting with year-only display and the original Year as a fallback. Both fields stay separate. The user corrected Year Range to `1900:2100` and confirmed date entry works.
- Added manual ordered selections: up to 7 Home papers, up to 3 Research papers per section, and two Home News stories. Catalogs retain 10-per-page pagination.
- News reads custom Name, News date, content, and Article link. The compact Penn layout links the headline directly and sorts the News page newest first. The rejected separate News link-text control is not used.
- Media Cards read the image relationship, three optional caption parts, optional URL, and optional HEX fill. Nonempty caption parts have exactly one separating space. Page-specific Home/Research cards can reuse attachments. Formula tags are limited to attribute-free `sub` / `sup`; Unicode is retained without automatic formula conversion.
- PhD cards read name, joining year, and full biography; portraits remain page-editable native Image blocks. Bios open independently from a collapsed initial state. Empty bios omit the toggle. Alumni reads name, graduation year, and the exported `ag_current_position` field; PI remains editable page content.

### Appearance and interaction

- Applied Penn Blue `#011F5B`, Penn Red `#990000`, and white: navy header/headings, white hero emphasis with red underlines, and red links on white. Gold and pale-blue highlight alternatives were rejected during preview review.
- Set the visible wordmark to **Agarwal Lab**, using Manrope semibold. Set **Home** to normal title case with the same size/regular weight as neighboring navigation items, including saved Navigation blocks.
- Included the approved expandable phone menu and section scroll tracking. Touch selection follows the current section, and mouse-only hover styles avoid persistent touch highlights. Keyboard focus remains visible.
- Reduced automatic slide playback to 4 seconds; retained pause/play, previous/next, hover/focus/hidden-tab pause, and reduced-motion handling.
- Included the Home editor image/caption overlap fix. New Media Card slides use normal-flow captions and remain simultaneously visible while editing.
- Changed displayed/contact links from `riteshag@seas.upenn.edu` to the requested `riteshag@engineering.upenn.edu`, including saved blocks. This does not alter WordPress account/admin email settings or certify mailbox delivery.
- Kept the Penn Engineering logo bundled in the theme and preserved PI framing, scientific figure containment, and square PhD photos.

### Deployment and preservation

- Added **Appearance → Agarwal content update** to prepare reviewable draft conversions of saved pages. It reuses existing published records, requires explicit choices for unmatched placements, and never imports duplicate Pods entries.
- Applying a reviewed draft retains the original page URL/status and saves original content for rollback. Source-content checks reject stale drafts and rollback attempts that would overwrite newer edits.
- Latest approved image policy: the Penn Engineering logo is the only bundled image. Removed Quantum, Structured light, Phase change, PI, and PhD photo files after saving an outside-repository backup. Removed all theme image-import and sample-image fallback code. Empty Media Cards and photo slots display placeholders; old theme-file image references display placeholders without changing stored page content. Reviewed draft conversion leaves legacy figure placements unselected so the editor can select the correct existing cards. Existing uploads, attachments, Pods records, and explicitly selected cards remain unchanged. This supersedes the earlier temporary compatibility-image/import approach.
- Consolidated the former `PODS-FIELD-PLAN.md` and `WORDPRESS-HANDOFF.md` into this record and the operational README. Superseded planning instructions are removed.

### Verification

Final pre-commit audit, 20 December 2026:

- Re-ran the current theme in disposable WordPress 7.2 / PHP 8.3.38 installations with both SQLite and native **MariaDB 11.4.14**, using the exported Pods 3.3.9.5 configuration. MariaDB was bound only to loopback and no Windows service was installed.
- **167 server/HTTP assertions passed on MariaDB**: 95 integration, 13 record-preservation/placeholder, 23 boundary/role checks, 30 real HTTP checks, and 6 missing-plugin checks. SQLite also passed the 95 integration, 13 preservation, and 23 boundary checks.
- The HTTP checks exercised anonymous pages, required assets, search without JavaScript, malformed query parameters, anonymous/invalid-nonce rejection, the actual draft-preparation and apply forms, the review checkbox, REST draft editing, exact rollback, and stale-source rejection. Snapshots confirmed that these operations did not alter any Pods or attachment record.
- **135 browser/editor assertions passed on MariaDB**: 114 full desktop/phone checks and 21 placeholder checks. The full 114-check run also passed on SQLite. These include all six pages, navigation, filtering, biographies, slideshow timing/reduced motion, visible editor images and captions, saved-page validation, and all eight new layouts/parts. Mobile coverage is browser emulation, not a physical-phone test.
- The extended checks exposed and fixed two robustness issues: apply now explicitly requires a **Page** draft, and malformed legacy News URL metadata is treated as empty rather than causing a PHP type error. Regression checks cover both.
- The missing-plugin simulation proved that the theme can render placeholders without a fatal error, blocks conversion when content types are absent, and leaves Pods activated in the database.
- The final MariaDB application log contains no PHP warnings/fatal errors or database errors. Source UTF-8, JSON, PHP/JavaScript syntax, assets, and diff whitespace checks passed. Release archive and file fingerprints are retained outside Git with the test logs.
- This is a local pre-commit audit. Penn's actual hosting configuration, installed plugins, saved overrides, TLS, email delivery, caches, and deployment have not been certified. Rehearse the documented update on a copy of that site before applying it in production. No commit, push, or production change was performed.

Latest placeholder-only image policy verification:

- **95 integration assertions passed** with synthetic test images generated only inside disposable WordPress uploads. Old slide/Research conversions start empty; explicitly selected fixture cards still render normally.
- **13 preservation/placeholder assertions passed**, including unchanged snapshots of attachment and Pods data before/after rendering and preparation, preservation of uploaded portraits, blank legacy slides, logo exclusion, absent importer code, and the logo-only theme image directory.
- **21 browser assertions passed**: empty Home/Research/People image layouts fit 1280 px and 390 px, show framed text without sample images, and all eight fresh layouts/parts validate in the real WordPress editor without browser exceptions. Corrected the native empty PI Image block markup during this verification.
- PHP/JavaScript syntax and whitespace checks pass. No production WordPress database or uploaded file was accessed or changed. The removed source images, including the user's modified phase image, have safety copies outside Git.

The counts below record the earlier integration verification before the final placeholder-only image policy:

- Environment: disposable WordPress **7.2**, PHP **8.3.38**, Pods **3.3.9.5**, and the WordPress SQLite integration. Imported the user's four-Pod configuration into this local database and corrected the already-confirmed date-range separator in that local copy. Production records were not accessed or changed.
- **89 integration assertions passed**, covering actual Pods save/read behavior, formula markup, authors, dates, selections, server filtering, old/new layouts, anonymous endpoint protection, and guarded apply/restore.
- **6 focused migration-safety assertions passed**, including portrait import/reuse, preservation of alt/caption text, logo exclusion, stale image references, custom-gallery preservation, and ambiguous-match refusal.
- **102 full browser assertions passed** across all six pages at 1280 px and 390 px, including image loading, palette/navigation typography, expandable mobile menus, section selection, bios, live catalog filtering, and real Gutenberg validation of five saved pages.
- **18 focused editor/browser assertions passed**, including all eight starting layouts/parts, the five saved editors, three visible editor images with captions beneath them, four-second playback, reduced-motion pause, and logged-out catalog access. Some editor checks overlap the full browser run.
- All PHP files and theme JavaScript pass syntax checks; `git diff --check` passes. Test fixtures, credentials, dependencies, browser profiles, and screenshots stay outside the repository.

SQLite produced Pods attachment-cleanup SQL diagnostics when the disposable fixtures were replaced; this is not a MySQL test. The Penn site's actual saved content, MySQL database, plugin interactions, hosting caches, and final deployment still require the staging/live checks described in README. No claim of a completed Penn deployment or verified mailbox delivery is made.

## Earlier work retained

The first WordPress release converted the approved static layout to editable block pages, local fonts, shared header/footer, citation blocks, and a JSON catalog. The later mobile preview established an expandable menu and scroll-following section selection. The PhD preview established independent collapsible bios. The Penn preview established the final palette and compact linked-headline News layout. Those approved decisions are implemented in version 2; alternate color candidates and a Research Topic Pod remain outside scope.
