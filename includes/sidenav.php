<?php
$current = basename($_SERVER['PHP_SELF']);

$menus = [
    'Job' => ['bi-briefcase', ['Job Posts' => 'jobs.php', 'Job Applications' => 'job-applications.php']],
];

function sideLink($label, $icon, $href, $current)
{
    $active = $current === $href ? 'active' : '';
    echo '<div class="side-item"><a class="side-link ' . $active . ' d-flex align-items-center gap-2 p-2 text-decoration-none" href="' . $href . '">'
       . '<i class="bi ' . $icon . '"></i><span class="nav-label">' . $label . '</span></a></div>';
}

function sideMenu($label, $icon, $items)
{
    global $current;
    $isActive = in_array($current, $items, true);
    ?>
    <div class="side-item <?= $isActive ? 'open' : '' ?>">
        <a class="side-link <?= $isActive ? 'active' : '' ?> d-flex align-items-center gap-2 p-2 text-decoration-none" onclick="toggleMenu(this)" style="cursor:pointer;">
            <i class="bi <?= $icon ?>"></i>
            <span class="nav-label"><?= $label ?></span>
            <i class="bi bi-chevron-down arrow ms-auto" style="font-size:10px;"></i>
        </a>

        <div class="submenu ps-4">
            <?php foreach ($items as $key => $value): ?>
                <?php [$text, $href] = is_int($key) ? [$value, '#'] : [$key, $value]; ?>
                <a class="sub-link d-block text-decoration-none p-2 rounded-2 <?= $current === $href ? 'sub-active' : '' ?>" href="<?= $href ?>"><?= $text ?></a>
            <?php endforeach; ?>
        </div>

        <div class="flyout rounded-end-3 shadow p-2">
            <div class="text-white fw-bold px-2 py-2 border-bottom border-white border-opacity-25 mb-1" style="font-size:12px;"><?= strtoupper($label) ?></div>
            <?php foreach ($items as $key => $value): ?>
                <?php [$text, $href] = is_int($key) ? [$value, '#'] : [$key, $value]; ?>
                <a class="d-block text-decoration-none p-2 rounded-2 <?= $current === $href ? 'sub-active' : 'text-white' ?>" href="<?= $href ?>"><?= $text ?></a>
            <?php endforeach; ?>
        </div>
    </div>
<?php } ?>

<style>
  .sidebar{
    width:230px;
    min-height:calc(100vh - 60px);
    align-self:stretch;
    overflow-y:auto;
    overflow-x:hidden;
    flex-shrink:0;
    transition:width .2s, transform .2s;
    position:relative;
    z-index:1055;
    background:var(--mb-navy, #0b1b3a);
  }

  .side-item{ position:relative; }
  .side-link{ color:#c9d1e3; border-radius:8px; font-size:13px; }
  .side-link:hover,.side-link.active,.side-item.open > .side-link{
    background:var(--mb-gradient, linear-gradient(90deg,#ff7a00,#f20c4f));
    color:#fff;
    font-weight:700;
  }
  .submenu{ display:none; font-size:12px; }
  .side-item.open .submenu{ display:block; }
  .sub-link{ color:#c9d1e3; }
  .sub-active{ color:#ffb066 !important; font-weight:700; }
  .submenu a:hover,.flyout a:hover{ background:rgba(255,255,255,.12); color:#fff !important; }

  .flyout{
    display:none;
    position:fixed;
    left:76px;
    top:0;
    width:230px;
    max-height:80vh;
    overflow-y:auto;
    z-index:1050;
    background:#16284d;
    border-left:8px solid transparent;
    background-clip:padding-box !important;
    font-size:12px;
  }

  .flyout a::before{ content:"•"; margin-right:8px; color:#ff9a4d; }

  .sidebar-collapsed .sidebar{ width:80px; padding:8px 4px !important; }
  .sidebar-collapsed .arrow,
  .sidebar-collapsed .side-heading,
  .sidebar-collapsed .logo-text,
  .sidebar-collapsed .submenu{ display:none !important; }

  .sidebar-collapsed .side-link{
    flex-direction:column;
    justify-content:center;
    text-align:center;
    gap:2px !important;
    padding:8px 2px !important;
    cursor:default !important;
  }

  .sidebar-collapsed .side-link i.bi:first-child{ font-size:17px; }

  .sidebar-collapsed .nav-label{
    font-size:8.5px;
    line-height:1.1;
    font-weight:600;
    max-width:100%;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
  }

  .sidebar-collapsed .side-item:hover > .flyout{ display:block; }

  .sidebar,.flyout{ scrollbar-width:none; -ms-overflow-style:none; }
  .sidebar::-webkit-scrollbar,.flyout::-webkit-scrollbar{ display:none; }

  .sidebar-backdrop{ display:none; }

  @media(max-width:767.98px){
    .sidebar,
    .sidebar-collapsed .sidebar{
      position:fixed;
      top:60px;
      left:0;
      bottom:0;
      width:250px;
      min-height:0;
      height:calc(100dvh - 60px);
      padding:12px !important;
      transform:translateX(-100%);
      transition:transform .25s ease;
      overflow-y:auto;
      overflow-x:hidden;
      z-index:1055;
      box-shadow:4px 0 15px rgba(0,0,0,.2);
    }

    body.mobile-sidebar-open .sidebar{
      transform:translateX(0);
    }

    .sidebar-collapsed .arrow,
    .sidebar-collapsed .side-heading,
    .sidebar-collapsed .logo-text{
      display:initial !important;
    }

    .sidebar-collapsed .side-heading{ display:block !important; }

    .sidebar-collapsed .submenu{ display:none !important; }
    .sidebar-collapsed .side-item.open .submenu{ display:block !important; }

    .sidebar-collapsed .side-link{
      flex-direction:row;
      justify-content:flex-start;
      text-align:left;
      gap:8px !important;
      padding:10px !important;
      cursor:pointer !important;
    }

    .sidebar-collapsed .side-link i.bi:first-child{ font-size:16px; }

    .sidebar-collapsed .nav-label{
      font-size:13px;
      line-height:normal;
      font-weight:400;
      max-width:none;
      overflow:visible;
      text-overflow:clip;
      white-space:normal;
    }

    .sidebar-collapsed .side-item:hover > .flyout{ display:none; }
    .flyout{ display:none !important; }

    .sidebar-backdrop{
      display:block;
      position:fixed;
      inset:60px 0 0;
      background:rgba(0,0,0,.4);
      z-index:1050;
      opacity:0;
      visibility:hidden;
      transition:opacity .25s ease, visibility .25s ease;
    }

    body.mobile-sidebar-open .sidebar-backdrop{
      opacity:1;
      visibility:visible;
    }
  }
</style>

<script>
// Apply the saved sidebar state before it renders (no flicker)
if (localStorage.getItem('sidebarCollapsed') === '1') {
  document.body.classList.add('sidebar-collapsed');
}
</script>

<aside class="sidebar p-2 d-flex flex-column">
  <nav class="d-flex flex-column gap-1">
    <p class="side-heading text-white-50 fw-bold px-2 mb-1" style="font-size:10px;">MAIN</p>
    <?php sideLink('Dashboard', 'bi-grid', 'dashboard.php', $current); ?>
    <?php sideLink('Enquiries', 'bi-chat-left', 'enquries.php', $current); ?>
    <?php sideMenu('Job', ...$menus['Job']); ?>
    <?php sideLink('Visitors', 'bi-people', 'visitors.php', $current); ?>
  </nav>
</aside>

<div class="sidebar-backdrop" onclick="closeMobileSidebar()"></div>

<script>
const isCollapsed = () => document.body.classList.contains('sidebar-collapsed');
const isMobileSidebar = () => window.matchMedia('(max-width: 767.98px)').matches;

function closeSubmenus() {
  document.querySelectorAll('.side-item.open').forEach(i => i.classList.remove('open'));
}

function toggleMenu(el) {
  if (isCollapsed() && !isMobileSidebar()) return;

  const item = el.parentElement;
  const wasOpen = item.classList.contains('open');

  closeSubmenus();

  if (!wasOpen) item.classList.add('open');
}

function toggleSidebar() {
  if (isMobileSidebar()) {
    document.body.classList.toggle('mobile-sidebar-open');
    return;
  }

  document.body.classList.toggle('sidebar-collapsed');
  localStorage.setItem('sidebarCollapsed', isCollapsed() ? '1' : '0');
  closeSubmenus();
}

function closeMobileSidebar() {
  document.body.classList.remove('mobile-sidebar-open');
  closeSubmenus();
}

document.querySelectorAll('.side-item').forEach(item => {
  if (!item.querySelector('.flyout')) {
    const link = item.querySelector('.side-link');
    const fly = document.createElement('div');
    fly.className = 'flyout rounded-end-3 shadow';

    const a = document.createElement('a');
    a.className = 'd-block text-decoration-none text-white fw-bold p-3 rounded-2';
    a.href = link.getAttribute('href');
    a.textContent = link.querySelector('.nav-label').textContent;

    fly.appendChild(a);
    item.appendChild(fly);
  }

  item.addEventListener('mouseenter', () => {
    if (!isCollapsed() || isMobileSidebar()) return;

    const fly = item.querySelector('.flyout');
    const top = item.getBoundingClientRect().top;

    fly.style.top = Math.max(8, Math.min(top, window.innerHeight - fly.offsetHeight - 8)) + 'px';
  });
});

document.addEventListener('click', e => {
  if (e.target.closest('a[href="#"]') || (isCollapsed() && !isMobileSidebar() && e.target.closest('.side-link'))) {
    e.preventDefault();
  }

  if (!e.target.closest('.side-item') && !e.target.closest('.sidebar-backdrop')) {
    closeSubmenus();
  }

  if (isMobileSidebar() && e.target.closest('.sidebar a[href]:not([href="#"])')) {
    closeMobileSidebar();
  }
});

window.addEventListener('resize', () => {
  if (!isMobileSidebar()) {
    document.body.classList.remove('mobile-sidebar-open');
  }
});
</script>