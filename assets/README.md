# GHIC website editing guide

## Pages

- `index.html` — homepage.
- `about.html` — About GHIC, proposed vision and mission, objectives, the funded Phase 1 demonstration and clearly identified longer-term development ambitions, location and milestones.
- `technology.html` — technology overview.
- `impact.html` — intended agricultural, healthcare and environmental impact.
- `partners.html` — partner roles and acknowledgements.
- `updates.html` — project milestones and news.
- `gallery.html` — the project feature-image placeholder and the Groundbreaking and Project Progress photo albums.
- `contact.html` — GHIC enquiry form, project location and visit information.
- `privacy.html`, `cookies.html` and `terms.html` — draft visitor information; have these reviewed before launch.
- `404.html` — recovery page for unknown URLs (configure it as the host's 404 response).

Each HTML file contains comments around its editable page sections and image placeholders. Navigation and footer markup are repeated in each page so the site works as a simple static website.

## Assets and code

- `css/styles.css` — shared colours, layout, responsive rules and visible image-placeholder styles. Change `--lime` for the bright brand accent.
- `js/script.js` — shared mobile navigation, current footer year and accessible section-reveal animations; loaded with `defer`.
- `images/logo/ghic-logo.png` — optimized display logo used in the site header, footer and favicon. The `-source.png` file preserves the original.
- `images/posters/ghic-groundbreaking-poster.jpg` — optimized project poster used in the gallery. The `-source.png` file preserves the original.
- `images/social/ghic-social-preview.jpg` — 1200 × 630 social sharing image referenced by page metadata.
- `images/illustrations/ghic-energy-system.svg` — editable conceptual illustration used in the homepage hero; replace it with approved facility photography when available.
- `images/` — place approved project photography here. Add meaningful `alt` text when adding or replacing images.
- `fonts/` — reserved for self-hosted fonts; the current site uses system fonts.
- `documents/` — reserved for approved publications and downloadable documents.

Images below the fold use native lazy loading where applicable; keep explicit image dimensions when replacing placeholders to reduce layout shifts. The homepage logo is preloaded as a high-priority image. The contact form posts to `contact-submit.php`, which validates submissions and emails them through WordPress or the host's mail service. Configure and test mail delivery on the deployment host. The site has no third-party script or client-side dependency bundles.

The GHIC website is its own project platform and identifies the Archdiocese of Nyeri as its institutional initiative without routing visitors away to the Archdiocese website. The About page separates the funded Phase 1 demonstration (March 2026–October 2028) from exploratory longer-term development stages; do not describe later ambitions as approved or funded commitments. The homepage's green impact panel is intentionally balanced by light neutral sections. Its original hero illustration is a project concept, not a photograph of a built facility. Scroll reveals respect reduced-motion preferences and leave content visible when JavaScript or browser support is unavailable.

The site does not use external stock photography or remote font services. Canonical and sitemap URLs currently assume `https://ghic.adnyeri.org/`; update them if the launch domain changes. At deployment, configure HTTPS, the host's custom 404 response, compression, caching, backups and any CDN/security controls with the hosting administrator. Review the draft privacy, cookies and terms copy against the real host configuration. Confirm project figures, partner attribution, event details and proposed institutional statements with GHIC before publishing. The A2D funding acknowledgement is intentionally prominent on the homepage and Partners page; keep its wording accurate and approved.
