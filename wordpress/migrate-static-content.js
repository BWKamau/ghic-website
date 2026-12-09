const fs = require("node:fs");
const path = require("node:path");

const root = path.resolve(__dirname, "..");
const pages = [
  ["index.html", "home", "GHIC Home"],
  ["about.html", "about", "About GHIC"],
  ["technology.html", "technology", "Our Technology"],
  ["impact.html", "impact", "Our Impact"],
  ["partners.html", "partners", "Partners"],
  ["updates.html", "updates", "News & Updates"],
  ["gallery.html", "gallery", "Gallery"],
  ["contact.html", "contact", "Contact"],
  ["privacy.html", "privacy", "Privacy"],
  ["cookies.html", "cookies", "Cookies"],
  ["terms.html", "terms", "Terms"],
];

const pageTemplates = {
  updates: "page-updates.php",
  gallery: "page-gallery.php",
};

function cdata(value) {
  return `<![CDATA[${value.replaceAll("]]>", "]]]]><![CDATA[>")}]]>`;
}

function xml(value) {
  return value
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&apos;");
}

function extractMain(html, filename) {
  const match = html.match(/<main\b[^>]*>([\s\S]*?)<\/main>/i);
  if (!match) {
    throw new Error(`Could not find a main element in ${filename}`);
  }

  let content = match[1].replace(/<!--[\s\S]*?-->/g, "");
  if ("about.html" === filename || "updates.html" === filename) {
    content = content.replace(
      /<ol\b(?=[^>]*class=["'][^"']*\btimeline\b[^"']*["'])[^>]*>[\s\S]*?<\/ol>/i,
      "<!-- wp:shortcode -->\n[ghic_milestones]\n<!-- /wp:shortcode -->",
    );
  }
  if ("gallery.html" === filename) {
    content = content.replace(
      /<section\b(?=[^>]*\bid=["']project-albums["'])[^>]*>[\s\S]*?<\/section>/i,
      "",
    );
  }

  return content
    .replace(/src="assets\/images\/project\/ghic-landing-banner\.webp"/g, 'src="wp-content/themes/ghic-theme/assets/images/project/ghic-landing-banner.webp"')
    .replace(/src="assets\/images\/project\/ghic-process-map\.webp"/g, 'src="wp-content/themes/ghic-theme/assets/images/project/ghic-process-map.webp"')
    .replace(/src="assets\/video\/([^"]+)"/g, 'src="wp-content/themes/ghic-theme/assets/video/$1"')
    .replace(/(src|href)="assets\//g, '$1="/wp-content/themes/ghic-theme/assets/')
    .replace(/href="index\.html"/g, 'href="/"')
    .replace(/href="([a-z0-9-]+)\.html(?=("|#))/gi, (_match, slug) => `href="/${slug === "index" ? "" : `${slug}/`}`)
    .replace(/<div class="page-card-grid">[\s\S]*?<\/div>/, (cards) => `<!-- wp:html -->\n${cards}\n<!-- /wp:html -->`);
}

function htmlText(value) {
  return value
    .replace(/<[^>]*>/g, "")
    .replaceAll("&amp;", "&")
    .replaceAll("&quot;", '"')
    .replaceAll("&#39;", "'")
    .replaceAll("&lt;", "<")
    .replaceAll("&gt;", ">");
}

function extractMilestones(html) {
  const timeline = html.match(
    /<ol\b(?=[^>]*class=["'][^"']*\btimeline\b[^"']*["'])[^>]*>([\s\S]*?)<\/ol>/i,
  );
  if (!timeline) {
    throw new Error("Could not find the Updates timeline");
  }

  const milestones = [];
  const itemPattern =
    /<li\b[^>]*>\s*<time\b[^>]*>([\s\S]*?)<\/time>\s*<h3\b[^>]*>([\s\S]*?)<\/h3>\s*<p\b[^>]*>([\s\S]*?)<\/p>\s*<\/li>/gi;
  let item;
  while ((item = itemPattern.exec(timeline[1])) !== null) {
    milestones.push({
      date: htmlText(item[1]).trim(),
      title: htmlText(item[2]).trim(),
      summary: htmlText(item[3]).trim(),
    });
  }

  if (!milestones.length) {
    throw new Error("Could not read milestone entries from the Updates timeline");
  }
  return milestones;
}

function getDescription(html) {
  const match = html.match(/<meta\s+name="description"\s+content="([^"]*)"/i);
  return match ? match[1].replaceAll("&amp;", "&").replaceAll("&quot;", '"').replaceAll("&#39;", "'") : "";
}

const now = new Date();
const date = now.toISOString().slice(0, 19).replace("T", " ");
const dateGmt = `${date} GMT`;
const aboutHtml = fs.readFileSync(path.join(root, "about.html"), "utf8");
const updatesHtml = fs.readFileSync(path.join(root, "updates.html"), "utf8");
const aboutDates = new Set(extractMilestones(aboutHtml).map((milestone) => milestone.date));
const milestones = extractMilestones(updatesHtml);
const items = pages.map(([filename, slug, title], index) => {
  const html = fs.readFileSync(path.join(root, filename), "utf8");
  const content = extractMain(html, filename);
  const description = getDescription(html);
  const pageTitle = (html.match(/<title>([\s\S]*?)<\/title>/i) || [null, title])[1]
    .replace(/&amp;/g, "&")
    .replace(/&#39;/g, "'");
  const itemLink = slug === "home" ? "https://ghic.adnyeri.org/" : `https://ghic.adnyeri.org/${slug}/`;
  const menuOrder = index === 0 ? 0 : index;
  const metadata = description
    ? `<wp:postmeta><wp:meta_key>${cdata("_ghic_meta_description")}</wp:meta_key><wp:meta_value>${cdata(description)}</wp:meta_value></wp:postmeta>`
    : "";
  const template = pageTemplates[slug]
    ? `<wp:postmeta><wp:meta_key>${cdata("_wp_page_template")}</wp:meta_key><wp:meta_value>${cdata(pageTemplates[slug])}</wp:meta_value></wp:postmeta>`
    : "";

  return `<item>
<title>${xml(pageTitle)}</title>
<link>${itemLink}</link>
<pubDate>${dateGmt}</pubDate>
<dc:creator>${cdata("admin")}</dc:creator>
<guid isPermaLink="false">${xml(`ghic-static-page-${slug}`)}</guid>
<description></description>
<content:encoded>${cdata(content)}</content:encoded>
<excerpt:encoded>${cdata("")}</excerpt:encoded>
<wp:post_id>${1000 + index}</wp:post_id>
<wp:post_date>${date}</wp:post_date>
<wp:post_date_gmt>${date}</wp:post_date_gmt>
<wp:comment_status>closed</wp:comment_status>
<wp:ping_status>closed</wp:ping_status>
<wp:post_name>${xml(slug === "home" ? "ghic-home" : slug)}</wp:post_name>
<wp:status>publish</wp:status>
<wp:post_parent>0</wp:post_parent>
<wp:menu_order>${menuOrder}</wp:menu_order>
<wp:post_type>page</wp:post_type>
<wp:is_sticky>0</wp:is_sticky>
${metadata}
${template}
</item>`;
}).join("\n");

const milestoneItems = milestones.map((milestone, index) => {
const order = index + 1;
const slug = milestone.title
  .toLowerCase()
  .replace(/[^a-z0-9]+/g, "-")
  .replace(/^-|-$/g, "");
const placement = aboutDates.has(milestone.date) ? "both" : "updates";
return `<item>
<title>${xml(milestone.title)}</title>
<link>https://ghic.adnyeri.org/updates/</link>
<pubDate>${dateGmt}</pubDate>
<dc:creator>${cdata("admin")}</dc:creator>
<guid isPermaLink="false">${xml(`ghic-milestone-${slug}`)}</guid>
<description></description>
<content:encoded>${cdata("")}</content:encoded>
<excerpt:encoded>${cdata("")}</excerpt:encoded>
<wp:post_id>${1020 + index}</wp:post_id>
<wp:post_date>${date}</wp:post_date>
<wp:post_date_gmt>${date}</wp:post_date_gmt>
<wp:comment_status>closed</wp:comment_status>
<wp:ping_status>closed</wp:ping_status>
<wp:post_name>${xml(slug)}</wp:post_name>
<wp:status>publish</wp:status>
<wp:post_parent>0</wp:post_parent>
<wp:menu_order>${order}</wp:menu_order>
<wp:post_type>ghic_milestone</wp:post_type>
<wp:is_sticky>0</wp:is_sticky>
<wp:postmeta><wp:meta_key>${cdata("_ghic_milestone_date")}</wp:meta_key><wp:meta_value>${cdata(milestone.date)}</wp:meta_value></wp:postmeta>
<wp:postmeta><wp:meta_key>${cdata("_ghic_milestone_summary")}</wp:meta_key><wp:meta_value>${cdata(milestone.summary)}</wp:meta_value></wp:postmeta>
<wp:postmeta><wp:meta_key>${cdata("_ghic_milestone_placement")}</wp:meta_key><wp:meta_value>${cdata(placement)}</wp:meta_value></wp:postmeta>
</item>`;
}).join("\n");

const groundbreakingDate = new Date("2026-09-01T06:30:00Z");
const albumDrafts = [
  {
    id: 1040,
    slug: "groundbreaking-nyeri-hill-farm",
    title: "Groundbreaking Ceremony — Nyeri Hill Farm",
    excerpt: "A photo record of the GHIC groundbreaking ceremony held at Nyeri Hill Farm on 1 September 2026. Add verified event photographs and captions before publishing.",
    date: "2026-09-01 09:30:00",
    dateGmt: "2026-09-01 06:30:00",
    pubDate: groundbreakingDate.toUTCString(),
    menuOrder: 1,
  },
  {
    id: 1041,
    slug: "ghic-project-progress-2026",
    title: "GHIC Project Progress — 2026",
    excerpt: "A photo record of confirmed GHIC project development and milestones during 2026. Add approved progress photographs, dates and captions before publishing.",
    date,
    dateGmt: date,
    pubDate: dateGmt,
    menuOrder: 2,
  },
];
const galleryItems = albumDrafts.map((album) => `<item>
<title>${xml(album.title)}</title>
<link>https://ghic.adnyeri.org/project-gallery/${xml(album.slug)}/</link>
<pubDate>${album.pubDate}</pubDate>
<dc:creator>${cdata("admin")}</dc:creator>
<guid isPermaLink="false">${xml(`ghic-gallery-${album.slug}`)}</guid>
<description></description>
<content:encoded>${cdata("")}</content:encoded>
<excerpt:encoded>${cdata(album.excerpt)}</excerpt:encoded>
<wp:post_id>${album.id}</wp:post_id>
<wp:post_date>${album.date}</wp:post_date>
<wp:post_date_gmt>${album.dateGmt}</wp:post_date_gmt>
<wp:comment_status>closed</wp:comment_status>
<wp:ping_status>closed</wp:ping_status>
<wp:post_name>${xml(album.slug)}</wp:post_name>
<wp:status>draft</wp:status>
<wp:post_parent>0</wp:post_parent>
<wp:menu_order>${album.menuOrder}</wp:menu_order>
<wp:post_type>ghic_gallery</wp:post_type>
<wp:is_sticky>0</wp:is_sticky>
</item>`).join("\n");

const wxr = `<?xml version="1.0" encoding="UTF-8" ?>
<rss version="2.0"
	xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"
	xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:wfw="http://wellformedweb.org/CommentAPI/"
	xmlns:dc="http://purl.org/dc/elements/1.1/"
	xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
<title>Green Hydrogen Innovations Centre</title>
<link>https://ghic.adnyeri.org</link>
<description>Driving sustainable agriculture, clean energy and healthcare through green hydrogen innovation.</description>
<pubDate>${dateGmt}</pubDate>
<language>en-KE</language>
<wp:wxr_version>1.2</wp:wxr_version>
<wp:base_site_url>https://ghic.adnyeri.org</wp:base_site_url>
<wp:base_blog_url>https://ghic.adnyeri.org</wp:base_blog_url>
${items}
${milestoneItems}
${galleryItems}
</channel>
</rss>`;

fs.writeFileSync(path.join(__dirname, "ghic-content.xml"), wxr, "utf8");
console.log(`Created WordPress import with ${pages.length} pages, ${milestones.length} milestones and ${albumDrafts.length} draft event albums: wordpress/ghic-content.xml`);
