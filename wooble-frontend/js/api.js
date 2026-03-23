// ── API Config ────────────────────────────────────────────
const API_BASE = 'http://localhost/Wooble_Blog_Api/api';

// ── Token Helpers ─────────────────────────────────────────
function getToken()        { return localStorage.getItem('wooble_token'); }
function getUser()         { const u = localStorage.getItem('wooble_user'); return u ? JSON.parse(u) : null; }
function setAuth(token, u) { localStorage.setItem('wooble_token', token); localStorage.setItem('wooble_user', JSON.stringify(u)); }
function clearAuth()       { localStorage.removeItem('wooble_token'); localStorage.removeItem('wooble_user'); }
function isLoggedIn()      { return !!getToken(); }
function isAdmin()         { const u = getUser(); return u && u.role === 'admin'; }

// ── API Call ──────────────────────────────────────────────
async function api(endpoint, method = 'GET', body = null, auth = false) {
  const headers = { 'Content-Type': 'application/json' };
  if (auth) headers['Authorization'] = 'Bearer ' + getToken();

  const opts = { method, headers };
  if (body) opts.body = JSON.stringify(body);

  try {
    const res  = await fetch(API_BASE + endpoint, opts);
    const data = await res.json();
    return data;
  } catch (e) {
    return { success: false, message: 'Network error. Is your server running?' };
  }
}

// ── Toast Notification ────────────────────────────────────
function showToast(message, type = 'success') {
  const existing = document.getElementById('toast');
  if (existing) existing.remove();

  const toast = document.createElement('div');
  toast.id = 'toast';
  toast.style.cssText = `
    position: fixed; bottom: 2rem; right: 2rem; z-index: 9999;
    background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#2563eb'};
    color: white; padding: 0.85rem 1.5rem; border-radius: 10px;
    font-size: 0.9rem; font-weight: 600;
    font-family: 'Plus Jakarta Sans', sans-serif;
    box-shadow: 0 8px 24px rgba(0,0,0,0.2);
    animation: slideIn 0.3s ease;
  `;
  toast.textContent = message;
  document.body.appendChild(toast);

  const style = document.createElement('style');
  style.textContent = `
    @keyframes slideIn {
      from { opacity: 0; transform: translateY(12px); }
      to   { opacity: 1; transform: none; }
    }
  `;
  document.head.appendChild(style);

  setTimeout(() => toast.remove(), 3500);
}

// ── Confirm Dialog ────────────────────────────────────────
function confirmDialog(message) {
  return new Promise(resolve => {
    const overlay = document.createElement('div');
    overlay.style.cssText = `
      position: fixed; inset: 0; background: rgba(0,0,0,0.5);
      display: flex; align-items: center;
      justify-content: center; z-index: 9999;
    `;
    overlay.innerHTML = `
      <div style="background:white; border-radius:12px; padding:2rem;
                  max-width:400px; width:90%;
                  box-shadow:0 8px 40px rgba(0,0,0,0.2);">
        <p style="font-size:1rem; font-weight:600; margin-bottom:1.5rem; color:#0f172a;">
          ${message}
        </p>
        <div style="display:flex; gap:0.75rem; justify-content:flex-end;">
          <button id="cancel-btn"
            style="padding:0.5rem 1.25rem; border-radius:8px;
                   border:1.5px solid #e2e8f0; background:white;
                   cursor:pointer; font-weight:600;">
            Cancel
          </button>
          <button id="confirm-btn"
            style="padding:0.5rem 1.25rem; border-radius:8px;
                   border:none; background:#ef4444;
                   color:white; cursor:pointer; font-weight:600;">
            Confirm
          </button>
        </div>
      </div>
    `;
    document.body.appendChild(overlay);
    overlay.querySelector('#confirm-btn').onclick = () => { overlay.remove(); resolve(true); };
    overlay.querySelector('#cancel-btn').onclick  = () => { overlay.remove(); resolve(false); };
  });
}

// ── Format Date ───────────────────────────────────────────
function formatDate(dateStr) {
  const d = new Date(dateStr);
  return d.toLocaleDateString('en-IN', {
    day: 'numeric', month: 'short', year: 'numeric'
  });
}

// ── Render Navbar ─────────────────────────────────────────
function renderNavbar(activePage = '') {
  const user        = getUser();
  const isAdminPage = window.location.pathname.includes('/admin/');
  const base        = isAdminPage ? '../' : '';

  return `
    <nav class="navbar">
      <a class="navbar-brand" href="${base}index.html">
        <img src="${base}wooble_image/wooble_logo_blue_1.png" alt="Wooble Logo"
     style="height:36px; object-fit:contain;" />
      </a>
      <div class="navbar-links">
        <a href="${base}index.html" class="${activePage === 'home' ? 'active' : ''}">Home</a>
        <a href="${base}blog.html"  class="${activePage === 'blog' ? 'active' : ''}">Blog</a>
        ${isAdmin() ? `<a href="${base}admin/dashboard.html" class="${activePage === 'admin' ? 'active' : ''}">Admin</a>` : ''}
      </div>
      <!-- Mobile Menu Button -->
      <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"
             style="width:24px; height:24px;">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
      </button>

      <div class="navbar-actions">
        ${isLoggedIn() ? `
          <a href="${base}profile.html"
             style="font-size:0.85rem; color:var(--text-mid); font-weight:500; text-decoration:none;">
            Hi, ${user?.name?.split(' ')[0]} 👋
          </a>
          <button class="btn btn-outline btn-sm" onclick="logout()">Sign Out</button>
        ` : `
          <a href="${base}login.html"    class="btn btn-ghost btn-sm">Sign In</a>
          <a href="${base}register.html" class="btn btn-primary btn-sm">Get Started</a>
        `}
      </div>
    </nav>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobile-menu">
      <a href="${base}index.html">Home</a>
      <a href="${base}blog.html">Blog</a>
      ${isAdmin() ? `<a href="${base}admin/dashboard.html">Admin Panel</a>` : ''}
      ${isLoggedIn() ? `
        <a href="${base}profile.html">My Profile</a>
        <a href="#" onclick="logout()" style="color:#ef4444;">Sign Out</a>
      ` : `
        <a href="${base}login.html">Sign In</a>
        <a href="${base}register.html">Get Started</a>
      `}
    </div>
  `;
}

// ── Logout ────────────────────────────────────────────────
function logout() {
  clearAuth();
  showToast('Signed out successfully');
  const isAdminPage = window.location.pathname.includes('/admin/');
  setTimeout(() => {
    window.location.href = isAdminPage ? '../index.html' : 'index.html';
  }, 800);
}

// ── Render Footer ─────────────────────────────────────────
function renderFooter() {
  const isAdminPage = window.location.pathname.includes('/admin/');
  const base        = isAdminPage ? '../' : '';

  return `
    <footer style="background:var(--blue-dark); color:rgba(255,255,255,0.7);
                   padding:3rem 0 1.5rem; margin-top:4rem;">
      <div class="container">
        <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:2rem; margin-bottom:2rem;">

          <div>
            <div style="font-size:1.2rem; font-weight:800; color:white; margin-bottom:0.75rem;">
              Wooble Blog
            </div>
            <p style="font-size:0.875rem; line-height:1.7;">
              Real stories, expert insights, and valuable knowledge
              from the Wooble community.
            </p>
          </div>

          <div>
            <div style="font-weight:700; color:white; margin-bottom:0.75rem; font-size:0.9rem;">
              Quick Links
            </div>
            <div style="display:flex; flex-direction:column; gap:0.5rem; font-size:0.85rem;">
              <a href="${base}index.html" style="color:rgba(255,255,255,0.7);">Home</a>
              <a href="${base}blog.html"  style="color:rgba(255,255,255,0.7);">Blog</a>
              <a href="${base}login.html" style="color:rgba(255,255,255,0.7);">Sign In</a>
            </div>
          </div>

          <div>
            <div style="font-weight:700; color:white; margin-bottom:0.75rem; font-size:0.9rem;">
              Wooble.org
            </div>
            <div style="display:flex; flex-direction:column; gap:0.5rem; font-size:0.85rem;">
              <a href="https://wooble.org" target="_blank" style="color:rgba(255,255,255,0.7);">Main Site</a>
              <a href="https://wooble.org/about" target="_blank" style="color:rgba(255,255,255,0.7);">About Us</a>
            </div>
          </div>

        </div>
        <div style="border-top:1px solid rgba(255,255,255,0.1);
                    padding-top:1.25rem; font-size:0.8rem; text-align:center;">
          © 2026 Wooble. All rights reserved.
        </div>
      </div>
    </footer>
  `;
}

// ── Mobile Menu Toggle ────────────────────────────────────
function toggleMobileMenu() {
  const menu = document.getElementById('mobile-menu');
  if (menu) menu.classList.toggle('open');
}

// Close mobile menu when clicking outside
document.addEventListener('click', function(e) {
  const menu = document.getElementById('mobile-menu');
  const btn  = document.querySelector('.mobile-menu-btn');
  if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
    menu.classList.remove('open');
  }
});