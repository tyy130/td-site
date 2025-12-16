# TacticDev Website - Copilot Instructions

> **Philosophy**: Build small, ship fast. Security-first. No bloat. Dark mode is the only mode.

## Project Overview

Modern developer portfolio and services website with integrated support system:

| Component | Path | Stack | Purpose |
|-----------|------|-------|---------|
| **Marketing** | `/` | Static HTML/CSS | Landing pages, products showcase |
| **Support** | `/support/` | osTicket (PHP/MySQL) | Customized helpdesk system |
| **Status** | `/status.html` | Static + JS | Live system health monitoring |
| **API** | `/api/` | PHP | Health checks, future integrations |

### Progressive Web App (PWA)
The site is installable as a PWA with:
- **Service Worker** (`/sw.js`): Offline support, intelligent caching
- **Web Manifest** (`/manifest.json`): App metadata, icons, theme colors
- **Offline Page** (`/offline.html`): Graceful fallback when offline

### Web Components
Reusable components in `/assets/components.js`:
- `<td-nav active="home">`: Site navigation with live status indicator
- `<td-footer>`: Consistent footer across pages

---

## 🏗️ Architecture Deep Dive

### Bootstrap Chain (Support System)
```
Entry Point → client.inc.php → main.inc.php → bootstrap.php
     │              │                │              │
     │              │                │              └── Defines TABLE_PREFIX constants
     │              │                └── Loads config, starts osTicket instance
     │              └── CSRF protection, session, auth state
     └── Page-specific logic
```

**Critical files to understand first:**
- `support/bootstrap.php` - All table constants, security init, timezone
- `support/main.inc.php` - The brain, connects everything
- `support/include/class.osticket.php` - Core singleton, config access
- `support/include/class.orm.php` - Django-inspired ORM (~3600 lines)

### Include Patterns
```php
// Client-facing pages:
require('client.inc.php');    // → Sets CLIENTINC_DIR, CSRF, thisclient

// Secure (authenticated) pages:
require_once('secure.inc.php');  // → Wraps client.inc.php + login enforcement

// API endpoints:
require 'api.inc.php';        // → Defines APICALL constant, stateless sessions

// Direct access blocker (top of every include file):
if(!strcasecmp(basename($_SERVER['SCRIPT_NAME']),basename(__FILE__))) die('kwaheri rafiki!');
```

### Signal System (Pub/Sub)
The extensibility backbone - use for plugins and cross-cutting concerns:
```php
// Subscribe (in plugin or class file)
Signal::connect('ticket.created', function($ticket, &$data) {
    // Slack notification, webhook, etc.
});

// Emit (from core code)
Signal::send('ticket.created', $ticket, $extraData);
```

**Key signals:** `user.created`, `ticket.created`, `object.edited`, `object.deleted`, `auth.pwreset.email`, `ajax.client`, `api`

---

## 🎨 Design System (v2)

### Design Tokens (`/assets/styles-v2.css`)
The unified design system uses CSS `@layer` for predictable specificity:

```css
@layer reset, tokens, base, layout, components, utilities;
```

**Core Color Tokens:**
```css
--color-bg-primary: #050509;      /* Main background */
--color-bg-secondary: #0b0b0c;    /* Cards, elevated surfaces */
--color-bg-tertiary: #111114;     /* Hover states */
--color-text-primary: #f5f7fa;    /* Main text */
--color-text-secondary: #a8b0b9;  /* Muted text */
--color-accent: #f97316;          /* Brand orange */
--color-accent-hover: #fb923c;
--color-success: #22c55e;
--color-warning: #eab308;
--color-error: #ef4444;
```

**Spacing Scale:**
```css
--space-1: 4px;   --space-2: 8px;   --space-3: 12px;
--space-4: 16px;  --space-5: 20px;  --space-6: 24px;
--space-8: 32px;  --space-10: 40px; --space-12: 48px;
```

### Component Library

**Buttons:**
```html
<button class="btn">Outline</button>
<button class="btn btn-solid">Solid</button>
<button class="btn btn-ghost">Ghost</button>
<button class="btn btn-sm">Small</button>
<button class="btn btn-lg">Large</button>
```

**Cards:**
```html
<article class="card">
  <div class="card-header">Title</div>
  <div class="card-body">Content</div>
  <div class="card-footer">Actions</div>
</article>
```

**Badges:**
```html
<span class="badge">Default</span>
<span class="badge badge-success">Operational</span>
<span class="badge badge-warning">Degraded</span>
<span class="badge badge-error">Down</span>
```

**Status Indicators:**
```html
<span class="status-dot"></span>                    <!-- Green default -->
<span class="status-dot status-degraded"></span>   <!-- Yellow -->
<span class="status-dot status-down"></span>       <!-- Red -->
```

### Legacy CSS (`/styles.css`)
Older pages may still use the original system:
```css
--bg: #000000;   --ink: #f5f7fa;   --accent: #00e5ff;
```

**Migration note:** New pages should use `styles-v2.css`. Existing pages will be migrated incrementally.

---

## 📊 Status & Health System

### Status Page (`/status.html`)
Live system status dashboard with:
- Service health indicators (API, Website, Support, Database)
- 90-day uptime visualization
- Incident log
- Auto-refresh every 60 seconds
- Subscribe-to-updates form

### Health API (`/api/health.php`)
JSON endpoint for monitoring:

```bash
GET /api/health.php
```

This includes checks for critical subsystems including the booking system (Cal.com); the booking check performs a lightweight probe and the site offers a graceful scheduler fallback when Cal assets are unavailable.

**Response:**
```json
{
  "status": "healthy",
  "timestamp": "2025-01-15T10:30:00Z",
  "version": "2.0.0",
  "services": [
    {"id": "website", "name": "Website", "status": "operational", "latency_ms": 45},
    {"id": "support", "name": "Support Portal", "status": "operational", "latency_ms": 120},
    {"id": "api", "name": "API Services", "status": "operational", "latency_ms": 30}
  ]
}
```

**Status values:** `healthy`, `degraded`, `unhealthy`
**Service status values:** `operational`, `degraded`, `outage`

### Live Status in Navigation
All pages include a live status indicator in the nav that fetches `/api/health.php`:

```javascript
(async function checkStatus() {
  const res = await fetch('/api/health.php');
  const data = await res.json();
  // Update #nav-status element based on data.status
})();
```

---

## 🔌 osTicket ORM Patterns

### Model Definition
```php
class Ticket extends VerySimpleModel
implements RestrictedAccess, Threadable, Searchable {
    static $meta = array(
        'table' => TICKET_TABLE,
        'pk' => array('ticket_id'),
        'select_related' => array('topic', 'staff', 'user', 'dept'),
        'joins' => array(
            'user' => array(
                'constraint' => array('user_id' => 'User.id'),
                'null' => true,
            ),
            'thread' => array(
                'reverse' => 'TicketThread.ticket',
                'list' => false,
            ),
        ),
    );
}
```

### Query Examples
```php
// Fetch with relations
$ticket = Ticket::lookup($id);
$user = $ticket->user;  // Lazy-loaded via join

// Filter queries
$tickets = Ticket::objects()
    ->filter(['status_id' => 1])
    ->order_by('-created')
    ->limit(25);

// Aggregations
$count = Ticket::objects()->filter(['dept_id' => 5])->count();
```

### URL Routing (Dispatcher)
```php
// In ajax.php or api/http.php
$dispatcher = patterns('',
    url('^/config/', patterns('ajax.config.php:ConfigAjaxAPI',
        url_get('^client$', 'client')
    )),
    url_post("^/tickets\.(?P<format>xml|json)$", 
        array('api.tickets.php:TicketApiController', 'create'))
);

// Extend via signals
Signal::send('ajax.client', $dispatcher);  // Plugins can add routes
```

---

## 🛡️ Security Patterns

### CSRF Protection
```php
// Auto-added to all client pages via client.inc.php
<meta name="csrf_token" content="<?php echo $ost->getCSRFToken(); ?>" />

// Validated on POST
if ($_POST && !$ost->checkCSRFToken()) {
    Http::redirect('index.php');
}
```

### Authentication Flow
```php
// Check current user
$thisclient = UserAuthenticationBackend::getUser();
if ($thisclient && $thisclient->isValid()) {
    // Authenticated
}

// Force login
if (!$thisclient) {
    clientLoginPage();
    exit;
}
```

### File Access Control
Every PHP file in `include/` starts with:
```php
if(!strcasecmp(basename($_SERVER['SCRIPT_NAME']),basename(__FILE__))) 
    die('kwaheri rafiki!');  // Swahili for "goodbye friend"
```

### API Security
```php
// Rate limiting headers
header('X-RateLimit-Limit: 100');
header('X-RateLimit-Remaining: 99');

// CORS for API endpoints
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
```

---

## 📁 Directory Structure

```
/
├── index.html              # Main landing (SEO optimized, structured data)
├── styles.css              # Legacy CSS (being phased out)
├── status.html             # Live system status page
├── privacy.html            # Privacy policy
├── support.html            # Support info page
├── offline.html            # Offline fallback page (PWA)
├── sw.js                   # Service worker for offline support
├── manifest.json           # PWA manifest
├── products/               # Product pages (VPN, themes, new-tab)
├── ai/, core/              # Internal/placeholder pages
├── api/
│   ├── health.php          # JSON health check endpoint
│   └── status-feed.php     # RSS 2.0 status feed
├── assets/
│   ├── styles-v2.css       # Modern design system
│   ├── components.js       # Web Components (td-nav, td-footer)
│   └── normalize.css       # CSS reset
└── support/
    ├── *.php               # Page entry points
    ├── ajax.php            # Client-side AJAX dispatcher
    ├── api/
    │   └── http.php        # REST API dispatcher
    └── include/
        ├── class.*.php     # Core classes (ORM models, utilities)
        ├── ajax.*.php      # AJAX handlers
        ├── client/         # Client portal templates
        ├── staff/          # Admin panel templates
        ├── plugins/        # Plugin directory
        ├── laminas-mail/   # Vendored email library
        └── mpdf/           # Vendored PDF library
```

---

## 🔧 Common Tasks

### Adding a New Page
1. Create HTML file in root or appropriate directory
2. Include design system: `<link rel="stylesheet" href="/assets/styles-v2.css">`
3. Add SEO meta tags (see `index.html` for template)
4. Include live status indicator in nav
5. Add page to sitemap if public

### Adding a New API Endpoint
```php
// Create /api/endpoint.php
<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache');
header('Access-Control-Allow-Origin: *');

// Handle OPTIONS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Your logic here
echo json_encode(['success' => true]);
```

### Adding a Support API Route
```php
// In support/api/http.php, add to dispatcher:
url_post("^/custom\.json$", array('api.custom.php:CustomApiController', 'handle'))

// Create support/include/api.custom.php:
class CustomApiController extends ApiController {
    function handle() {
        $data = $this->getRequest('json');
        return $this->response(200, json_encode(['success' => true]));
    }
}
```

### Adding a Client AJAX Endpoint
```php
// In support/ajax.php, add to dispatcher patterns:
url('^/custom/', patterns('ajax.custom.php:CustomAjaxAPI',
    url_get('^data$', 'getData'),
    url_post('^save$', 'saveData')
))
```

### Hooking into Events
```php
// In a plugin or custom include:
Signal::connect('ticket.created', function($ticket, &$data) {
    $ch = curl_init('https://hooks.example.com/ticket');
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'id' => $ticket->getId(),
        'subject' => $ticket->getSubject(),
    ]));
    curl_exec($ch);
});
```

---

## ⚡ Performance Notes

- **ORM caching**: Uses APCu when available (check `class.orm.php` ModelMeta)
- **Session handling**: Custom `osTicketSession` with DB backend
- **Static assets**: Leverage browser caching with long cache headers
- **No Composer**: All dependencies vendored to avoid deployment complexity
- **Minimal JS**: Vanilla JS only, no heavy frameworks

---

## 🎯 Code Style Conventions

- **PHP**: 4-space indent, `camelCase` methods, `snake_case` DB columns
- **CSS**: Kebab-case for classes/variables, mobile-first responsive, use design tokens
- **JS**: Vanilla JS preferred, async/await over callbacks
- **HTML**: Semantic elements, ARIA labels where appropriate
- **Comments**: Explain WHY not WHAT - especially for security decisions

---

## 🚨 Gotchas & Pitfalls

1. **Table prefixes**: Always use constants (`TICKET_TABLE`), never raw strings
2. **Direct file access**: Check for `basename()` guard at top of includes
3. **Signal order**: Handlers run in connection order - be aware of dependencies
4. **Session state**: API calls use `API_SESSION` for stateless handling
5. **CSRF on AJAX**: Must include token in `X-CSRFToken` header or `__CSRFToken__` param
6. **Timezone**: Everything stored as UTC, converted on display
7. **Design system versions**: New pages use `styles-v2.css`, legacy uses `styles.css`

---

## 🔮 Future Roadmap

### Planned Enhancements
- [ ] Migrate all pages to `styles-v2.css`
- [ ] Add shared navigation component (PHP include or Web Component)
- [ ] Implement service worker for offline support
- [ ] Add dark/light mode toggle (dark is default, light optional)
- [ ] Integrate real uptime monitoring backend for status page
- [ ] Add RSS feed for status updates

### Architecture Principles
- Maintain the vendored dependency approach (no Composer in production)
- Keep the Signal system for extensibility over direct modifications
- Preserve the dark-mode-first design philosophy
- Use design tokens from `styles-v2.css` - don't introduce new color systems
- Follow the established ORM patterns for new models
- Keep pages lightweight - target < 100KB total page weight

### SEO & Accessibility
- All pages should have:
  - Canonical URL
  - Open Graph meta tags
  - Twitter Card meta tags
  - JSON-LD structured data where appropriate
  - Proper heading hierarchy (single h1, semantic structure)
  - Alt text on all images
  - Keyboard navigable interactions
