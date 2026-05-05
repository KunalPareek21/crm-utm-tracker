<div align="center">

# 📊 CRM UTM Tracker

**A powerful UTM tracking & CRM analytics plugin for WordPress**  
Built with a modern SaaS-style dashboard, REST API, and Chart.js visualizations.

[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759B?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![License](https://img.shields.io/badge/License-GPL%20v2%2B-green?style=flat-square)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Version](https://img.shields.io/badge/Version-1.0.0-blue?style=flat-square)](https://perimattic.com/)
[![Chart.js](https://img.shields.io/badge/Chart.js-4.4.7-FF6384?style=flat-square&logo=chartdotjs&logoColor=white)](https://www.chartjs.org/)

</div>

---

## ✨ Overview

**CRM UTM Tracker** is a self-hosted WordPress plugin that gives you full control over your marketing attribution. Create UTM-tagged tracking links, fire events from any external app via a secure REST API, and visualize your funnel — visits → signups → subscriptions — all from a sleek admin dashboard.

No third-party analytics SaaS required. Your data stays in your own database.

---

## 🚀 Features

| Feature | Description |
|---|---|
| 🔗 **UTM Link Builder** | Create and manage UTM-tagged tracking links as a Custom Post Type |
| 📈 **Analytics Dashboard** | Global overview with animated metric cards + Bar & Donut charts |
| 🔍 **Per-Link Detail View** | Time-series line chart, conversion funnel, and event breakdown per link |
| 🌐 **REST API** | Authenticated `POST /track` and `GET /analytics` endpoints for external apps |
| 🔑 **API Key Management** | Auto-generated secure key on activation; one-click regeneration in Settings |
| 🎛️ **Configurable Domain** | Set a custom tracking base domain per environment |
| ⚡ **AJAX Date Filters** | Refresh charts & metrics for 7 / 30 / 90 / 365 days or all time — without a page reload |
| 🛡️ **Rate Limiting** | 60 requests / IP / minute on the track endpoint |
| 🌍 **CORS Support** | Pre-configured CORS for allowed external origins |
| 🗑️ **Clean Uninstall** | All tables and options removed on plugin deletion |
| 🌐 **i18n Ready** | Full text-domain support for translations |

---

## 📸 Dashboard Preview

```
┌─────────────────────────────────────────────────────────┐
│  CRM UTM Tracker          Analytics Dashboard           │
│                                                         │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌────────┐  │
│  │   👁️  142 │  │  👤  38  │  │  🔔  12  │  │ 📈 32% │  │
│  │  Visits  │  │ Signups  │  │  Subs    │  │  Rate  │  │
│  └──────────┘  └──────────┘  └──────────┘  └────────┘  │
│                                                         │
│  ┌───────────────────────┐  ┌──────────────────────┐   │
│  │  Events Over Time     │  │  Event Distribution  │   │
│  │  ▂▃▅▇▆▄▃▅▇▇▆▅▄▃▂▂▃  │  │     ◉ Donut Chart    │   │
│  └───────────────────────┘  └──────────────────────┘   │
│                                                         │
│  Link Name       Source  Events  Campaign    [Details ↗]│
│  ──────────────────────────────────────────────────────  │
│  Spring Launch   Google  142     spring-sale  [View ↗]  │
│  Email Blast     Email   89      newsletter   [View ↗]  │
└─────────────────────────────────────────────────────────┘
```

---

## 📂 Project Structure

```
crm-utm-tracker/
├── crm-utm-tracker.php          # Plugin bootstrap, hooks, activation
├── uninstall.php                # Clean removal of DB tables & options
│
├── includes/
│   ├── class-crm-database.php   # DB table creation, event insert, analytics queries
│   ├── class-crm-cpt.php        # "crm_link" Custom Post Type + UTM meta boxes
│   ├── class-crm-rest-api.php   # REST API routes (/track, /analytics)
│   └── admin/
│       ├── class-crm-admin.php  # Admin menus, asset enqueueing, page rendering, charts
│       └── class-crm-ajax.php   # AJAX handlers (analytics refresh, API key regen)
│
├── templates/
│   ├── dashboard.php            # Global analytics dashboard view
│   ├── link-detail.php          # Per-link analytics detail view
│   └── settings.php            # API key + tracking domain settings
│
├── assets/
│   ├── css/crm-admin.css        # SaaS-style admin styles
│   └── js/crm-admin.js         # Chart.js initialization + AJAX interactions
│
└── languages/                   # Translation (.po / .mo) files
```

---

## ⚙️ Requirements

- **WordPress** 5.8 or higher
- **PHP** 7.4 or higher
- **MySQL** 5.7+ / MariaDB 10.3+
- Administrator role to access plugin pages

---

## 📦 Installation

### Option 1 — Manual Upload

1. Download or clone this repository.
2. Copy the `crm-utm-tracker/` folder into your WordPress `wp-content/plugins/` directory.
3. In your WordPress admin, go to **Plugins → Installed Plugins**.
4. Locate **CRM UTM Tracker** and click **Activate**.

On activation the plugin will automatically:
- Create the `wp_crm_events` database table.
- Generate a secure 32-character API key and store it in WordPress options.

### Option 2 — WP-CLI

```bash
wp plugin install /path/to/crm-utm-tracker.zip --activate
```

---

## 🔧 Configuration

### 1. Set Your Tracking Domain

Navigate to **CRM UTM Tracker → Settings** and enter the base URL your tracking links should point to (e.g. `https://your-site.com/`). Leave it blank to fall back to the site's home URL.

### 2. Grab Your API Key

Your API key is displayed on the Settings page. Click **Copy Key** to copy it to clipboard, or **Regenerate** to issue a new key (this immediately invalidates the old one).

> **Tip:** You can also hard-code the key in `wp-config.php` to prevent it from being overwritten:
> ```php
> define( 'CRM_UTM_API_KEY', 'your-secret-key-here' );
> ```

---

## 🔗 Creating Tracking Links

1. Go to **CRM UTM Tracker → CRM Links → Add New Link**.
2. Enter a descriptive **Title** for the link (e.g. `Google Ads — Spring Sale`).
3. Fill in the **UTM Parameters** meta box:

   | Field | Example |
   |---|---|
   | UTM Source | `google` |
   | UTM Medium | `cpc` |
   | UTM Campaign | `spring-sale` |
   | UTM Content | `banner-ad` |

4. **Save** the post. The fully-formed **Tracking URL** is generated automatically and displayed in the meta box — ready to copy and deploy.

Generated URL format:
```
https://your-site.com/?utm_source=google&utm_medium=cpc&utm_campaign=spring-sale&utm_content=banner-ad&crm_id=42
```

---

## 🌐 REST API Reference

All endpoints require the `x-api-key` header containing your API key.

### `POST /wp-json/crm/v1/track`

Fire a tracking event from any external application or frontend.

**Headers:**
```
Content-Type: application/json
x-api-key: YOUR_API_KEY
```

**Body:**
```json
{
  "link_id":    "42",
  "event_type": "visit",
  "session_id": "abc-def-123",
  "user_id":    null,
  "metadata":   { "page": "/landing", "referrer": "google.com" }
}
```

| Parameter | Type | Required | Description |
|---|---|---|---|
| `link_id` | string | ✅ | The CRM Link post ID |
| `event_type` | string | ✅ | `visit`, `signup`, or `subscribe` |
| `session_id` | string | ✅ | Unique session identifier |
| `user_id` | integer | ❌ | WordPress user ID (if logged in) |
| `metadata` | object | ❌ | Arbitrary key-value data (max 64 KB) |

**Response:**
```json
{ "success": true, "event_id": 187 }
```

---

### `GET /wp-json/crm/v1/analytics`

Retrieve aggregated analytics for a specific link.

**Example:**
```
GET /wp-json/crm/v1/analytics?link_id=42&days=30
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `link_id` | string | — | The CRM Link post ID |
| `days` | integer | `30` | Look-back window (`0` = all time) |

**Response:**
```json
{
  "total_visits":        142,
  "total_signups":        38,
  "total_subscriptions":  12,
  "conversion_rate":    31.58
}
```

---

### Example cURL Request

```bash
curl -X POST https://your-site.com/wp-json/crm/v1/track \
  -H "Content-Type: application/json" \
  -H "x-api-key: YOUR_API_KEY" \
  -d '{
    "link_id": "42",
    "event_type": "visit",
    "session_id": "abc-def-123",
    "metadata": { "page": "/landing" }
  }'
```

---

## 🛡️ Security

- **API Key Authentication** — All REST endpoints validate the `x-api-key` header using constant-time comparison (`hash_equals`) to prevent timing attacks.
- **Rate Limiting** — The `/track` endpoint enforces a maximum of **60 requests per IP per minute** using WordPress transients.
- **Nonce Protection** — All admin AJAX actions are protected with WordPress nonces.
- **Capability Checks** — Every admin page and AJAX handler requires `manage_options`.
- **Input Sanitization** — All user input is sanitized via WordPress core functions (`sanitize_text_field`, `absint`, `esc_url_raw`).
- **Metadata Size Cap** — JSON metadata is rejected if it exceeds 64 KB to prevent storage abuse.
- **ABSPATH Guard** — Every PHP file exits immediately if loaded outside WordPress.

---

## 🗄️ Database

The plugin creates a single table on activation:

**Table:** `{prefix}_crm_events`

| Column | Type | Description |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Auto-increment primary key |
| `link_id` | `VARCHAR(100)` | CRM Link post ID |
| `event_type` | `VARCHAR(50)` | `visit` / `signup` / `subscribe` |
| `session_id` | `VARCHAR(255)` | Client session identifier |
| `user_id` | `BIGINT UNSIGNED` | WordPress user ID (nullable) |
| `metadata` | `LONGTEXT` | JSON-encoded arbitrary data |
| `created_at` | `DATETIME` | Event timestamp |

Indexed on `link_id`, `event_type`, `session_id`, and `created_at` for fast analytical queries.

---

## 📊 Analytics Dashboard

### Global Dashboard

Located at **CRM UTM Tracker → Analytics**, the dashboard shows:

- **4 Metric Cards** — Total Visits, Signups, Subscriptions, and Conversion Rate with animated count-up.
- **Bar Chart** — Side-by-side event type totals.
- **Donut Chart** — Event distribution as a percentage breakdown.
- **Links Table** — All CRM Links with per-link event counts and quick-access analytics buttons.

### Per-Link Detail

Clicking **Analytics ↗** on any link opens a detail view with:

- Per-link metric cards.
- **Time-series line chart** (events over time, color-coded by type).
- **Date range filter** — 7 / 30 / 90 / 365 days or All Time, updated live via AJAX.
- **UTM parameter summary** — Source, Medium, Campaign, Content at a glance.
- Copyable **Tracking URL**.

---

## 🌍 CORS

CORS preflight and response headers are automatically added for requests originating from allowed domains. To customize allowed origins, edit the `$allowed_origins` array in `includes/class-crm-rest-api.php`:

```php
$allowed_origins = array(
    'https://your-app.com',
    'http://localhost:3000',
);
```

---

## 🔌 Hooks & Filters

> The plugin follows WordPress coding standards and uses standard hooks throughout — no custom action/filter API is exposed at this time. Extension points will be added in a future release.

---

## 🧩 Compatibility

| Integration | Status |
|---|---|
| WordPress Multisite | ✅ Compatible (single-site table per activation) |
| WooCommerce | ✅ No conflicts |
| Classic Editor | ✅ Compatible |
| Block Editor (Gutenberg) | ✅ Compatible |
| PHP 8.x | ✅ Tested |

---

## 🗑️ Uninstalling

Go to **Plugins → Installed Plugins**, deactivate **CRM UTM Tracker**, then click **Delete**. The `uninstall.php` script will:

- Drop the `wp_crm_events` table.
- Delete all plugin options (`crm_utm_api_key`, `crm_utm_tracking_domain`).

> ⚠️ **This action is irreversible.** All tracked event data will be permanently removed.

---

## 👨‍💻 Author

**Kunal Pareek** — [Perimattic](https://perimattic.com/)  
🔗 [perimattic.com/our-team/kunal-pareek](https://perimattic.com/our-team/kunal-pareek/)

---

## 📄 License

This plugin is licensed under the **GNU General Public License v2.0 or later**.  
See [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html) for details.

---

<div align="center">

Made with ❤️ by [Perimattic](https://perimattic.com/) · GPL v2+ Licensed

</div>
