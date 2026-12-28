=== Slim SEO - AI SEO Plugin, Lightweight, Fast & Automated ===
Contributors: elightup, rilwis, hungviet91, barcavn2, doanducanh
Donate link: https://wpslimseo.com/products/slim-seo-pro/
Tags: seo, schema, xml sitemap, redirection, header
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 4.11.8
License: GPL v3
License URI: http://www.gnu.org/licenses/gpl-3.0.html

An AI SEO plugin for WordPress that's lightweight and fast. Automatically generates meta tags, sitemaps, schemas and more with no bloat.

== Description ==

### An AI SEO Plugin That's Lightweight, Fast & Automated

Currently there are many SEO plugins for WordPress in the market. But these plugins often have too many options and are very complicated for ordinary users. Access to their configuration section, you will easily get lost in a maze of explanations and options that you sometimes don't understand. Besides, there are ads!

**So how can an ordinary user use an SEO plugin?**

SEO should be an integrated part of WordPress, where users don't need or need very little effort to configure for SEO. The main reason is that not everyone understands the terms of SEO and how to configure them optimally.

So, we made [**Slim SEO**](https://wpslimseo.com).

https://www.youtube.com/watch?v=MVNjGAiu2bg

https://www.youtube.com/watch?v=vnC94TMn3wU

Slim SEO is a full-featured SEO plugin, that's done right! It provides a complete SEO solution for WordPress where the configuration has been done automatically. Users do not need to care about their complex and semantic options.

So what does Slim SEO do?

### Slim SEO Features

Slim SEO helps you do the following jobs automatically:

#### 1. AI-Powered Meta Tags

Slim SEO integrates AI to help you write SEO-friendly meta titles and descriptions faster and better. No more staring at a blank field or guessing what to write.

- **Generate with AI**: a magic wand button in the meta title and description fields on the post and term edit screens. Click it and the plugin writes SEO-optimized titles and descriptions for you, based on your content and in the same language.
- **Bulk generation**: generate or rewrite meta titles and descriptions for hundreds of posts and terms in one go, right from the Tools tab. Choose which post types and taxonomies to process, and decide whether to keep existing values.
- **Your preferred AI provider**: works with OpenAI (GPT), Google (Gemini), Anthropic (Claude) and OpenRouter. Bring your own API key and pick any model you like.

Read more about [AI integration](https://docs.wpslimseo.com/slim-seo/ai/).

#### 2. Meta Tags

The following meta tags are auto-generated and optimized for the best SEO scores.

- [Meta title tag](https://docs.wpslimseo.com/slim-seo/meta-title-tag/): display your title in a SEO-friendly way.
- [Meta description tag](https://docs.wpslimseo.com/slim-seo/meta-description-tag/): auto generate from posts/pages excerpt or content.
- [Meta robots tag](https://docs.wpslimseo.com/slim-seo/meta-robots-tag/): decide which pages are indexed and which ones not.
- [Facebook Open Graph Tags](https://docs.wpslimseo.com/slim-seo/facebook-open-graph-tags/): share your posts on Facebook beautifully.
- [Twitter Card Tags](https://docs.wpslimseo.com/slim-seo/twitter-card-tags/): share your posts on Twitter beautifully.
- LinkedIn meta tags

#### 3. [XML Sitemap](https://docs.wpslimseo.com/slim-seo/xml-sitemap/)

Slim SEO automatically generates XML sitemap (at `domain.com/sitemap.xml`) to submit to search engines. With XML sitemaps, your website are indexed fast and completely.

Besides the normal XML sitemap, Slim SEO also includes sitemaps for images and Google news.

#### 4. [Breadcrumbs](https://docs.wpslimseo.com/slim-seo/breadcrumbs/)

The plugin allows you to output a breadcrumb trail on your website easily. It automatically fetches the information from the current post and output a hierarchy for you. You can also style the breadcrumbs to match your theme style.

#### 5. [Schema (Structured Data)](https://docs.wpslimseo.com/slim-seo/schema/)

Schema is a way that describes structured data for search engines. Based on the data provided, search engines can show the content in the search results page in a more appealing way.

Slim SEO automatically adds the some structured data to the website via JSON-LD which makes your website more SEO-friendly. Not only schemas are created by the plugin, there are also meaningful connections between them. For example, an article (single post) is the main entity of the current webpage. Slim SEO does that all without any configuration.

#### 6. [Redirection](https://docs.wpslimseo.com/slim-seo/redirection/)

- Setting up redirection rules easily
- Auto redirect non-www to www and vice versa
- 404 link monitoring

#### 7. And many more

- [Inserting Google Analytics, Facebook pixel or any code to the header or footer](https://docs.wpslimseo.com/slim-seo/header-footer-code/) of the site
- Auto prevent scraping content from [RSS feed](https://docs.wpslimseo.com/slim-seo/rss-feed/)
- [Integrations](https://docs.wpslimseo.com/slim-seo/integrations/) with many plugins, including page builders
- [Import and export](https://docs.wpslimseo.com/slim-seo/import-export/) data or migrate data from popular SEO plugins
- Auto redirect if post slug changed

### Slim SEO Pro

Upgrade to [Slim SEO Pro](https://elu.to/wrp) to have access to advanced SEO features without complexity:

- Visual schema builder
- 30+ pre-built schema types
- Custom schema with JSON-LD
- Contextual link suggestions
- Real-time link health monitoring
- Broken link repair
- Link updater
- View search performance with Google Search Console integration
- Improve your content with writing assistant

[Get Slim SEO Pro now](https://elu.to/wrp).

### Who should use Slim SEO?

Everyone can use Slim SEO!

However, Slim SEO is perfectly suitable for users who prefer simplicity or do not like the complicated options that other SEO plugins provide. It's also a good choice for users with little SEO knowledge and just want to use SEO plugins to automate their jobs.

## You might also like

If you like this plugin, you might also like our other WordPress products:

- [Meta Box](https://metabox.io) - A powerful WordPress plugin for creating custom post types and custom fields.
- [Falcon](https://wpfalcon.pro) - A lightweight companion for making WordPress faster, cleaner, and more secure.
- [GretaThemes](https://gretathemes.com) - Free and premium WordPress themes that clean, simple and just work.
- [Auto Listings](https://wpautolistings.com) - A car sale and dealership plugin for WordPress.

== Installation ==

Before installing, please note that the plugin requires PHP >= 7.4.

1. Go to Plugins > Add New.
2. Search for "Slim SEO".
3. Install and activate the plugin.

That's all. The plugin works automatically with sensible defaults, so you don't need to configure anything. If you want to change features or settings, go to Settings > Slim SEO.

== Frequently Asked Questions ==

= How meta title tag is generated? =

WordPress already has this featured! All we need to do is add theme support for `title-tag`. By default, the title tag will have the following format:

For homepage: Site title - Site description
For single page or post: Page/Post title - Site title
For other pages: Page title - Site title

This format is pretty good!

= How meta description tag is generated? =

The meta description tag is automatically generated from the post excerpt or post content (in case you didn't enter post excerpt). For categories, post tags or custom taxonomies, their description will be used as meta description.

= How Open Graph meta tags is generated? =

Open Graph inherits the meta title and meta description. For image tag, it gets from the featured image.

For single posts, the plugin also provides detailed information for article section (the first post category) and article tags (post tags). It also provides additional information such as published time and modified time.

Other tags such as `url`, `site_name`, `type`, `locale` are quite obvious.

= How Twitter card meta tags is generated? =

Twitter inherits some tags from Open Graph such as title, description and image. So we only need to set the card type to large image, so the posts appear beautifully on Twitter.

= How do I set meta tags for my homepage? =

If your homepage is a static page, then it's treated like a normal page. The meta description is generated from page content, and the featured image will be used for Open Graph tags.

If your homepage shows latest posts, then it's already done automatically by the plugin.

= Can I change the meta tags manually? =

Yes, you can. When you edit a post or a page, there's a "Search Engine Optimization" meta box below the editor, which allows you to edit meta tags if needed.

= Where is my XML sitemap? =

The sitemap URL is located at `domain.com/sitemap.xml`.

= How to remove plugin's data when uninstalling =

Add the following constant in your `wp-config.php` file:

`define( 'SLIM_SEO_DELETE_DATA', true );`

= Where do I report security bugs found in this plugin? =

Please report security bugs found in the source code of the Slim SEO plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/9e5fc363-b8e1-4ee5-b1a2-622135c4457a). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

== Screenshots ==

== Upgrade Notice ==

== Changelog ==

= Unreleased =

- Fix bulk editing posts changing the noindex setting of terms with the same IDs
- Fix missing region code in `og:locale` for some languages, e.g. `vi_VN` instead of `vi`. The `slim_seo_open_graph_locale` filter now receives the value with the region code.
- Fix quick editing terms removing their Facebook image, X image and canonical URL

= 4.11.8 - 2026-12-08 =

- Fix primary term not synced and translated for translated posts in WPML and Polylang (#306)
- Fix translation issues: plural forms in redirect pagination, untranslated status labels in the bulk AI log, and untranslated texts on the settings page and post meta box

= 4.11.7 - 2026-11-28 =

- Fix shortcodes from untrusted content running in meta tags (#304)
- Fix shortcodes from the search query running in breadcrumbs (#305). Shortcodes in breadcrumb texts (e.g. `[year]` in a page title) now show as plain text.
- Translate only meta tag fields with Polylang, not all settings (#303). To remove old strings, use **Languages → Translations → Clean strings translation database**. If you entered API keys before, rotate them.

= 4.11.6 - 2026-11-13 =

- Fix shortcode execution via user bio and display name (#302)
- Fix PHP 8.4 deprecation warning when importing redirections

= 4.11.5 - 2026-11-05 =

- Fix regex redirects lowercasing query parameters.

= 4.11.4 - 2026-10-20 =

- Use post title as link text when inserting without a selection
- Fix schema @id URL consistency on search results pages

= 4.11.3 - 2026-10-15 =

- Make the link title attribute empty by default in the block editor (#298)
- Fix missing deleted-URL notification script in plugin zip.

= 4.11.2 - 2026-10-13 =

- Fix canonical URL for paginated front page.
- Fix arbitrary shortcode execution via user biographical info.

= 4.11.0 - 2026-09-28 =

**Highlights:**

Add WordPress Abilities API integration for SEO data that lets you connect AI agents to your site and manage your SEO with AI. For more details, please see [this blog post](https://wpslimseo.com/abilities/) and the [documentation](https://docs.wpslimseo.com/slim-seo/abilities/).

**Other changes:**
- Add case-insensitive URL matching for redirections
- Fix bulk edit wiping all Slim SEO meta except first post
- Fix PHP headers sent warning when viewing the settings page with edit robots.txt feature enabled
- Change indicator for manual title & description to avoid confusion with indicators of length

= 4.10.1 - 2026-09-07 =

- Fix REST API authorization for term meta tags

= 4.10.0 - 2026-08-24 =

**Highlights:**

Add support for primary term: select a primary category/taxonomy term for a post, which is used for permalink and breadcrumbs. For more details, please see [this blog post](https://wpslimseo.com/set-primary-term/) and the [documentation](https://docs.wpslimseo.com/slim-seo/primary-term/).

**Other changes:**

- Fix `BreadcrumbList` warning on WooCommerce shop page due to missing the trailing slash in the URL
- Fix contributor arbitrary post-meta disclosure in quick edit and meta keys route

= 4.9.11 - 2026-07-28 =

- Add deleted URL notifications for redirection (#285)
- Remove redundant strtolower on request URL in redirection
- Fix contributor arbitrary post-meta disclosure in preview routes. Credit Shivamani Vastrala. (#288)
- Align inserter button to the center of the input box

= 4.9.10 - 2026-07-14 =

- Fix conflict with Meta Box modules not outputting in Divi 5
- Improve sitemap accessibility and use Tailwind v4 neutral palette

= 4.9.9 - 2026-06-18 =

- Replace AI model select with a single input that accepts suggestions or free text
- Fix unauthorized content disclosure in AI meta tags endpoint
- Fix undefined array key warning in ACF Renderer
- Simplify social image fallback to featured image only
- Fix incompatibility with Fluent Cart

= 4.9.8 - 2026-06-02 =

- Add drag & drop support for redirect reordering
- Add default social image variables to select for meta tags
- Fix: import only active redirects from SEOPress

= 4.9.7 - 2026-05-13 =

- Fix compatibility with Divi 5

= 4.9.6 - 2026-05-04 =

- Add filter `slim_seo_redirection_skip` to allow preventing redirection. See [docs](https://docs.wpslimseo.com/slim-seo/redirection/#hooks) for usage.
- Prevent XSS vulnerability in schema output

= 4.9.5 - 2026-04-22 =

- Add bulk AI generation for meta titles and descriptions. Credit to Taylor Drayson (tdrayson).
- Remove old CSS variables to avoid conflict with upcoming WordPress 7
- Add settings for disable redirection settings on single post edit page
- Add support WooCommerce < 9.8
- Remove temperature and add checks for get response for OpenAI & OpenRouter

= 4.9.4 - 2026-03-30 =

- Fix not showing magic wand icon for generating meta title and description with AI

= 4.9.3 - 2026-03-30 =

- Add more providers and models for AI integration. Now supports Anthropic (Claude), Google (Gemini), OpenAI (GPT) and OpenRouter.
- Fix HTML entities are encoded in schemas

= 4.9.2 - 2026-03-23 =

- Update X image instruction
- Remove admin columns and SEO settings meta box if "Hide from search results" for the post type/taxonomy is ON

= 4.9.1 - 2026-03-12 =

- Make AI integration works with page builder plugins
- Add per-page redirection
- Improve Divi integration, allowing `divi/placeholder` block
- Add slug next to taxonomy names in meta tags dropdown

= 4.9.0 - 2026-02-09 =

**Highlights:**

This version allows you to use your own OpenAI API key to generate meta titles and descriptions seamlessly in WordPress. It supports both posts and terms, and allows you to regenerate meta tags if needed. For more details, please see [this blog post](https://wpslimseo.com/introducing-ai-integration/) and the [documentation](https://docs.wpslimseo.com/slim-seo/ai/).

**Other changes:**

- Add support for custom WooCommerce attributes: showing list of WooCommerce attributes in the dynamic variable list, and respect attribute terms order set in admin.
- Add support for Kadence blocks
- Fix undefined rel property when add link with link attributes in classic editor
- Remove content of `<pre>` when normalizing for meta tags

= 4.8.3 - 2026-01-06 =

- Fix link attributes modal CSS horizontal issue
- Fix meta tags for author page
- Fix conflict between redirect and WPML

= 4.8.2 - 2025-12-20 =

- Fix error when updating Free version first and Pro version at <= 1.7.0 due to load order in Composer
- Fix conflict between redirect and TranslatePress

= 4.8.1 - 2025-12-18 =

- Add basic support for GenerateBlocks (container, text, headline)

= 4.8.0 - 2025-12-04 =

**Highlights:**

This version allows you to edit the content of the `robots.txt` file in the Tools tab. It also add migrations for `robots.txt` from other SEO plugins.

**Other changes:**

- Fix editors can't see settings for Facebook/Twitter images
- Exclude WooCommerce products by visibility in sitemaps
- Fix quick edit loses Facebook/Twitter images
- WPML integration: fix generating sitemaps for non-default languages & fix getting URLs for posts #248
- Fix compatibility with WP Extended Pro (disable blog module)

= 4.7.3 - 2025-11-07 =

Fix Facebook/Twitter image fields not showing with default settings

= 4.7.2 - 2025-11-07 =

- Schema: fix warning when an image is deleted
- Fix JS error when using default settings

= 4.7.1 - 2025-11-06 =

- Remove inputs for Facebook/Twitter image if the Open Graph/Twitter Cards are disabled.
- Remove numbers from the end of alt text, and capitalize the 1st letter only, keeping other characters unchanged
- WPML integration: fix getting post type archive URL

= 4.7.0 - 2025-10-22 =

**Highlights:**

- Merge the SEO settings meta box of the Free version and Pro version into a single one.
- Improve the output of multilingual sitemap. Now it will output all alternate hreflang URLs as separated entries to strictly follow Google's rules. Also added `x-default` link.

**Other changes:**

- Set blog page's schema type to CollectionPage
- Ensure users can read the post to preview the meta title & description
- Fix compatibility with Patchstack due to REST API endpoint names
- Fix activate first tab not working when hash is not a valid tab
- Fix import redirects
- Fix getting terms' values for ACF fields

= 4.6.2 - 2025-08-13 =

- Multilingual sitemap: only output translated versions if available

= 4.6.1 - 2025-07-29 =

- Fix normalizing URL when saving to the database
- Remove duplicated HTML input names for toggles

= 4.6.0 - 2025-06-30 =

- Add support for migrating data from Squirrly SEO
- Disable LinkedIn tags by default as many users don't config the `display_name` for authors, which will expose authors' usernames. For those who want to use LinkedIn tags, please use this snippet: `add_filter( 'slim_seo_linkedin_tags', '__return_true' );`
- Improve the performance of parsing dynamic tags

= 4.5.7 - 2025-06-19 =

Fix not rendering description for posts built with Beaver Builder because BB's block `fl-builder/layout` is ignored.

= 4.5.6 - 2025-06-19 =

Ignore Elementor pages if it contains login, register shortcodes or templates, to avoid conflict with their logic

= 4.5.5 - 2025-06-09 =

- Add support for WPML's new feature: auto limit words for SEO fields
- Allow to sort redirects by table header
- Fix SQL injection issue with Redirection logs

= 4.5.4 - 2025-05-19 =

- Add type safe check for Bricks
- Escape output of breadcrumbs

= 4.5.3 - 2025-05-08 =

- Improve getting post author ID
- Beaver Builder integration: remove `fl-builder-template-category` taxonomy
- Improve integrations with Bricks

= 4.5.2 - 2025-04-19 =

- Fix Bricks compatibility when using with nested loops
- Ignore Divi's `layout_category` taxonomy

= 4.5.1 - 2025-04-11 =

- To avoid issues with Bricks, from now the plugin doesn't parse the content from Bricks for generating meta tags if the post uses a template. In this case the plugin always use the post content.
- Fix rendering meta tags in the admin post list table as Bricks doesn't support parsing dynamic tags in the admin.
- Ignore Bricks components when parsing meta tags
- Fix core/heading block is excluded from parsing for meta tags

= 4.5.0 - 2025-03-27 =

Highlights:

- This version improves the integration for Polylang and WPML, allowing you to switch languages for the settings page and enter different settings per language.
- Add support for Visual Composer (WPBakery Page Builder) and Tagdiv Composer (Newspaper theme)

Other changes:

- Exclude Beaver Builder shortcode by default
- Do not enqueue JS for non-supported post types in the admin
- Fix the integration for Sensei LMS
- Fix issues with WooCommerce integration to not parsing content of pages below cart/checkout/my account pages in admin page table list

= 4.4.1 - 2025-03-04 =
- Improve Woo integration, avoid page builders to parse content for Woo's pages to generate meta description (cart, checkout, my account)
- Fix for JetEngine custom DB table for meta storage
- Fix wrong og:url

= 4.4.0 - 2025-03-03 =

Highlights:

- This version adds an integration with Breakdance page builder plugin, which allows the plugin to parse content from Breakdance for generating meta description.
- Since this version, Slim SEO won't parse all dynamic blocks when parsing the content to generate meta description. This avoids breaking layout, especially when those blocks have logic or enqueue CSS/JS. This change will fix a lot of issues with plugins that use dynamic blocks like form plugins (JetForm Builder, Forminator, etc.).
- For meta title and meta description in the admin post list table, now the plugin will display a small indicator if the post has manual title or description.

Other changes:

- Improve integration with WPML, allowing to translate settings like meta tags into different languages. Requires WPML String Translation plugin.
- Capitalize only 1st letter in image alt to work better with all languages.
- Fix missing posts in alternate languages in the sitemap that don't have translations in the default language (with Polylang).
- Fix missing separator in title for paginated pages
- Fix issue with REST API

For full changelog, see [here](https://github.com/elightup/slim-seo/blob/master/CHANGELOG.md).
