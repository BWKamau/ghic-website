# GHIC WordPress setup

This package provides an installable custom theme, a WordPress import file for site pages and editable milestones, and the GHIC Content Manager plugin for page photos, project updates, and event albums. The static source pages and WordPress package are maintained together.

## Install the theme and pages

1. In WordPress, go to **Appearance → Themes → Add New → Upload Theme** and upload `ghic-theme.zip`. Activate **GHIC Institutional**.
2. Install and activate the GHIC Content Manager plugin from `ghic-content-manager.zip` so the milestone post type is registered.
3. Install and activate WordPress's **WordPress Importer** from **Tools → Import**.
4. Import `ghic-content.xml`. Assign the imported pages and milestones to an authorised editor, and do not import comments or attachments.
5. Go to **Settings → Reading** and set the homepage to **GHIC Home**.
6. In **Settings → Permalinks**, click **Save Changes** once after activating the plugin so the custom post type routes are flushed.
7. In **Appearance → Menus**, create and assign a main menu in this order: About, Technology, Our impact, Partners, Updates, Gallery, Contact. Assign the footer menu if you want to customise it; the theme has working page-link fallbacks.
8. Apply `wordpress/.htaccess` (or equivalent host rewrite rules) at the WordPress document root. It preserves 301 redirects from the old `.html` URLs to the new page URLs.
9. Go to **Settings → General** and set the site title and tagline. The tagline appears in the footer.
10. Add approved photographs through the Media Library. Set alt text, captions, and a featured image when publishing a project update or gallery item.
11. Go to **Users → Add New** to give communications staff their own **Editor** accounts. Editors can manage pages, project updates, and gallery items without administrator access.
12. Install and configure the recommended plugins below; activate only one plugin per function.

The importer links the original image assets from this theme's `assets` folder. This package contains the GHIC logo, project poster, social preview, conceptual energy-system illustration, and clearly labelled illustrative stock placeholders. The placeholder image sources and licenses are listed in `assets/images/placeholders/IMAGE-SOURCES.txt`; none of the stock images depict GHIC, its site, equipment, people, or events.

## Recommended plugins

Install plugins from **Plugins → Add New Plugin** on the WordPress site. These are recommendations only; the theme does not silently install or activate plugins. Choose one plugin per category, keep it updated, and test it on staging before using it on the live site.

| Category | Recommended choice | Alternative | Setup notes |
|---|---|---|---|
| Security & firewall | Wordfence Security | Solid Security | Use one security suite, enable login protection and alerts, and confirm firewall settings with the host. A security plugin does not replace timely updates, strong unique passwords, least-privilege accounts, or hosting-level protection. |
| SEO | Yoast SEO | Rank Math | Use one SEO plugin. It will manage titles, descriptions, social previews and XML sitemaps; avoid duplicate SEO metadata or sitemap plugins. The theme's basic page description is only a fallback. |
| Performance / caching | WP Super Cache | LiteSpeed Cache, only on LiteSpeed hosting | Confirm the web server and host's existing cache first. Do not run multiple page-cache plugins or duplicate host/CDN caching without testing. |
| Backups | UpdraftPlus | Hosting-managed backups | Schedule database and file backups to separate, access-controlled storage. Verify a restore works and agree a retention schedule with the administrator. |
| Email delivery / SMTP | WP Mail SMTP | Hosting SMTP service | The GHIC contact form sends through WordPress `wp_mail()`. Configure authenticated delivery with the hosting administrator, set a monitored recipient under **Settings → General**, and test delivery; plugin installation alone does not ensure mail delivery. |
| WordPress content import | WordPress Importer | — | Install temporarily from **Tools → Import** to import the supplied page XML. It can be deactivated after migration. |

Plugins require a real WordPress installation and administrator access; they are not included in the theme ZIP. Check current compatibility, maintenance and licensing before installing. Assign staff Editor accounts rather than sharing an administrator login.

## Plugin setup still requiring GHIC details

The local site has the plugins installed, but installation alone does not provide production protection or delivery:

- **Wordfence:** The free license and firewall setup are incomplete. Register with a monitored GHIC email and complete the firewall wizard before relying on it.
- **Yoast SEO:** Confirm the GHIC organization name/logo in Site representation and review each page's search title and description. Do not connect third-party services unless GHIC wants them.
- **UpdraftPlus:** For local testing, files are scheduled weekly and the database daily, retaining two backups of each; no remote destination is selected and no initial backup has been run. These local copies do not protect against a lost or damaged computer. Choose access-controlled off-site storage and test a restore before production. XAMPP's disabled PHP ZIP extension makes the fallback archiver slower.
- **Contact form:** The form is present, but submissions will not be delivered until the site administrator sets a monitored inbox under **Settings → General** and verifies email delivery. Configure authenticated SMTP with the hosting administrator before launch.
- **WP Super Cache:** It is intentionally inactive on the local XAMPP site. Reassess it after the production host and any host/CDN caching are known.

Do not put email passwords, cloud tokens or SMTP credentials in this repository or in the chat. Configure them directly in WordPress or with the hosting administrator.

## Motion and interaction

The theme uses a shared editorial design system across the homepage and interior pages, with consistent image treatments, typography, spacing and card layouts. The primary green is sampled from the Sunex reference (#4AAB3D), paired with a light blue-grey surface (#F4F8FA) and pure-white page backgrounds. The navigation uses a white sticky header, green contact action and a clear active-page marker. The first published update or event album is presented as a featured card. Lightweight scroll reveals cover page sections, milestones, process and impact cards, partner details, and media cards; motion uses the browser's native `IntersectionObserver`, requires no animation library, and is disabled for visitors who prefer reduced motion. If JavaScript is unavailable, the content remains visible.

## Everyday editing

- **Pages:** Open **Pages → All Pages** and edit content using the WordPress editor. In the right-hand **Page** settings tab, expand **GHIC page photos** to see a Choose photo button for each marked photo location. Select an existing Media Library item or choose **Upload files**, add descriptive alt text and an optional caption, then Update the page. Unselected locations remain as visible placeholders.
- **Homepage, video and gallery presentation:** The homepage's **Project concept** image is editable under **GHIC page photos**. It currently uses an illustrative sunrise, not a photograph of the GHIC facility; replace it with approved GHIC photography when available. The homepage uses the local `GHIC INTRODUCTION.mp4` file, while the Technology page uses the local green-hydrogen introduction MP4. Replace those files in `assets/video` only when approved replacements are available. The homepage also features up to three recent published gallery albums automatically. On the Gallery page, replace **Gallery feature** with an approved image; published event albums below the introduction are managed separately in **Gallery albums**.
- **Contact page:** Edit **Pages → Contact** to update the enquiry categories, project location, and visit guidance. The contact form asks for a name, email, optional organisation, topic, message, and consent. It emails the details to the WordPress site email address using `wp_mail()`; submissions are not saved in the website database. Copy `contact-submit.php` from the project root to the WordPress document root so the form can reach its handler. Set a monitored recipient in **Settings → General**, configure authenticated SMTP with the hosting administrator, and test delivery before launch. For the static site, deploy the root `contact-submit.php` endpoint on a PHP-enabled host, configure the `GHIC_CONTACT_EMAIL` environment variable, and verify outbound mail. The endpoint does not include a recipient address by default. Update the Google Maps link or embed only after verifying the site pin; avoid publishing unconfirmed directions or visit arrangements.
- **Search descriptions:** Edit the optional **Search description** field in the page editor sidebar.
- **Milestones:** Use **Milestones → Add project milestone** to create or edit an entry. Set its date or period, short summary, and whether it appears on the Updates page, About page, or both. The milestones are rendered in publication order on the selected pages.
- **News:** Use **Project updates → Add project update**. Follow the Publishing checklist, write the title and story, add a short Excerpt, choose a Featured image, confirm the date, preview, then Publish. Published items appear on the Updates page. The Photo column shows entries that still need a featured image.
- **Event albums:** The import includes unpublished drafts for the **Groundbreaking Ceremony — Nyeri Hill Farm** and **GHIC Project Progress — 2026**; the drafts do not contain photos. Upload approved images to the Media Library, open the Groundbreaking draft under **Event albums**, then expand **Event album photos → Choose or upload photos**. Select several images for the event at once; use **Add more photos** later to add further batches to the same album. Add accurate alt text and captions, then use the arrows to order the photos. The first photo is the album cover. Confirm dates, event details and image permissions, preview, then Publish. Albums appear on the Gallery page with a photo count and accessible photo viewer. For the parallel static site, update `gallery.html` with the same approved images and captions and copy new assets into both the root and theme image folders.
- **Media Library:** Use **Media → Add New Media File** to upload approved images. Add alt text in the attachment details. The page-photo picker can also upload a file directly while choosing an image.
- **New sections:** In the editor, open the pattern inserter, choose **Patterns → GHIC sections**, then insert **GHIC section with two columns**, **GHIC project introduction**, or **GHIC feature cards**. Edit each inserted heading, paragraph, image, or button as a normal block.
- **Header and footer:** Open **Appearance → Editor** to edit the Header and Footer template parts. The navigation links are managed under **Appearance → Menus**; the social links are editable in the Footer template part.
- **Phase 2 and beyond:** The About page keeps the longer-term ambition editable as normal page content. Preserve its distinction between the funded initial project and future possibilities.
- **Funding acknowledgement:** The supplied A2D / UNIDO / UK Government / Archdiocese of Cologne / Starkmacher Impact statement is part of the editable Home and Partners page content. Retain the approved wording when editing.

The imported page bodies are currently stored as Custom HTML blocks, so their existing section copy and layout require editing the HTML rather than the visual block controls. Newly inserted GHIC patterns use normal editable blocks. Converting all existing page sections to native blocks is still required for fully visual editing throughout the site.

### What can be changed without code

- Administrators can edit header and footer template parts, menu links, social URLs, site title, logo, page titles, search descriptions, and page-photo fields in WordPress.
- Editors can create and edit project updates and gallery albums, and add new page sections with the GHIC block patterns when their account has page-editing access.
- Existing page-section text and layout are in Custom HTML blocks. They can be changed there, but not with the normal visual paragraph, image, and column controls.

### What still requires code or administrator access

- Converting existing Custom HTML sections into normal visual blocks, changing responsive styling, colors, typography, templates, or theme behavior requires theme code.
- Site-wide header, footer, menu, and social-link editing requires an Administrator account by default; the Editor role does not normally have WordPress theme-management permissions.
- Contact-form delivery, SMTP, spam protection, hosting security, backups, and production deployment need separate configuration; they are not made operational by the theme alone.

## Build the package

From the project root, run:

```powershell
.\wordpress\build-theme.ps1
```

The script also builds `ghic-content-manager.zip` alongside the theme and import XML.

The import XML assumes the proposed `ghic.adnyeri.org` address for WordPress importer metadata. Check the site's actual domain and hosting configuration before launch. The package does not include WordPress core, hosting, database setup, SSL, backups, SMTP, spam protection, or user accounts; arrange those with the hosting administrator.
