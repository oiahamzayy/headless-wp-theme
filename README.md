# Headless WP Theme

[![WordPress](https://img.shields.io/badge/WordPress-6.3%2B-21759B?style=flat-square&logo=wordpress)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php)](https://php.net)
[![License](https://img.shields.io/badge/License-GPL--2.0%2B-green?style=flat-square)](LICENSE)

Production-ready headless WordPress theme. Redirects public traffic to your decoupled frontend, configures CORS, extends the REST API with SEO/menu/settings data, and keeps the WordPress admin fully functional.

Pair this theme with [nextjs-wp-starter](https://github.com/oiahamzayy/nextjs-wp-starter) for a complete headless stack.

---

## What It Does

| Concern | Implementation |
|---|---|
| **Frontend redirect** | All public requests 301 → `HEADLESS_FRONTEND_URL` |
| **CORS** | Whitelisted origins, preflight support, `Vary: Origin` |
| **REST fields** | `featured_image_url`, `seo`, `reading_time_minutes` on posts/pages |
| **Menu API** | `GET /headless/v1/menus/{location}` — nested tree structure |
| **Settings API** | `GET /headless/v1/settings` — name, logo, social links, language |
| **Yoast SEO** | Exposes Yoast meta in `seo` field when Yoast is active |

---

## Setup

### 1. Install the theme

Upload to `wp-content/themes/headless-wp-theme` and activate.

### 2. Set frontend URL

Add to `wp-config.php`:

```php
define( 'HEADLESS_FRONTEND_URL', 'https://yourfrontend.com' );
```

### 3. Configure allowed CORS origins

```php
// wp-config.php
define( 'HEADLESS_FRONTEND_URL', 'https://yourfrontend.com' );

// Or add additional origins via filter:
add_filter( 'headless_wp_allowed_origins', function( array $origins ): array {
    $origins[] = 'https://staging.yourfrontend.com';
    return $origins;
} );
```

---

## REST API Endpoints

### Site Settings
```http
GET /wp-json/headless/v1/settings
```
```json
{
  "name": "My Site",
  "description": "Just another WordPress site",
  "url": "https://cms.yoursite.com",
  "language": "en-US",
  "logo_url": "https://cms.yoursite.com/wp-content/uploads/logo.png",
  "social_links": { "twitter": "https://twitter.com/...", "github": "..." }
}
```

### Navigation Menu
```http
GET /wp-json/headless/v1/menus/primary
```
```json
[
  {
    "id": 10,
    "title": "About",
    "url": "/about",
    "target": "",
    "children": []
  }
]
```

### Extended Post Fields
```http
GET /wp-json/wp/v2/posts/42
```
Additional fields in response:
```json
{
  "featured_image_url": "https://...",
  "reading_time_minutes": 4,
  "seo": {
    "title": "...",
    "description": "...",
    "og_image": "...",
    "canonical": "...",
    "robots": "index,follow"
  }
}
```

---

## Project Structure

```
headless-wp-theme/
├── functions.php               # Module loader + theme supports
├── index.php                   # Fallback page (dev only)
├── style.css                   # Theme header
└── inc/
    ├── cors.php                # CORS headers + preflight
    ├── rest-api.php            # Custom fields + custom routes
    ├── frontend-redirect.php   # 301 redirect to frontend
    ├── seo-meta.php            # Head SEO tags (for non-API use)
    └── menus.php               # Nav menu registration
```

---

## License

GPL-2.0+ — see [LICENSE](LICENSE).
