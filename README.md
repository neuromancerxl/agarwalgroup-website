# Agarwal Lab WordPress theme

Version 2 connects the approved Penn design to the four existing Pods content types. WordPress owns records, page selections, and uploaded media. There is no build step, remote font service, or publication JSON database. The installed theme's identity remains **Agarwal Group**; its visible wordmark is **Agarwal Lab**.

Requires WordPress 6.6+, PHP 7.4+, and the existing Pods configuration. Tested configuration: Pods 3.3.9.5. See [release notes](RELEASE_NOTES.md) for the completed changes and verification results.

Version **2.0.1** corrects the frontend issues reported after deployment, including duplicate menu controls, section-navigation borders/stickiness, link feedback, and publication formatting/search. It does not write Pods records or saved pages. The corrected CSS also covers saved layouts that have not yet been converted; collapsible PhD bios still belong to the Pods-connected PhD card.

## Deploy an existing site

1. Back up the **WordPress database, uploads, and installed theme**, and record the currently deployed Git commit. A Git backup alone does not contain Pods records, page blocks, Site Editor customizations, or uploads.
2. Rehearse this release on a staging copy of the Penn site with its actual Pods records and saved pages. Keep the existing theme folder name and Pods plugin active. Updating the theme does not import schemas, reset records, or overwrite pages.
3. Deploy the reviewed commit through the existing **Deployer for Git** Theme/main workflow. Do not run the fresh-install setup on an existing site.
4. In WordPress's left sidebar, open **Appearance → Agarwal content update**. For each page, check the proposed matches to published Pods records. Ambiguous or absent matches require an explicit choice; selecting **Remove this old placement** removes only that placement, never the record. Custom content that cannot be converted safely requires manual editing.
5. Click **Prepare draft preview**. The original page remains unchanged. Use **View draft** and **Edit draft selections** to review the result. Old slide/Research image placements start as empty Media Card slots. Old theme-file portraits become empty photo slots. Select the correct existing cards and photos in the draft. No images are imported or uploaded by this action. The Penn Engineering logo stays bundled in the theme.
6. Check each preview on desktop and phone: slides/captions/backgrounds, chosen papers, two Home news items, People portraits/bios, catalog filters, and News order. Publish content records in their dashboard menus if they should appear in selectors. Do not publish the preview page itself.
7. When the draft is correct, return to **Appearance → Agarwal content update**, check the review/backup box for that page, and click **Apply reviewed draft to original page**. It retains the original URL, title, and publication status. Newer edits to the original invalidate the draft rather than being overwritten.
8. Clear the site's applicable page/CDN/browser caches. Check the actual public Penn pages and their editors while logged out and logged in. Site Editor templates/global styles can override theme files; reconcile those saved customizations on staging rather than resetting them indiscriminately. Remove the temporary draft previews through Pages when finished.

There are no activation-time migrations, scheduled imports, automatic publication lookups, or JSON synchronization. Dates entered while this release is being prepared stay in WordPress and are read on subsequent requests, subject to host page caching.

### Rollback

While version 2 is active, **Appearance → Agarwal content update → Restore previous page content** restores its original-content snapshot if the applied page has not subsequently changed. WordPress revisions remain available for reconciling later edits. Restore converted pages before downgrading the theme: the older theme does not register the new blocks. Then deploy the previously recorded commit. Keep uploads and Pods records; no downgrade should delete them. Restore the database backup if broader changes need reversing.

## Edit content and choose placements

Add/edit records through **Publications**, **People**, **News**, or **Media Cards** in the dashboard. Only published, non-password-protected records appear publicly or in the theme selectors. Save/reload the page editor after adding records to refresh choices.

In **Pages → All Pages → choose page → Edit**, select the relevant block and use its settings sidebar:

| Block | Use |
| --- | --- |
| Selected publications | Home: manually choose/order up to 7 papers. Enable Research selection for up to 3 papers per section. |
| Publication catalog | All published papers, 10 per page, with search/year/topic filters and a working server-rendered fallback. |
| Research slideshow | Add/reorder its Media Card blocks using the normal block controls. The editor shows all slides; the website rotates every 4 seconds. |
| Media Card | Choose the record and Home/Research placement. Framing / Home heading emphasis associates the slide with Quantum, Photonics, or Phase change without adding a Pods field. |
| PhD card | Choose the People record. Select/replace its ordinary Image block using Media Library. A blank image uses a placeholder. Duplicate the card to add another PhD. |
| Alumni list | All published Alumni records, newest graduation year first, showing name, year, and current position. |
| News records | Home: select/order two stories. News page: all stories by News date descending, 10 per page. |

PI prose, Research descriptions, and other ordinary page text stay editable as native WordPress blocks. For the PI photo, select the empty Image block inside its photo slot and choose an existing Media Library image. PI has no People record. PhD photos stay square, scientific figures use a contained 4:3 frame, and PI framing stays as before. PhD bios start closed, open independently, and retain their complete text; an empty bio has no toggle.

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
| `inc/migration.php`, `inc/legacy.php` | Explicit draft conversion, exact legacy identifier matching, guarded apply/restore |
| `inc/setup.php` | Fresh-install empty layouts and the bundled logo block |
| `blocks/`, `patterns/`, `templates/`, `parts/` | Editor controls, layouts, and shared parts |
| `style.css`, `theme.json`, `editor.css`, `script.js` | Penn presentation, editor layout, navigation, slideshow |
| `tests/` | Disposable-local WordPress and browser regression checks |

`inc/legacy.php` contains only hashes identifying old saved paper references, not titles, authors, or a second database. Matching is exact after basic normalization; ambiguous records require a manual choice. Existing Generic Posts are preserved in WordPress, but converted News placements use `lab_news`.

## Verification

The final audit passed on disposable WordPress 7.2 / PHP 8.3.38 with Pods 3.3.9.5 and native MariaDB 11.4.14: **167 server/HTTP assertions and 135 browser/editor assertions**. SQLite regression checks also passed. Coverage includes actual Pods save/read behavior, privacy and role boundaries, filtering, date sorting, formulas, placement limits, missing-plugin behavior, image placeholders, real HTTP preview/apply/restore forms, preservation of all Pods/attachment records, and desktop/phone editor behavior. Two robustness fixes found by these checks are recorded in [RELEASE_NOTES.md](RELEASE_NOTES.md). Local tests do not certify the Penn host's database, plugins, caches, saved overrides, TLS, or mailbox delivery.

The regression scripts require an explicit `define( 'AGARWAL_DISPOSABLE_TEST_SITE', true );` marker in the disposable site's `wp-config.php`. They accept only localhost SQLite or a native database named `agarwal_audit_*` on `127.0.0.1:3307`. `tests/integration.php` requires `AGARWAL_TEST_WP` (that disposable WordPress directory with the exported Pods imported) and `AGARWAL_TEST_FIXTURES` (temporary legacy inputs). It deletes/recreates fixture records in that guarded database and generates synthetic test images in its uploads. Generate legacy inputs from baseline commit `563cb813bc9ffdccabfe294589461c3f6bad344f`: `pubbase.json` as `legacy-publications.json`, and `patterns/{home,research,people,news,contact}.php` as `old-{name}.php`. Do not point these scripts at a working content database.

`tests/migration-safety.php`, `tests/precommit.php`, and `tests/without-pods.php` cover preservation, boundaries/roles, and one-request plugin unavailability. The last simulation filters only its local request's plugin list; it does not deactivate Pods in the database. `tests/browser.cjs` uses Node 22+, local fixture URLs, and a headless browser CDP session on port 9225. `AGARWAL_PLACEHOLDERS_ONLY=1` selects the empty-layout run. `tests/http.cjs` additionally requires `AGARWAL_TEST_PHP` and uses its guarded CLI-only `http-state.php` reader to verify real HTTP form operations and record snapshots. `AGARWAL_BROWSER_FIXTURES` points to the outside-Git directory containing local URLs, temporary authentication cookies, and pattern inputs. Test installations, credentials, generated images, logs, screenshots, and release archives stay outside this repository.
