# Agarwal Lab WordPress theme

Version 2 connects the approved Penn design to the four existing Pods content types. WordPress owns records, page selections, and uploaded media. There is no build step, remote font service, or publication JSON database. The installed theme's identity remains **Agarwal Group**; its visible wordmark is **Agarwal Lab**.

Requires WordPress 6.6+, PHP 7.4+, and the existing Pods configuration. Tested configuration: Pods 3.3.9.5. See [release notes](RELEASE_NOTES.md) for the completed changes and verification results.

Version **2.1.3** uses one selected-publications editor for all Research sections, crops uploaded PhD photos into square frames, and adds an explicit **Add PhD card** button below the PhD grid. Page-local patterns remain directly editable inside **Edit Page**, including layouts tagged with `metadata.patternName`. Pattern metadata, shared originals, explicit locks, uploads, and record data are preserved. Manual selections have no fixed count limits. There is no separate content-update menu. Publication author formatting retains the corrected 2.0.2 rule below.

## Deploy an existing site

1. Back up the **WordPress database, uploads, and installed theme**, and record the currently deployed Git commit. A Git backup alone does not contain Pods records, page blocks, Site Editor customizations, or uploads.
2. Rehearse this release on a staging copy of the Penn site with its actual Pods records and saved pages. Keep the existing theme folder name and Pods plugin active. Updating the theme does not import schemas, reset records, or overwrite pages.
3. Deploy the reviewed commit through the existing **Deployer for Git** Theme/main workflow. Do not run the fresh-install setup on an existing site.
4. Reopen **Pages → All Pages → choose page → Edit** after deployment so the editor receives the current settings. Page-local Research/People patterns allow individual card selection directly. Recognized old Gallery, PhD, paper, and News placements are prepared as editable blocks within this screen. Layouts actually stored in a shared synced pattern are copied into the page; the shared original is not changed. Preparation is read-only on the server and makes an ordinary unsaved editor change; it does not create another page or publish anything.
5. Click a card or list. Choose published records in its controls or the standard Block settings sidebar. Select the corresponding Home Media Cards for slides and Research Media Cards for figures. Home slideshow slots provide Home placement automatically; the three original slots retain Quantum/Photonics/Phase emphasis. Additional slides can choose any heading emphasis. Cards sharing an attachment are not guessed when the match is ambiguous.
6. Add/remove/reorder items normally. Use **Remove image** or **Remove photo** to clear a placement without deleting Media Library files. Use the block menu's normal Delete/Remove action to remove a whole card, list, or section. PhD cards have a single Person selector plus standard Media Library photo controls; bios can be opened in the editor preview.
7. Preview desktop/phone appearance, then use the normal **Save/Update** button. Repeat for People and Research as needed. Only the edited page is saved; Pods definitions, records, and uploads are not rewritten. Ordinary text and custom content stay editable. Unknown custom layouts are kept rather than discarded.
8. Clear applicable page/CDN/browser caches and check logged-in/logged-out pages. Saved Site Editor templates/global styles can override theme files; reconcile those customizations rather than resetting them indiscriminately.

There are no activation-time migrations, scheduled imports, automatic publication lookups, or JSON synchronization. Dates entered while this release is being prepared stay in WordPress and are read on subsequent requests, subject to host page caching.

### Rollback

Before saving, use the editor's normal Undo to reverse prepared changes. After saving, use **Page → Revisions** to restore the previous page content. Restore compatible page content before downgrading to a theme that lacks these blocks, then deploy the earlier recorded commit. Keep uploads and Pods records. Retain the database/uploads backup for broader recovery; the previous version's original-content snapshots are also left intact.

## Edit content and choose placements

Add/edit shared records through **Publications**, **People**, **News**, or **Media Cards**. Arrange and select them inside **Edit Page**. Only published, non-password-protected records appear publicly or in selectors. Use **Refresh records** after publishing an entry in another tab; a full editor reload is not required.

In **Pages → All Pages → choose page → Edit**, select the relevant block and use its settings sidebar:

| Block | Use |
| --- | --- |
| Selected publications | Choose/order any number of papers. All three Research sections use this same control. An unavailable old reference remains as a replaceable/removable selection; it is never assigned to an unrelated record. |
| Publication catalog | All published papers, 10 per page, with search/year/topic filters and a working server-rendered fallback. |
| Research slideshow | Add/reorder its Media Card blocks using the normal block controls. The editor shows all slides; the website rotates every 4 seconds. |
| Media Card | Choose the record and Home/Research placement. Framing / Home heading emphasis associates the slide with Quantum, Photonics, or Phase change without adding a Pods field. |
| PhD card | Choose a Person once. Choose/replace/remove the photo through Media Library controls. A blank photo uses a placeholder. Duplicate or add the block for another PhD; remove it normally. |
| PhD cards | The existing grid has an **Add PhD card** button. It inserts a blank card inside the grid and selects it so you can choose a published PhD and photo. Add as many as needed; no seven-person cap. |
| Alumni list | Show all published Alumni by graduation year, or choose and order individual records. |
| Selected news / News archive | Select/order any number of stories, or show the date-sorted paginated archive. Manual selections are not truncated to the archive's page size. |

PI prose, Research descriptions, and other ordinary page text stay editable as native WordPress blocks. For the PI photo, select the empty Image block inside its photo slot and choose an existing Media Library image. PI has no People record. Uploaded PhD photos use a square cropping frame with `object-fit: cover` in the editor and on the website; the uploaded file is retained at its original dimensions. Scientific figures use a contained 4:3 frame, and PI framing stays as before. PhD bios start closed, open independently, and retain their complete text; an empty bio has no toggle.

Media captions join nonempty **bold caption**, explanation, and linked link text with **one space** between components. Enter punctuation in the fields. Research cards can omit the bold caption. A link URL belongs behind its link text; no URL makes that text plain. Optional HEX backgrounds override placement defaults. Home and Research may select different Media Card records that reuse the same attachment.

Default frames remain white (`#ffffff`) for Quantum/Structured light, `#191416` for the Home Phase-change slide, and `#1f1820` for the Research Phase-change figure. Home Quantum padding stays at 10 px; Research uses its existing unpadded figure.

News uses its **Name** as the linked headline and displays the News content beneath it. An absent Article link leaves the headline plain. There is no separate News link-text field.

## Field mapping verified against the export

Native Publication/News/Media Card Titles are internal labels; People uses native Title for the person's name. No theme deployment recreates these definitions.

| Pod | Fields read by the theme |
| --- | --- |
| `publication` | `ag_paper_name`, `ag_authors`, `ag_journal`, `ag_publication_state`, `ag_publication_year`, `ag_publication_date`, `ag_article_url`, `ag_research_topics` |
| `person` | native Title, `ag_person_type` (`phd` / `alumni`), `ag_joining_year`, `ag_biography`, `ag_graduation_year`, **`ag_current_position`** |
| `lab_news` | `ag_news_name`, `ag_news_date`, `ag_news_content`, `ag_news_url` |
| `media_card` | `ag_image`, `ag_caption_bold`, `ag_caption_text`, `ag_caption_link_text`, `ag_caption_link_url`, `ag_background_color` |

Publication date is a **separate optional Date field**; keep the existing numeric Year and its data. Use `YYYY-MM-DD` input (`yy-mm-dd` in Pods' input-format setting), allow empty values, and use **`1900:2100`** for Year Range. The user confirmed correcting the previous hyphenated range restored the control. Display uses only the year. Sorting uses full dates descending; year-only records follow dated records within the same year. Empty dates never become today. News uses its own News date rather than the date the record was entered.

Enter authors separated by **semicolons**, preferably using full names. Version **2.0.2** uses this exact display rule: with **three or fewer authors other than Ritesh**, list all of them, followed by **`, R. Agarwal`**. With **more than three other authors**, list the first three, followed by **` et al., R. Agarwal`**. There is no middle-dot separator. Recognized entries include `Ritesh Agarwal`, `R. Agarwal`, `R Agarwal`, `Agarwal, Ritesh`, and `Agarwal, R.`; the final credit appears only when his name is actually entered. PHP supplies the formatted author text to the browser so the initial and filtered lists agree.

Publication search also matches the native identification Title, while the displayed paper title remains the formatted Name. Search treats common dash variants and plain/Unicode chemical digits consistently. It does not expose drafts, password-protected entries, or blank public Names; no Pod field or saved entry is rewritten.

For formulas in the Name, News content, or Media caption fields, enter explicit markup such as `In<sub>2</sub>Se<sub>3</sub>`. Those exported fields allow `sub sup`; the theme permits these tags without attributes. It also retains Unicode. There is no automatic chemistry parser. Rich formatting pasted from Word belongs in native rich-text page blocks; plain Pods inputs are not Word editors.

## Assets and source

The Penn Engineering logo is the only bundled image. The five content images were removed from the repository after a safety copy was saved outside it, including the pre-existing `phase.webp` change. Local fonts and their licenses remain. Empty slots display text placeholders; selecting a real Media Card or a Media Library photo replaces that placement. There is no image-import routine or sample-image fallback. Existing WordPress uploads, attachments, Pods records, and explicitly selected Media Cards are preserved. Legacy native slide/Research Image blocks display placeholders until replaced with the new Media Card placements, including when their old files are already in uploads. A saved portrait block that still points to a removed theme file also displays a placeholder. These display changes do not rewrite stored content or delete any files from WordPress. Existing uploaded portraits and explicitly selected Media Cards remain visible. Publication records and seeded People/News data are not bundled as runtime sources.

| Path | Purpose |
| --- | --- |
| `inc/content.php` | Pods-owned record readers, media/people/news rendering, protected editor choices |
| `inc/publications.php`, `publications.js` | Shared WordPress catalog, citations, server/browser filtering |
| `inc/editor.php`, `blocks/page-editor.js` | Read-only preparation within Edit Page; normal WordPress save/undo/revisions |
| `inc/migration.php`, `inc/legacy.php` | Legacy reference matching and retained historical recovery helpers; no separate editor menu |
| `inc/setup.php` | Fresh-install empty layouts and the bundled logo block |
| `blocks/`, `patterns/`, `templates/`, `parts/` | Editor controls, layouts, and shared parts |
| `style.css`, `theme.json`, `editor.css`, `script.js` | Penn presentation, editor layout, navigation, slideshow |
| `tests/` | Disposable-local WordPress and browser regression checks |

`inc/legacy.php` contains only hashes identifying old saved paper references, not titles, authors, or a second database. Matching is exact after basic normalization; ambiguous records require a manual choice. Existing Generic Posts are preserved in WordPress, but converted News placements use `lab_news`.

## Verification

`tests/editor-consistency.php` prepares mixed known/unknown paper references, a portrait-shaped upload, and seven existing PhD cards. `tests/editor-consistency.cjs` checks the same list UI in all three Research sections, replacement/add/remove and Save/reload, square editor/public photo geometry at desktop/phone widths, and adding an eighth published PhD with a photo. It also checks the original file hash and the Pods/attachment snapshot after page editing.

`tests/pattern-editing.php` creates native page patterns using the exact `metadata.patternName` structure supplied from Penn and checks the Page-only editor setting. `tests/pattern-editing.cjs` exercises actual mouse selection, dropdown replacement, Save/reload, retained metadata, and explicit-lock enforcement. This covers the native unsynced-pattern mode that the earlier shared-reference tests missed.

`tests/synced-patterns.php` checks page-local copies of Research/People synced layouts, nested references, unrelated patterns, protected/unpublished content, overrides, and cycles. The normal `tests/editor-workflow.php` fixtures also store Research and People inside synced patterns, so the real browser rehearsal exercises the selection failure reported in 2.1.0. `AGARWAL_EDITOR_SELECTION_REVIEW=1` captures the corrected card controls after that rehearsal.

The release checks use disposable WordPress 7.2 / PHP 8.3.38 with Pods 3.3.9.5 and native MariaDB 11.4.14. Coverage includes actual Pods save/read behavior, privacy and role boundaries, filtering, date sorting, formulas, unrestricted manual selections, missing-plugin behavior, image placeholders, and preservation of Pods/attachment records. Browser checks exercise the actual page editor, Media Library, Undo/Redo, selection/reordering/removal, Save/reload, collapsible bios, captions, background fill, and Home heading emphasis. See [RELEASE_NOTES.md](RELEASE_NOTES.md) for the verified release results. Local tests do not certify the Penn host's database, plugins, caches, saved overrides, TLS, or mailbox delivery.

The regression scripts require an explicit `define( 'AGARWAL_DISPOSABLE_TEST_SITE', true );` marker in the disposable site's `wp-config.php`. They accept only localhost SQLite or a native database named `agarwal_audit_*` on `127.0.0.1:3307`. `tests/integration.php` requires `AGARWAL_TEST_WP` (that disposable WordPress directory with the exported Pods imported) and `AGARWAL_TEST_FIXTURES` (temporary legacy inputs). It deletes/recreates fixture records in that guarded database and generates synthetic test images in its uploads. Generate legacy inputs from baseline commit `563cb813bc9ffdccabfe294589461c3f6bad344f`: `pubbase.json` as `legacy-publications.json`, and `patterns/{home,research,people,news,contact}.php` as `old-{name}.php`. Do not point these scripts at a working content database.

`tests/migration-safety.php`, `tests/precommit.php`, and `tests/without-pods.php` cover preservation, boundaries/roles, and one-request plugin unavailability. The last simulation filters only its local request's plugin list; it does not deactivate Pods in the database. `tests/browser.cjs` and `tests/patch-browser.cjs` use Node 22+, local fixture URLs, and an isolated headless browser CDP session on port 9225. `AGARWAL_PLACEHOLDERS_ONLY=1` selects the empty-layout run. For the page-editor rehearsal, generate saved legacy layouts with `tests/patch-fixtures.php`, then run `tests/editor-workflow.php` and `tests/editor-workflow.cjs`. The latter requires `AGARWAL_TEST_PHP` and checks that every Pods/attachment record remains unchanged after actual page saves and photo controls. `tests/http.cjs` uses the same PHP path and its guarded CLI-only `http-state.php` reader to check public HTTP output, REST nonce/permission rejection, and read-only editor preparation. `tests/author-contract.cjs` compares exact PHP/browser author output. `AGARWAL_BROWSER_FIXTURES` points to the outside-Git directory containing local URLs, temporary authentication cookies, and pattern inputs. Test installations, credentials, generated images, logs, screenshots, and release archives stay outside this repository.
