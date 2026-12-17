<style>
  .top-header{
    background:var(--mb-navy, #0b1b3a);
    height:60px;
    flex-shrink:0;
    position:relative;
    z-index:1060;
    border-bottom:3px solid transparent;
    border-image:var(--mb-gradient, linear-gradient(90deg,#ff7a00,#f20c4f)) 1;
  }
  .top-logo-card{ background:#fff; border-radius:10px; padding:3px 8px; }
  .top-logo-card img{ height:32px; width:auto; display:block; }
  .top-menu-btn{ color:#fff; border:1px solid rgba(255,255,255,.35); }
  .top-menu-btn:hover{ background:var(--mb-gradient, linear-gradient(90deg,#ff7a00,#f20c4f)); border-color:transparent; color:#fff; }
  .top-bell-dot{ background:var(--mb-pink, #f20c4f) !important; }
  .top-avatar{ background:var(--mb-gradient, linear-gradient(90deg,#ff7a00,#f20c4f)); width:34px; height:34px; }

  .search-wrap{ background:#fff; border-radius:20px; height:36px; }
  .search-wrap input{ background:transparent !important; border:0 !important; color:#0b1b3a !important; box-shadow:none !important; }
  .search-wrap input::placeholder{ color:#7a8a9e !important; }
  .search-wrap input:focus{ outline:none; box-shadow:none !important; }
  .dropdown-toggle::after{ display:none !important; }
  .admin-dropdown{ background:#16284d; border:0; border-radius:12px; min-width:190px; padding:8px; }
  .admin-dropdown .dropdown-item{ color:#fff; border-radius:8px; padding:9px 12px; font-size:13px; }
  .admin-dropdown .dropdown-item:hover{ background:rgba(255,255,255,.12); color:#fff; }

  @media(max-width:767.98px){
    .top-header{ padding-left:10px !important; padding-right:10px !important; gap:8px !important; }
    .top-logo-card img{ height:26px; }
    .top-menu-btn{ flex-shrink:0; }
    .top-actions{ gap:6px !important; }
    .top-admin{ padding:4px !important; }
    .top-admin .admin-name{ display:none !important; }
    .top-admin .admin-chevron{ font-size:11px; }
  }
</style>

<header class="top-header d-flex align-items-center px-3 gap-3 text-white">
  <div class="top-logo top-logo-card flex-shrink-0">
    <img src="../assets/images/logo.png" alt="MarkeBran">
  </div>

  <button type="button" class="top-menu-btn btn btn-sm" onclick="toggleSidebar()" aria-label="Toggle sidebar">
    <i class="bi bi-list"></i>
  </button>

  <div class="search-wrap d-none d-md-flex align-items-center px-3 gap-2 position-absolute top-50 start-50 translate-middle" style="width:280px;">
    <i class="bi bi-search text-secondary"></i>
    <input class="form-control form-control-sm p-0 border-0" placeholder="Search enquiries, jobs..." aria-label="Search">
  </div>

  <div class="top-actions ms-auto d-flex align-items-center gap-2">
    <button type="button" class="btn btn-sm bg-white bg-opacity-10 text-white rounded-circle position-relative" aria-label="Notifications">
      <i class="bi bi-bell"></i>
      <span class="top-bell-dot position-absolute top-0 start-100 translate-middle badge rounded-pill p-1"></span>
    </button>

    <div class="dropdown">
      <div class="top-admin d-flex align-items-center gap-2 px-2 py-1 rounded-3 dropdown-toggle" style="background:rgba(255,255,255,.12);cursor:pointer;" data-bs-toggle="dropdown" role="button">
        <span class="top-avatar d-flex align-items-center justify-content-center rounded-2 fw-bold text-white flex-shrink-0">
          <?= e(strtoupper(substr($_SESSION['admin'], 0, 1))) ?>
        </span>
        <span class="admin-name lh-1 d-none d-sm-block">
          <b class="d-block"><?= e($_SESSION['admin']) ?></b>
          <small class="text-white-50">Super Admin</small>
        </span>
        <i class="admin-chevron bi bi-chevron-down"></i>
      </div>

      <ul class="dropdown-menu dropdown-menu-end admin-dropdown shadow mt-2">
        <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i> My Profile</a></li>
        <li><a class="dropdown-item" href="change-password.php"><i class="bi bi-key me-2"></i> Change Password</a></li>
        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Sign Out</a></li>
      </ul>
    </div>
  </div>
</header>