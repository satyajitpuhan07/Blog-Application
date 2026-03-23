// ── Protect Admin Pages ───────────────────────────────────
function requireAdminAuth() {
  if (!isLoggedIn() || !isAdmin()) {
    window.location.href = '../login.html';
  }
}

// ── Toggle Admin Mobile Menu ──────────────────────────────
function toggleAdminMenu() {
  const menu = document.getElementById('admin-mobile-menu');
  if (menu) menu.classList.toggle('open');
}

// ── Render Sidebar ────────────────────────────────────────
function renderSidebar(activePage = '') {
  const user = getUser();

  return `
    <aside class="sidebar">

      <!-- Brand -->
      <div class="sidebar-brand">
        Wooble <span>Admin</span>
      </div>

      <!-- Navigation Links -->
      <nav class="sidebar-nav">

        <a href="dashboard.html"
           class="${activePage === 'dashboard' ? 'active' : ''}">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
          </svg>
          Dashboard
        </a>

        <a href="posts.html"
           class="${activePage === 'posts' ? 'active' : ''}">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
          </svg>
          Posts
        </a>

        <a href="create-post.html"
           class="${activePage === 'create-post' ? 'active' : ''}">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 4v16m8-8H4"/>
          </svg>
          New Post
        </a>

        <a href="tags.html"
           class="${activePage === 'tags' ? 'active' : ''}">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
          </svg>
          Tags
        </a>

        <a href="comments.html"
           class="${activePage === 'comments' ? 'active' : ''}">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
          </svg>
          Comments
        </a>

        <a href="users.html"
           class="${activePage === 'users' ? 'active' : ''}">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
          </svg>
          Users
        </a>

        <hr style="border-color:rgba(255,255,255,0.1); margin:0.5rem 0;">

        <a href="../blog.html">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
          </svg>
          View Blog
        </a>

      </nav>

      <!-- Footer with user name and sign out -->
      <div class="sidebar-footer">
        <div style="font-size:0.8rem; color:rgba(255,255,255,0.5); margin-bottom:0.5rem;">
          ${user?.name}
        </div>
        <button class="btn btn-ghost btn-sm"
                style="color:rgba(255,255,255,0.7); width:100%; justify-content:center;"
                onclick="logout()">
          Sign Out
        </button>
      </div>

    </aside>

    <!-- Admin Mobile Top Bar -->
    <div style="display:none;" id="admin-topbar"
         class="admin-topbar">
      <div style="display:flex; align-items:center; justify-content:space-between;
                  padding:0 1rem; height:56px;
                  background:var(--blue-dark); color:white;
                  position:fixed; top:0; left:0; right:0; z-index:200;">
        <div style="font-size:1rem; font-weight:800;">
          Wooble <span style="color:#60a5fa;">Admin</span>
        </div>
        <button onclick="toggleAdminMenu()"
                style="background:none; border:none; color:white; cursor:pointer; padding:0.5rem;">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"
               style="width:24px; height:24px;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      </div>
    </div>

    <!-- Admin Mobile Menu -->
    <div class="admin-mobile-menu" id="admin-mobile-menu">
      <a href="dashboard.html" class="${activePage === 'dashboard' ? 'active' : ''}">
        🏠 Dashboard
      </a>
      <a href="posts.html" class="${activePage === 'posts' ? 'active' : ''}">
        📝 Posts
      </a>
      <a href="create-post.html" class="${activePage === 'create-post' ? 'active' : ''}">
        ➕ New Post
      </a>
      <a href="tags.html" class="${activePage === 'tags' ? 'active' : ''}">
        🏷️ Tags
      </a>
      <a href="comments.html" class="${activePage === 'comments' ? 'active' : ''}">
        💬 Comments
      </a>
      <a href="users.html" class="${activePage === 'users' ? 'active' : ''}">
        👥 Users
      </a>
      <a href="../blog.html">
        🌐 View Blog
      </a>
      <a href="#" onclick="logout()" style="color:#ef4444;">
        🚪 Sign Out
      </a>
    </div>
  `;
}