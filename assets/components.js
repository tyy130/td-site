/**
 * TacticDev Navigation Web Component
 * Provides consistent navigation across all pages with live status indicator.
 * 
 * Usage:
 * <script src="/assets/nav.js" defer></script>
 * <td-nav active="home"></td-nav>
 * 
 * Attributes:
 * - active: Current page ("home" | "products" | "support" | "status")
 */
class TacticNav extends HTMLElement {
  constructor() {
    super();
    this.attachShadow({ mode: 'open' });
  }

  static get observedAttributes() {
    return ['active'];
  }

  connectedCallback() {
    this.render();
    this.checkStatus();
  }

  attributeChangedCallback() {
    this.render();
  }

  get active() {
    return this.getAttribute('active') || '';
  }

  async checkStatus() {
    try {
      const res = await fetch('/api/health.php');
      if (res.ok) {
        const data = await res.json();
        const statusEl = this.shadowRoot.getElementById('nav-status');
        const labelEl = this.shadowRoot.getElementById('status-label');
        
        if (data.status === 'healthy') {
          statusEl.className = 'status-link';
          labelEl.textContent = 'All Systems OK';
        } else if (data.status === 'degraded') {
          statusEl.className = 'status-link degraded';
          labelEl.textContent = 'Degraded';
        } else {
          statusEl.className = 'status-link down';
          labelEl.textContent = 'Issues';
        }
      }
    } catch (e) {
      // Silent fail - status indicator remains in default state
    }
  }

  render() {
    const active = this.active;
    
    this.shadowRoot.innerHTML = `
      <style>
        :host {
          display: block;
        }
        
        * {
          box-sizing: border-box;
        }
        
        nav {
          position: sticky;
          top: 0;
          z-index: 1000;
          background: rgba(5, 5, 9, 0.85);
          backdrop-filter: blur(12px);
          -webkit-backdrop-filter: blur(12px);
          border-bottom: 1px solid #1e1e21;
          padding: 12px 0;
        }
        
        .container {
          max-width: 1200px;
          margin: 0 auto;
          padding: 0 24px;
          display: flex;
          justify-content: space-between;
          align-items: center;
        }
        
        .logo {
          font-weight: 700;
          font-size: 18px;
          color: #f5f7fa;
          text-decoration: none;
          display: flex;
          align-items: center;
          gap: 8px;
        }
        
        .logo:hover {
          color: #f97316;
        }
        
        .logo svg {
          width: 24px;
          height: 24px;
        }
        
        .nav-links {
          display: flex;
          align-items: center;
          gap: 24px;
          margin: 0;
          padding: 0;
          list-style: none;
        }
        
        .nav-links a {
          color: #a8b0b9;
          text-decoration: none;
          font-size: 14px;
          transition: color 0.2s ease;
        }
        
        .nav-links a:hover,
        .nav-links a.active {
          color: #f5f7fa;
        }
        
        .nav-links a.active {
          font-weight: 600;
        }
        
        /* Status Link */
        .status-link {
          display: inline-flex;
          align-items: center;
          gap: 6px;
          padding: 4px 10px;
          border-radius: 999px;
          background: rgba(34, 197, 94, 0.1);
          border: 1px solid rgba(34, 197, 94, 0.3);
          text-decoration: none !important;
          font-size: 12px !important;
          transition: all 0.2s ease;
        }
        
        .status-link::before {
          content: '';
          width: 8px;
          height: 8px;
          border-radius: 50%;
          background: #22c55e;
          animation: pulse 2s infinite;
        }
        
        .status-link:hover {
          background: rgba(34, 197, 94, 0.2);
        }
        
        .status-link.degraded {
          background: rgba(234, 179, 8, 0.1);
          border-color: rgba(234, 179, 8, 0.3);
        }
        
        .status-link.degraded::before {
          background: #eab308;
        }
        
        .status-link.down {
          background: rgba(239, 68, 68, 0.1);
          border-color: rgba(239, 68, 68, 0.3);
        }
        
        .status-link.down::before {
          background: #ef4444;
        }
        
        @keyframes pulse {
          0%, 100% { opacity: 1; }
          50% { opacity: 0.5; }
        }
        
        /* Mobile menu */
        .menu-toggle {
          display: none;
          background: none;
          border: none;
          cursor: pointer;
          padding: 8px;
          color: #f5f7fa;
        }
        
        .menu-toggle svg {
          width: 24px;
          height: 24px;
        }
        
        @media (max-width: 768px) {
          .nav-links {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #0b0b0c;
            flex-direction: column;
            padding: 16px 24px;
            gap: 16px;
            border-bottom: 1px solid #1e1e21;
          }
          
          .nav-links.open {
            display: flex;
          }
          
          .menu-toggle {
            display: block;
          }
        }
      </style>
      
      <nav>
        <div class="container">
          <a href="/" class="logo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="12 2 2 7 12 12 22 7 12 2"/>
              <polyline points="2 17 12 22 22 17"/>
              <polyline points="2 12 12 17 22 12"/>
            </svg>
            TacticDev
          </a>
          
          <button class="menu-toggle" aria-label="Toggle menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"/>
              <line x1="3" y1="6" x2="21" y2="6"/>
              <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
          </button>
          
          <ul class="nav-links">
            <li><a href="/" class="${active === 'home' ? 'active' : ''}">Home</a></li>
            <li><a href="/products/" class="${active === 'products' ? 'active' : ''}">Products</a></li>
            <li><a href="/support/" class="${active === 'support' ? 'active' : ''}">Support</a></li>
            <li>
              <a href="/status.html" id="nav-status" class="status-link ${active === 'status' ? 'active' : ''}">
                <span id="status-label">Status</span>
              </a>
            </li>
          </ul>
        </div>
      </nav>
    `;

    // Mobile menu toggle
    const toggle = this.shadowRoot.querySelector('.menu-toggle');
    const links = this.shadowRoot.querySelector('.nav-links');
    
    toggle?.addEventListener('click', () => {
      links.classList.toggle('open');
    });

    // Close menu on link click
    links?.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        links.classList.remove('open');
      });
    });

    // Close menu on outside click
    document.addEventListener('click', (e) => {
      if (!this.contains(e.target)) {
        links?.classList.remove('open');
      }
    });
  }
}

customElements.define('td-nav', TacticNav);

/**
 * TacticDev Footer Web Component
 * Provides consistent footer across all pages.
 * 
 * Usage:
 * <td-footer></td-footer>
 */
class TacticFooter extends HTMLElement {
  constructor() {
    super();
    this.attachShadow({ mode: 'open' });
  }

  connectedCallback() {
    this.render();
  }

  render() {
    const year = new Date().getFullYear();
    
    this.shadowRoot.innerHTML = `
      <style>
        :host {
          display: block;
        }
        
        footer {
          border-top: 1px solid #1e1e21;
          padding: 32px 0;
          margin-top: auto;
        }
        
        .container {
          max-width: 1200px;
          margin: 0 auto;
          padding: 0 24px;
          display: flex;
          justify-content: space-between;
          align-items: center;
          flex-wrap: wrap;
          gap: 16px;
        }
        
        .copyright {
          color: #6b7280;
          font-size: 14px;
        }
        
        .links {
          display: flex;
          gap: 16px;
          flex-wrap: wrap;
          align-items: center;
        }
        
        .links a {
          color: #a8b0b9;
          text-decoration: none;
          font-size: 14px;
          transition: color 0.2s ease;
        }
        
        .links a:hover {
          color: #f5f7fa;
        }
        
        @media (max-width: 600px) {
          .container {
            flex-direction: column;
            text-align: center;
          }
        }
      </style>
      
      <footer>
        <div class="container">
          <div class="copyright">© ${year} TacticDev • Part of SecLevelAlpha</div>
          <div class="links">
            <a href="/status.html">Status</a>
            <a href="/products/">Products</a>
            <a href="/support/">Support</a>
            <a href="/privacy.html">Privacy</a>
            <a href="mailto:hello@tacticdev.com">hello@tacticdev.com</a>
          </div>
        </div>
      </footer>
    `;
  }
}

customElements.define('td-footer', TacticFooter);
