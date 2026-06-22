<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once APP_ROOT . '/app/Services/SourceManager.php';
require_once APP_ROOT . '/app/Services/RouterService.php';

$type = (string)($_GET['type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$bestKey = RouterService::bestProviderKey();
$providers = SourceManager::enabledProviders();

$p = null;
foreach ($providers as $pp) {
  if ($bestKey && method_exists($pp, 'key') && $pp->key() === $bestKey) { $p = $pp; break; }
}
if (!$p && $providers) $p = $providers[0];

// 1. Fetch Categories from the API
$cats = [];
if ($p && method_exists($p, 'classes')) {
  $tmp = $p->classes();
  if (is_array($tmp) && count($tmp) > 0) $cats = $tmp;
}

// ============================================================
// AUTO-GROUPING ALGORITHM
// ============================================================
$nav_movie = []; $nav_tv = []; $nav_variety = []; $nav_anime = [];

// ✅ Define the empty Parent Folders we want to delete from the filters
$empty_parents = ['电影', '电视剧', '连续剧', '综艺', '动漫'];

foreach ($cats as $c) {
    $n = trim((string)($c['name'] ?? ''));

    // ✅ Skip the empty parent folders completely!
    if (in_array($n, $empty_parents)) {
        continue;
    }

    if (mb_strpos($n, '电影') !== false || mb_strpos($n, '片') !== false || mb_strpos($n, '影') !== false) {
        $nav_movie[] = $c;
    } elseif (mb_strpos($n, '剧') !== false) {
        $nav_tv[] = $c;
    } elseif (mb_strpos($n, '综艺') !== false || mb_strpos($n, '娱乐') !== false) {
        $nav_variety[] = $c;
    } elseif (mb_strpos($n, '漫') !== false || mb_strpos($n, '动画') !== false) {
        $nav_anime[] = $c;
    }
}

// Find out which group the user is currently looking at
$current_group = [];
$active_main = 'movie';

$groups = ['movie' => $nav_movie, 'tv' => $nav_tv, 'variety' => $nav_variety, 'anime' => $nav_anime];
foreach ($groups as $key => $group) {
    foreach ($group as $c) {
        if ((string)$c['id'] === $type) {
            $current_group = $group;
            $active_main = $key;
            break 2;
        }
    }
}

// If user just clicks "category.php", default to the first valid Movie category (like ID 6)
if (empty($current_group) && !empty($nav_movie)) {
    $current_group = $nav_movie;
    $type = (string)$nav_movie[0]['id'];
    $active_main = 'movie';
}

$catName = 'Category';
foreach ($current_group as $c) {
  if ((string)($c['id'] ?? '') === $type) { $catName = (string)($c['name'] ?? $type); break; }
}
// ============================================================

// 2. Safe Filters (Only Year is guaranteed to work across all APIs)
$current_year  = $_GET['year'] ?? '';
$current_lang  = $_GET['lang'] ?? 'zh';

$filters = [
  'by'   => (string)($_GET['by'] ?? ''),
  'year' => $current_year,
];

// URL Helper
function q(array $override = []): string {
  $p = $_GET;
  foreach ($override as $k => $v) {
    if ($v === null || $v === '') unset($p[$k]);
    else $p[$k] = $v;
  }
  if (array_key_exists('by', $override) || array_key_exists('year', $override) || array_key_exists('type', $override)) {
    $p['page'] = 1;
  }
  return '?' . http_build_query($p, '', '&', PHP_QUERY_RFC3986);
}

// 3. Fetch Movies
$items = [];
$totalPages = 1;
if ($p && $type !== '' && method_exists($p, 'listByType')) {
  try {
    $ref = new ReflectionMethod($p, 'listByType');
    if ($ref->getNumberOfParameters() >= 3) {
      $res = $p->listByType($type, $page, $filters);
    } else {
      $res = $p->listByType($type, $page);
    }
  } catch (Throwable $e) {
    $res = $p->listByType($type, $page);
  }
  $items = $res['items'] ?? [];
  $totalPages = (int)($res['total_pages'] ?? 1);
}

$filter_years = ['2026','2025','2024','2023','2022','2021','2020','2019','2018','2017'];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="/assets/app.css">
  <title><?= htmlspecialchars(t($catName)) ?> - VOD Demo</title>
  <style>
    .pager { display:flex; gap:10px; align-items:center; justify-content:center; margin-top:30px; }
    .pager a, .pager span { display:inline-flex; align-items:center; justify-content:center; padding:8px 16px; border-radius:8px; text-decoration:none; background: var(--panel-bg); border:1px solid var(--border); color:var(--text-main); transition: all 0.2s; font-size: 14px; }
    .pager a:hover { border-color: var(--accent); color: var(--accent); }
    .pager .disabled { opacity:.45; pointer-events:none; }
  </style>
</head>
<body>

<?php
  // 1. Read Language from Browser Cookie (Defaults to 'zh')
  $current_lang = $_COOKIE['lang'] ?? 'zh';

  // 2. Main Menu Translation Dictionary
  $tr_nav = [
      'home'    => ['zh'=>'首页', 'en'=>'Home', 'ms'=>'Utama'],
      'movie'   => ['zh'=>'电影', 'en'=>'Movies', 'ms'=>'Filem'],
      'tv'      => ['zh'=>'电视剧', 'en'=>'TV Shows', 'ms'=>'Drama TV'],
      'variety' => ['zh'=>'综艺', 'en'=>'Variety', 'ms'=>'Rancangan'],
      'anime'   => ['zh'=>'动漫', 'en'=>'Anime', 'ms'=>'Anime'],
  ];
?>
<header class="site-header">
  <div class="header-inner">
    <div style="display:flex; align-items:center;">
      <a href="/" class="logo">VOD Demo</a>
      
      <?php
        // ✅ Active Tab Detection Logic
        $active_tab = 'home';
        $curr_script = basename($_SERVER['SCRIPT_NAME']);
        $curr_type = (string)($_GET['type'] ?? '');

        // If we are on the category page, check which group the current ID belongs to
        if ($curr_script === 'category.php' && $curr_type !== '') {
            $active_tab = ''; // Clear default
            foreach ($nav_movie as $c) if ((string)$c['id'] === $curr_type) $active_tab = 'movie';
            foreach ($nav_tv as $c) if ((string)$c['id'] === $curr_type) $active_tab = 'tv';
            foreach ($nav_variety as $c) if ((string)$c['id'] === $curr_type) $active_tab = 'variety';
            foreach ($nav_anime as $c) if ((string)$c['id'] === $curr_type) $active_tab = 'anime';
        } 
        // If we are on Search, Detail, or Play, turn off the Home highlight
        elseif ($curr_script !== 'home.php' && $curr_script !== 'index.php' && $curr_script !== '') {
            $active_tab = ''; 
        }
      ?>
      <nav class="nav-links">
        <a href="/" class="nav-item <?= $active_tab === 'home' ? 'active' : '' ?>"><?= $tr_nav['home'][$current_lang] ?></a>
        <?php if(!empty($nav_movie)): ?>
          <a href="/category.php?type=<?= $nav_movie[0]['id'] ?>" class="nav-item <?= $active_tab === 'movie' ? 'active' : '' ?>"><?= $tr_nav['movie'][$current_lang] ?></a>
        <?php endif; ?>
        <?php if(!empty($nav_tv)): ?>
          <a href="/category.php?type=<?= $nav_tv[0]['id'] ?>" class="nav-item <?= $active_tab === 'tv' ? 'active' : '' ?>"><?= $tr_nav['tv'][$current_lang] ?></a>
        <?php endif; ?>
        <?php if(!empty($nav_variety)): ?>
          <a href="/category.php?type=<?= $nav_variety[0]['id'] ?>" class="nav-item <?= $active_tab === 'variety' ? 'active' : '' ?>"><?= $tr_nav['variety'][$current_lang] ?></a>
        <?php endif; ?>
        <?php if(!empty($nav_anime)): ?>
          <a href="/category.php?type=<?= $nav_anime[0]['id'] ?>" class="nav-item <?= $active_tab === 'anime' ? 'active' : '' ?>"><?= $tr_nav['anime'][$current_lang] ?></a>
        <?php endif; ?>
      </nav>
    </div>

    <div style="display:flex; gap:15px; align-items:center;">
      <form class="header-search" action="/search.php" method="get">
        <input name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="<?= t('search_placeholder') ?>" />
        <button><?= t('search_btn') ?></button>
      </form>
      
      <div class="dropdown">
          <button class="dropdown-btn"><?= t('categories') ?> ▼</button>
          <div class="dropdown-menu">
            <?php if(!empty($cats)) foreach ($cats as $c): ?>
              <a class="dropdown-item" href="/category.php?type=<?= urlencode($c['id']) ?>"><?= htmlspecialchars(t($c['name'])) ?></a>
            <?php endforeach; ?>
          </div>
      </div>
      
      <div class="dropdown">
          <button class="dropdown-btn">
            <?php 
              $lang_names = ['zh' => '中文', 'en' => 'EN', 'ms' => 'MS'];
              echo $lang_names[$current_lang] ?? 'Language';
            ?> ▼
          </button>
          <div class="dropdown-menu menu-sm">
              <a class="dropdown-item <?= $current_lang == 'zh' ? 'active' : '' ?>" href="#" onclick="document.cookie='lang=zh; path=/; max-age=31536000'; window.location.reload(); return false;">中文</a>
              <a class="dropdown-item <?= $current_lang == 'en' ? 'active' : '' ?>" href="#" onclick="document.cookie='lang=en; path=/; max-age=31536000'; window.location.reload(); return false;">English</a>
              <a class="dropdown-item <?= $current_lang == 'ms' ? 'active' : '' ?>" href="#" onclick="document.cookie='lang=ms; path=/; max-age=31536000'; window.location.reload(); return false;">Bahasa Melayu</a>
          </div>
      </div>
    </div>
  </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropdowns = document.querySelectorAll('.dropdown');
    
    dropdowns.forEach(drop => {
        const btn = drop.querySelector('.dropdown-btn');
        const menu = drop.querySelector('.dropdown-menu');
        
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Is this menu already open?
            const isOpen = menu.classList.contains('show');
            
            // First, close ALL menus to keep things clean
            document.querySelectorAll('.dropdown-menu').forEach(m => m.classList.remove('show'));
            
            // If it wasn't open, open it now! (If it WAS open, it just stays closed)
            if (!isOpen) {
                menu.classList.add('show');
            }
        });
    });

    // If the user taps anywhere else on the screen, close the menus!
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-menu').forEach(m => m.classList.remove('show'));
        }
    });
});
</script>

<div class="container">

  <h2 class="h2" style="margin-bottom:20px;"><?= htmlspecialchars(t($catName)) ?></h2>

  <div class="filter-box">
    
    <div class="filter-box">
    
    <div class="filter-row">
      <div class="filter-label"><?= ['zh'=>'类型', 'en'=>'Type', 'ms'=>'Jenis'][$current_lang] ?></div>
      <div class="filter-items">
        <?php 
          // ✅ 包含所有细分分类（短剧、有声动漫等）的终极翻译字典
          $tr_types = [
              // 电影
              '动作片' => ['zh'=>'动作片', 'en'=>'Action', 'ms'=>'Aksi'],
              '喜剧片' => ['zh'=>'喜剧片', 'en'=>'Comedy', 'ms'=>'Komedi'],
              '爱情片' => ['zh'=>'爱情片', 'en'=>'Romance', 'ms'=>'Romantik'],
              '科幻片' => ['zh'=>'科幻片', 'en'=>'Sci-Fi', 'ms'=>'Sains Fiksyen'],
              '恐怖片' => ['zh'=>'恐怖片', 'en'=>'Horror', 'ms'=>'Seram'],
              '剧情片' => ['zh'=>'剧情片', 'en'=>'Drama', 'ms'=>'Drama'],
              '战争片' => ['zh'=>'战争片', 'en'=>'War', 'ms'=>'Perang'],
              '纪录片' => ['zh'=>'纪录片', 'en'=>'Documentary', 'ms'=>'Dokumentari'],
              '动画片' => ['zh'=>'动画片', 'en'=>'Animation', 'ms'=>'Animasi'],
              '预告片' => ['zh'=>'预告片', 'en'=>'Trailer', 'ms'=>'Treler'],
              '影视解说' => ['zh'=>'影视解说', 'en'=>'Recap', 'ms'=>'Ringkasan'],
              '4K电影' => ['zh'=>'4K电影', 'en'=>'4K Movies', 'ms'=>'Filem 4K'],
              '邵氏电影' => ['zh'=>'邵氏电影', 'en'=>'Shaw Bros', 'ms'=>'Shaw Bros'],
              'Netflix电影' => ['zh'=>'Netflix电影', 'en'=>'Netflix', 'ms'=>'Netflix'],
              
              // 电视剧 & 短剧类 (TV Shows & Shorts)
              '国产剧' => ['zh'=>'国产剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
              '大陆剧' => ['zh'=>'大陆剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
              '内地剧' => ['zh'=>'内地剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
              '陆剧' => ['zh'=>'陆剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
              '韩国剧' => ['zh'=>'韩国剧', 'en'=>'K-Drama', 'ms'=>'Drama Korea'],
              '韩剧' => ['zh'=>'韩剧', 'en'=>'K-Drama', 'ms'=>'Drama Korea'],
              '欧美剧' => ['zh'=>'欧美剧', 'en'=>'Western', 'ms'=>'Barat'],
              '美剧' => ['zh'=>'美剧', 'en'=>'Western', 'ms'=>'Barat'],
              '香港剧' => ['zh'=>'香港剧', 'en'=>'HK-Drama', 'ms'=>'Drama HK'],
              '港剧' => ['zh'=>'港剧', 'en'=>'HK-Drama', 'ms'=>'Drama HK'],
              '台湾剧' => ['zh'=>'台湾剧', 'en'=>'TW-Drama', 'ms'=>'Drama Taiwan'],
              '台剧' => ['zh'=>'台剧', 'en'=>'TW-Drama', 'ms'=>'Drama Taiwan'],
              '日本剧' => ['zh'=>'日本剧', 'en'=>'J-Drama', 'ms'=>'Drama Jepun'],
              '日剧' => ['zh'=>'日剧', 'en'=>'J-Drama', 'ms'=>'Drama Jepun'],
              '海外剧' => ['zh'=>'海外剧', 'en'=>'Overseas', 'ms'=>'Luar Negara'],
              '泰剧'   => ['zh'=>'泰剧', 'en'=>'Thai-Drama', 'ms'=>'Drama Thai'],
              '泰国剧' => ['zh'=>'泰国剧', 'en'=>'Thai-Drama', 'ms'=>'Drama Thai'],
              '新马剧' => ['zh'=>'新马剧', 'en'=>'SG/MY-Drama', 'ms'=>'Drama SG/MY'],
              
              // ✅ 你新增加的短剧和网飞分类
              '短剧' => ['zh'=>'短剧', 'en'=>'Short Drama', 'ms'=>'Drama Pendek'],
              '反转' => ['zh'=>'反转', 'en'=>'Plot Twist', 'ms'=>'Plot Twist'],
              '爽剧' => ['zh'=>'爽剧', 'en'=>'Satisfying', 'ms'=>'Drama Memuaskan'],
              'Netflix自制剧' => ['zh'=>'Netflix自制剧', 'en'=>'Netflix Original', 'ms'=>'Netflix Asli'],
              '擦边短剧' => ['zh'=>'擦边短剧', 'en'=>'Racy Shorts', 'ms'=>'Shorts Sensasi'],
              
              // 综艺
              '大陆综艺' => ['zh'=>'大陆综艺', 'en'=>'CN-Variety', 'ms'=>'Variasi CN'],
              '内地综艺' => ['zh'=>'内地综艺', 'en'=>'CN-Variety', 'ms'=>'Variasi CN'],
              '国产综艺' => ['zh'=>'国产综艺', 'en'=>'CN-Variety', 'ms'=>'Variasi CN'],
              '日韩综艺' => ['zh'=>'日韩综艺', 'en'=>'KR/JP-Variety', 'ms'=>'Variasi KR/JP'],
              '韩国综艺' => ['zh'=>'韩国综艺', 'en'=>'KR-Variety', 'ms'=>'Variasi KR'],
              '港台综艺' => ['zh'=>'港台综艺', 'en'=>'TW/HK-Variety', 'ms'=>'Variasi TW/HK'],
              '台湾综艺' => ['zh'=>'台湾综艺', 'en'=>'TW-Variety', 'ms'=>'Variasi TW'],
              '欧美综艺' => ['zh'=>'欧美综艺', 'en'=>'Western-Variety', 'ms'=>'Variasi Barat'],
              
              // 动漫
              '国产动漫' => ['zh'=>'国产动漫', 'en'=>'CN-Anime', 'ms'=>'Anime CN'],
              '大陆动漫' => ['zh'=>'大陆动漫', 'en'=>'CN-Anime', 'ms'=>'Anime CN'],
              '日韩动漫' => ['zh'=>'日韩动漫', 'en'=>'JP/KR-Anime', 'ms'=>'Anime JP/KR'],
              '日本动漫' => ['zh'=>'日本动漫', 'en'=>'JP-Anime', 'ms'=>'Anime JP'],
              '欧美动漫' => ['zh'=>'欧美动漫', 'en'=>'Western-Anime', 'ms'=>'Anime Barat'],
              '港台动漫' => ['zh'=>'港台动漫', 'en'=>'TW/HK-Anime', 'ms'=>'Anime TW/HK'],
              '海外动漫' => ['zh'=>'海外动漫', 'en'=>'Overseas-Anime', 'ms'=>'Anime Luar Negara'],
              
              // ✅ 你新增加的有声动漫
              '有声动漫' => ['zh'=>'有声动漫', 'en'=>'Audio Anime', 'ms'=>'Anime Audio'],
          ];
        
          foreach($current_group as $c): 
            $raw_name = trim((string)$c['name']);
            // 如果在字典里，就翻译；如果不在，就显示原来的中文
            $display_name = isset($tr_types[$raw_name]) ? $tr_types[$raw_name][$current_lang] : $raw_name;
        ?>
          <a href="<?= q(['type'=>$c['id']]) ?>" class="filter-item <?= $type === (string)$c['id'] ? 'active' : '' ?>">
            <?= htmlspecialchars($display_name) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="filter-row">
      <div class="filter-label"><?= ['zh'=>'年份', 'en'=>'Year', 'ms'=>'Tahun'][$current_lang] ?></div>
      <div class="filter-items">
        <a href="<?= q(['year'=>null]) ?>" class="filter-item <?= $current_year === '' ? 'active' : '' ?>">
          <?= ['zh'=>'全部', 'en'=>'All', 'ms'=>'Semua'][$current_lang] ?>
        </a>
        <?php foreach($filter_years as $fy): ?>
          <a href="<?= q(['year'=>$fy]) ?>" class="filter-item <?= $current_year === $fy ? 'active' : '' ?>"><?= $fy ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="grid">
    <?php if (!$items): ?>
      <div style="opacity:.75; padding:40px; text-align:center; width:100%; grid-column: 1 / -1;">
        <?= ['zh'=>'未找到结果。请尝试其他类型或年份。', 'en'=>'No items found. Please try a different type or year.', 'ms'=>'Tiada item dijumpai. Sila cuba jenis atau tahun lain.'][$current_lang] ?>
      </div>
    <?php endif; ?>

    <?php foreach($items as $it): ?>
      <?php $srcName = SourceManager::nameByKey((string)($it['sourceKey'] ?? '')); ?>
      <a class="card" href="/detail.php?source=<?= urlencode((string)($it['sourceKey'] ?? '')) ?>&id=<?= urlencode((string)($it['id'] ?? '')) ?>">
        <div class="poster-wrapper">
          <img class="poster" src="<?= htmlspecialchars((string)($it['poster'] ?? '')) ?>" alt="">
        </div>
        <div class="t"><?= htmlspecialchars((string)($it['title'] ?? '')) ?></div>
        <div class="src"><?= htmlspecialchars($srcName) ?></div>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($totalPages > 1): ?>
    <div class="pager">
      <a class="<?= ($page <= 1 ? 'disabled' : '') ?>" href="<?= q(['page'=>max(1, $page-1)]) ?>">Prev</a>
      <span>Page <?= (int)$page ?> / <?= max(1, (int)$totalPages) ?></span>
      <a class="<?= ($page >= $totalPages ? 'disabled' : '') ?>" href="<?= q(['page'=>$page+1]) ?>">Next</a>
    </div>
  <?php endif; ?>

</div>
</body>
</html>