# Release notes

## 2.1.3 — Consistent Research lists and expandable PhD cards

- **One Research paper editor.** Nanophotonics/PCM stayed as individual legacy references when any entry could not be matched to a published Pods record. Those groups now become the same selected-publications list used by QM. Every unresolved reference remains in its original position as an unavailable selection that can be replaced or removed. Numeric selections remain compatible; the block schema also permits retained legacy strings. Unrelated custom content is preserved. Old instructions directing users to block settings were replaced with inline-selection instructions.
- **Square uploaded PhD photos.** Use a dedicated square frame and cover-cropped image instead of relying on an image's aspect-ratio declaration while its intrinsic HTML dimensions still apply. This covers the editor, public rendering, and legacy-card fallback without resizing, replacing, or deleting the uploaded file. PI and scientific figure framing are unchanged.
- **Add PhD card.** Recognized existing PhD grids gain a native nested-block container with an explicit Add PhD card button. Adding inserts/selects a blank card within the existing grid; choose its Person and Media Library photo using the current controls. There is no fixed card limit. Existing cards, ordering, explicit locks, and supported metadata are preserved. Explicitly customized native layouts are kept. New People starter layouts use the same container.
- Preparation remains an ordinary unsaved Edit Page change. Review and save the Research/People pages after deployment. No Pods definitions or records are imported or rewritten. The Home alignment preview remains deferred.

Verified on disposable WordPress: all three Research list controls, retained unresolved slots, picker replacement/add/remove, Save/reload, square portrait geometry in editor/public desktop/phone views, adding an eighth PhD with a selected record/photo, and unchanged upload bytes and Pods/attachment records. The focused run passed 12 server checks and 19 actual browser checks, with no invalid saved blocks or uncaught browser exceptions. Preservation, role/boundary, missing-plugin, and HTTP regressions also passed. Local results do not certify Penn deployment.

## 2.1.2 — Direct card selection in native page patterns

Corrects the diagnosis of the remaining selection failure. The supplied Research content starts with a normal `core/group` carrying `metadata.patternName: "agarwal/research"`, not a `core/block` shared reference. WordPress automatically gives such unsynced patterns restricted content-only editing. This disables custom card blocks and produces the whole-layout highlight and Edit pattern toolbar, even when the theme's page preparation succeeded. Version 2.1.1 did not address that separate mechanism.

- Use WordPress's `disableContentOnlyForUnsyncedPatterns` setting in Page editors so paper, Media Card, and Person controls can be selected directly. The pattern metadata and saved content are retained; no metadata-stripping migration or database rewrite is introduced.
- Keep explicit `templateLock` restrictions, normal role/capability checks, and the Post, shared-pattern, and Site editors unchanged. Existing shared-reference preparation remains available where a real `core/block` reference is used.
- Reproduced the disabled-card state with the supplied native metadata before applying the correction. The focused browser test then selected and replaced Research paper/image records and a PhD record through their actual controls, saved normally, and reopened both pages with the selections and pattern metadata retained. Pods and attachment records remained unchanged. No uncaught browser exceptions occurred.
- Regression coverage now includes native unsynced-pattern metadata, in addition to the earlier plain-block and synced-reference fixtures. The Page-editor setting is checked against other editor contexts and explicit locks. The Home alignment preview remains deferred and is not included in this patch.

Verification: reproduced the disabled-card state on the previous settings, then passed 20 focused browser checks with the supplied metadata, actual picker replacement, Save/reload, retained pattern metadata, explicit-lock enforcement, and an unchanged Pods/attachment snapshot. The Page-only settings check, 24 HTTP checks, 26 role/boundary checks, and PHP/JavaScript syntax checks also passed on the disposable local WordPress site. These results do not certify a Penn deployment.

After deploying 2.1.2, reopen the Research/People **Edit Page** screens to receive the new editor settings. Choose cards directly and save selections normally. On 2.1.1, Edit pattern can temporarily enter the restricted section for editing; it is not evidence that the layout is a globally shared synced pattern.

## 2.1.1 — Select Research and People cards inside Edit Page

The Research/People starting layout could be stored as a synced pattern (`core/block`). Version 2.1.0 prepared ordinary page blocks but did not inspect those references. WordPress therefore selected the whole pattern and offered Edit pattern instead of exposing the cards' controls. This is separate from the theme deployment or publication status.

- Prepare recognized Research/People patterns as individual blocks within the current page editor, using the same selectors as Home. This also handles a shared layout whose inner cards are already dynamic; no extra Pods fields or separate editing screen are introduced.
- Keep the original shared pattern unchanged. The copy is an ordinary unsaved page edit, with normal Undo/Redo, Preview, Save, and Revisions. Other pages using the original pattern retain their existing content.
- Correct the Research image's editor hit area: float the selectable Media Card block rather than floating its disabled preview outside that block. Clicking the image now targets its own controls instead of the surrounding description. This change is limited to editor layout; public figure framing is unchanged.
- Limit the behavior to recognized Research/People content layouts. Unrelated shared patterns stay synced. Missing, unpublished, protected, cyclic, or overridden patterns are preserved rather than expanded or having their contents discarded. The working Home editing controls are unchanged.
- Extend the real WordPress editor rehearsal to start Research and People inside synced patterns and use actual mouse clicks on paper/image/person previews. Verify record replacement, photo controls, Save/reload, public rendering, and unchanged shared-pattern source as well as unchanged Pods/attachment records.

Verified locally: 35 editor preparation checks, 17 synced-pattern safety checks, 46 complete browser/editor workflow checks, 24 HTTP checks, and 26 role/boundary checks passed. Actual clicks selected the individual Research paper list, Research image, and PhD card. Research selections survived Save/reload; original shared patterns and all Pods/attachment records were preserved. Inspected the resulting editor controls at 1440 and 900 px. These checks used a disposable WordPress site with synthetic content, not Penn's database.

Deployment and saving remain separate: after this patch is deployed, reopen **Edit Page**, choose/review the cards, then use normal Save. Penn deployment is not performed by the local regression tests.

## 2.1.0 — Edit content directly in Edit Page

Replaces the separate content-update screen with controls in the normal WordPress page editor. This release corrects the editing workflow; it does not import records, recreate Pods fields, or change uploaded files.

- **Edit Page is the working screen.** Recognized existing slides, Research figures, PhD cards, paper selections, and News placements become editable blocks when the page opens. Preparation is read-only on the server and becomes an ordinary unsaved editor change. Use normal Undo/Redo, Preview, Save/Update, and page Revisions. Concurrent typing is retained rather than overwritten by a late preparation response. Unknown custom blocks and shared Gallery captions are preserved.
- **No fixed selection limits.** Add, replace, remove, and reorder selected papers, News stories, slides, and Alumni. Removed the old 7-paper, 3-research-paper, 2-news, and hidden 100-ID limits. The complete catalogs retain pagination; manual page selections are not truncated to a catalog page size.
- **Slides and Research figures select existing Media Cards.** Captions and background HEX values come from the chosen record. Home slides inherit Home placement; the original three slots retain Quantum/Photonics/Phase heading emphasis. Ambiguous attachment matches require a choice rather than guessing which caption to use. Remove image clears the placement without deleting an upload. All slides remain visible in the editor with captions in normal flow.
- **PhD cards use one Person selection.** Unambiguous existing names connect once inside the page editor. Choose/Replace/Remove photo uses the standard WordPress Media Library. Photos remain page-owned, square, and removable independently of the Person record. Bios start collapsed and can be opened both in the editor preview and on the website. The PI remains native page content.
- **No separate content-update menu.** Historical recovery helpers and previous snapshots remain available in the code for compatibility, but the retired screen is not registered. Refresh records reloads published choices after editing a Pod in another tab without discarding page edits.
- **Preservation and access.** Preparation requires permission to edit the specific Page; the actual save uses WordPress's normal permissions and revision system. Preview rendering uses POST requests, avoiding long URLs when carrying old markup. No deployment-time page writes, schema imports, sample-image imports, or automatic media deletions were added. The 2.0.2 author rule is unchanged.

After deploying, open **Pages → All Pages → Home → Edit**, choose the Home Media Cards, preview, and save normally. Repeat for People and Research. The public saved layout remains unchanged until its page is saved; a theme deployment alone does not rewrite it. Only published, unprotected Pods records appear in selectors.

Verified on disposable WordPress 7.2 / PHP 8.3.38 / Pods 3.3.9.5 / MariaDB 11.4.14:

- 110 integration checks; 31 page-editor server checks; 24 real HTTP checks; 13 preservation checks; 26 boundary/role checks; 6 missing-plugin checks.
- 37 complete page-editor workflow checks, including real picker input and the Media Library, normal Undo/Redo, adding beyond former limits, reordering/removal, Save/reload, public rendering, and an unchanged snapshot of all Pods/attachment records after those saves.
- 114 browser/editor regressions and 332 frontend checks across saved/native and Pods layouts, logged-in/logged-out views, desktop/narrow/phone widths, actual pointer hover, scroll tracking, and a single expandable mobile menu. No uncaught browser exceptions.
- 51 exact-output author checks across PHP and browser paths. PHP/JavaScript/JSON syntax checks passed. Test installations, synthetic images, cookies, logs, and screenshots remain outside Git.
- Inspected fully loaded Home/People editor screenshots at 1440, 900, and 640 px and their saved public layouts. Captions stay beneath images; photo controls have spacing; PhD bios collapse independently. The Home red underline was checked visually and by computed style after its transition settled.

Penn deployment and checks against its actual saved pages are separate steps. These results do not claim that the production site has been updated or that host-specific behavior is certified.

## 2.0.2 — Correct author count, truncation, and punctuation

Supersedes the incorrect P01 formatting shipped in 2.0.1. This is a display-only correction; it does not rewrite Authors or any other Pods data.

- **Three or fewer authors other than Ritesh:** list all other authors, then `, R. Agarwal`.
- **More than three authors other than Ritesh:** list the first three other authors, then ` et al., R. Agarwal`.
- Removed the middle dot from author credits. Ritesh's recognized full-name/initial variants still produce one final credit, only when entered. Other authors retain their original order. A legacy incomplete-author flag no longer overrides the explicit count rule.
- Updated PHP, the browser fallback, documentation, and integration/browser expectations. Added exact-output contract tests for zero through five other authors, Ritesh in different positions, aliases, absent authorship, duplicate group-author entries, and unrelated authors with the same surname. The browser continues to use the server-supplied formatted author text for initial/filter consistency.
- Verification: 51 exact-output checks passed across PHP, the actual browser fallback function, and its server-supplied-text path. All 110 disposable WordPress/MariaDB integration checks and 13 record-preservation checks passed with the corrected expectations; PHP/JavaScript syntax and diff whitespace checks passed. No Penn records were modified.

## 2.0.1 — Frontend fixes

P01–P09 and the additional People-formatting corrections below are included in this release. The user accepted the existing-photo behavior described under P10. Git publication and Penn deployment are separate steps; this release record does not certify a production deployment. This patch renders existing saved content correctly without updating Pods definitions, records, uploaded files, or saved page content. The editing-layer review remains separate.

### Implemented corrections

- **P01 — Author display:** three or more authors other than Ritesh now show the first other author only, followed by `et al. · R. Agarwal` when his name is entered. Recognizes full-name and common initial/surname variants. One or two other authors retain their names. The server supplies the same formatted credit to the browser. Authorship is not invented when absent.
- **P02 — News link feedback:** ordinary mouse-hover underlines cover both the saved core Query headlines and new Pods headlines on Home and News. The outline is a keyboard-focus indicator, separate from the hover treatment.
- **P03 — Research link feedback:** removed the wrapper underline so only the hovered title is underlined once; journal/year metadata remains plain.
- **P04 — Publication search:** includes the existing native identification Title as search-only text, normalizes common dash variants and Unicode chemical digits, and uses the same search index in PHP and the browser. The public title still uses Name. These correct confirmed search limitations; the user's actual Ge-Sb record/query has not been inspected, so its particular cause is not claimed as verified.
- **P05 — PI contact spacing:** restored a 24 px gap above the email/profile/publications row with a scoped rule that survives the nested Group margin reset.
- **P06 — Public editorial notes:** suppresses recognized saved People placeholder-explanation paragraphs at render time, retaining ordinary notes and image placeholders. The current starting layout already omits these explanations.
- **P07 — People and Research borders:** horizontal section bars now own both full-width outer rules; individual links no longer create staggered lower rules. Labels remain in a horizontally scrollable row when space is limited.
- **P08 — Section navigation:** stays sticky at intermediate widths and below, with appropriate logged-in toolbar offsets and anchor clearance. Current-section highlighting follows scrolling, including bringing an off-screen active tab into view. Wide-screen sidebars remain sticky.
- **P09 — Nested phone menu:** WordPress copies the `main-nav` class onto the inner list. The previous broad selector initialized both it and the enclosing navigation, generating two disclosure controls. Initialization now targets the actual navigation element, ignores nested matches, and is idempotent; root menu styling no longer adds a second separator to the inner list. A scoped fallback hides native overlay controls when the theme disclosure is active.

### Additional People formatting and photo decision

- **P10 — Existing portraits accepted; no image reset.** The user clarified that previously uploaded Ritesh and Sai Dutt photos may remain, provided they are no longer bundled in the theme and remain selectable in WordPress. That is the current behavior: only the Penn Engineering logo is bundled; old uploads and page selections are preserved. No portrait removal, importer, or image-behavior change is needed. The older theme had bundled both photos and could import them with `_agarwal_starter_file` metadata; the exact live attachment IDs/URLs have not been inspected.
- **P11 — Consistent People section divisions.** PI, PhDs, and Alumni headings now share the same full-width thin rule, 20 px padding below the heading, and 24 px gap before the content. The first PhD card row no longer adds a competing second rule; subsequent rows retain separators. Alumni's inherited thick core-table header rule is replaced by the same thin line color, for both saved and Pods-generated tables.
- **P12 — PI biography spacing.** Added a scoped 24 px gap after the appointment/Distinguished Scholar text before the biography, matching the existing corrected gap before the contact links. Also suppresses the exact obsolete saved Alumni placeholder-explanation note, while retaining ordinary notes.

### Verification and limits

- Verified in disposable WordPress 7.2 / PHP 8.3.38 / Pods 3.3.9.5 with native MariaDB 11.4.14. No Penn database or uploaded file was changed.
- Passed 110 integration, 13 preservation, 23 boundary/role, 6 missing-plugin, and 30 real HTTP checks. Preview/apply/restore retained exact original content and left all Pods/attachment records unchanged.
- Passed 328 frontend patch assertions across 1280, 900, 760, 640, and 390 px, on saved and converted layouts, both logged in and logged out. A further 24 focused interaction/visual checks include overlapping cases plus exact sidebar widths, inner-list separator removal, and the visibility of the active horizontally scrolled tab.
- Passed the existing 114 browser/editor regression checks, including actual four-second playback, reduced-motion pause, phone touch emulation, valid saved blocks, and captions below images. The slideshow timing test now explicitly uses a visible tab with the pointer outside the figure, since hidden-tab and hover pauses are intentional.
- Used real pointer hover and keyboard-focus actions; inspected screenshots of Home, Research, People, News, author/search results, and open/closed bios. The local screenshot review page and images are outside the repository.
- The additional People-formatting pass passed **57 rendered-browser checks** on saved and converted layouts at 1280, 900, 640, and 390 px, measuring all three heading divisions, appointment/biography/contact gaps, card-row separators, Alumni table rules, absent draft notes, and overflow. Inspected the PI/PhD/Alumni screenshots, including stacked narrow-screen PI content. Re-ran 13 preservation and 23 boundary checks successfully; the application log remained empty. Existing uploaded portraits are preserved as the user subsequently approved.
- PHP/JavaScript syntax and diff whitespace checks passed. The disposable WordPress application debug log was empty at completion.
- The previous checks did not cover the duplicated WordPress navigation class, actual saved News hover styles, or the requested first-author-only threshold. These now have targeted regression coverage.
- The exact live Authors strings and Ge-Sb record/query have not been supplied; the patch covers the confirmed implementation limitations with representative stored records, rather than claiming a verified diagnosis of unseen live data. Actual Penn cache/plugin/saved-override behavior still requires checking after an approved deployment.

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
