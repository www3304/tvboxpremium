<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once APP_ROOT . '/app/Services/SourceManager.php';
require_once APP_ROOT . '/app/Services/RouterService.php';

$bestKey = RouterService::bestProviderKey();
$providers = SourceManager::enabledProviders();

$p = null;
foreach ($providers as $pp) {
  if ($bestKey && $pp->key() === $bestKey) { $p = $pp; break; }
}
if (!$p && $providers) $p = $providers[0];

// 1. Fetch Categories
$cats = [];
if ($p && method_exists($p, 'classes')) {
  $tmp = $p->classes();
  if (is_array($tmp) && count($tmp) > 0) $cats = $tmp;
}

// 2. ULTRA-SMART AUTO-GROUPING (Builds Menus & Sections)
$nav_movie = []; $nav_tv = []; $nav_variety = []; $nav_anime = [];
$empty_parents = ['电影', '电视剧', '连续剧', '综艺', '动漫'];

if (!empty($cats)) {
    foreach ($cats as $c) {
        $n = trim((string)($c['name'] ?? ''));
        if (in_array($n, $empty_parents)) continue;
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
}

// 3. Safe Data Fetcher for the 4 Sections
function fetchSectionItems($p, $typeId) {
    if (!$p || !$typeId || !method_exists($p, 'listByType')) return [];
    try {
        $ref = new ReflectionMethod($p, 'listByType');
        if ($ref->getNumberOfParameters() >= 3) {
            return $p->listByType($typeId, 1, [])['items'] ?? [];
        }
        return $p->listByType($typeId, 1)['items'] ?? [];
    } catch (Throwable $e) {
        return [];
    }
}

// Fetch up to 24 items (approx 4 rows) for each main category
$items_movie   = array_slice(fetchSectionItems($p, $nav_movie[0]['id'] ?? null), 0, 24);
$items_tv      = array_slice(fetchSectionItems($p, $nav_tv[0]['id'] ?? null), 0, 24);
$items_variety = array_slice(fetchSectionItems($p, $nav_variety[0]['id'] ?? null), 0, 24);
$items_anime   = array_slice(fetchSectionItems($p, $nav_anime[0]['id'] ?? null), 0, 24);

// 4. Smart Quick Link Finder
function getQuickLinkId($cats, $keywords, $fallback) {
    if (!empty($cats)) {
        foreach ($cats as $c) {
            foreach ((array)$keywords as $k) {
                if (mb_strpos($c['name'], $k) !== false) return $c['id'];
            }
        }
    }
    return $fallback;
}

// Cookie Language Setup & General Translations
$current_lang = $_COOKIE['lang'] ?? 'zh';
$tr_nav = [
    'home'    => ['zh'=>'首页', 'en'=>'Home', 'ms'=>'Utama'],
    'movie'   => ['zh'=>'电影', 'en'=>'Movies', 'ms'=>'Filem'],
    'tv'      => ['zh'=>'电视剧', 'en'=>'TV Shows', 'ms'=>'Drama TV'],
    'variety' => ['zh'=>'综艺', 'en'=>'Variety', 'ms'=>'Rancangan'],
    'anime'   => ['zh'=>'动漫', 'en'=>'Anime', 'ms'=>'Anime'],
];

// Section Titles Translation
$tr_sec = [
    'movie'   => ['zh'=>'热门电影', 'en'=>'Hot Movies', 'ms'=>'Filem Hangat'],
    'tv'      => ['zh'=>'热门电视剧', 'en'=>'Hot TV Shows', 'ms'=>'Drama Hangat'],
    'variety' => ['zh'=>'热门综艺', 'en'=>'Hot Variety', 'ms'=>'Variasi Hangat'],
    'anime'   => ['zh'=>'热门动漫', 'en'=>'Hot Anime', 'ms'=>'Anime Hangat'],
    'more'    => ['zh'=>'更多 >', 'en'=>'More >', 'ms'=>'Lebih >'],
];

// Quick Links Translation Dictionary
$tr_ql = [
    // Movies
    'action'  => ['zh'=>'动作片', 'en'=>'Action', 'ms'=>'Aksi'],
    'comedy'  => ['zh'=>'喜剧片', 'en'=>'Comedy', 'ms'=>'Komedi'],
    'scifi'   => ['zh'=>'科幻片', 'en'=>'Sci-Fi', 'ms'=>'Sains Fiksyen'],
    'horror'  => ['zh'=>'恐怖片', 'en'=>'Horror', 'ms'=>'Seram'],
    // TV
    'cn'      => ['zh'=>'陆剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
    'kr'      => ['zh'=>'韩剧', 'en'=>'K-Drama', 'ms'=>'Drama Korea'],
    'us'      => ['zh'=>'美剧', 'en'=>'Western', 'ms'=>'Barat'],
    'tw'      => ['zh'=>'台剧', 'en'=>'TW-Drama', 'ms'=>'Drama Taiwan'],
    // Variety/Anime
    'cn_var'  => ['zh'=>'大陆综艺', 'en'=>'CN-Variety', 'ms'=>'Variasi CN'],
    'kr_var'  => ['zh'=>'日韩综艺', 'en'=>'KR-Variety', 'ms'=>'Variasi KR'],
    'jp_ani'  => ['zh'=>'日韩动漫', 'en'=>'JP-Anime', 'ms'=>'Anime JP'],
    'cn_ani'  => ['zh'=>'国产动漫', 'en'=>'CN-Anime', 'ms'=>'Anime CN'],
];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="/assets/app.css">
  <title><?= $tr_nav['home'][$current_lang] ?> - VOD Demo</title>
  <style>
    /* Premium Dashboard Layout */
    .dashboard-sec { margin-bottom: 40px; }
    .sec-head { 
        display: flex; justify-content: space-between; align-items: flex-end; 
        margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); 
        padding-bottom: 10px; flex-wrap: wrap; gap: 15px;
    }
    .sec-title { font-size: 24px; font-weight: 700; margin: 0; color: #fff; display:flex; align-items:center; gap:8px; }
    .sec-title::before { content: ""; display: block; width: 4px; height: 22px; background: var(--accent); border-radius: 2px; }
    .sec-links { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
    .sec-link { 
        font-size: 14px; color: #9ca3af; text-decoration: none; font-weight: 500; transition: 0.2s; 
    }
    .sec-link:hover { color: var(--accent); }
    .sec-link.more-btn { color: var(--accent); background: rgba(0, 181, 29, 0.1); padding: 4px 10px; border-radius: 6px; font-size: 12px; }
    .sec-link.more-btn:hover { background: var(--accent); color: #fff; }
  </style>
</head>
<body>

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

    <div style="display:flex; gap:10px; align-items:center;">
      
      <form class="header-search" action="/search.php" method="get">
        <input name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="<?= ['zh'=>'搜索...', 'en'=>'Search...', 'ms'=>'Cari...'][$current_lang] ?>" />
        <button>🔍</button>
      </form>
      
      <a href="/search.php" class="mobile-search-btn">🔍</a>

      <div class="dropdown">
          <button class="dropdown-btn"><?= ['zh'=>'分类', 'en'=>'Categories', 'ms'=>'Kategori'][$current_lang] ?> ▼</button>
          <div class="dropdown-menu">
            <?php 
              // Massive Translation Dictionary for ALL API Categories (Nothing hidden)
              $tr_cat_menu = [
                  // Main Parents
                  '电影' => ['zh'=>'电影', 'en'=>'Movies', 'ms'=>'Filem'],
                  '连续剧' => ['zh'=>'连续剧', 'en'=>'TV Shows', 'ms'=>'Siri TV'],
                  '电视剧' => ['zh'=>'电视剧', 'en'=>'TV Shows', 'ms'=>'Drama TV'],
                  '综艺' => ['zh'=>'综艺', 'en'=>'Variety', 'ms'=>'Rancangan'],
                  '动漫' => ['zh'=>'动漫', 'en'=>'Anime', 'ms'=>'Anime'],
                  
                  // Movies
                  '动作片' => ['zh'=>'动作片', 'en'=>'Action', 'ms'=>'Aksi'],
                  '喜剧片' => ['zh'=>'喜剧片', 'en'=>'Comedy', 'ms'=>'Komedi'],
                  '爱情片' => ['zh'=>'爱情片', 'en'=>'Romance', 'ms'=>'Romantik'],
                  '科幻片' => ['zh'=>'科幻片', 'en'=>'Sci-Fi', 'ms'=>'Sains Fiksyen'],
                  '恐怖片' => ['zh'=>'恐怖片', 'en'=>'Horror', 'ms'=>'Seram'],
                  '剧情片' => ['zh'=>'剧情片', 'en'=>'Drama', 'ms'=>'Drama'],
                  '战争片' => ['zh'=>'战争片', 'en'=>'War', 'ms'=>'Perang'],
                  '纪录片' => ['zh'=>'纪录片', 'en'=>'Documentary', 'ms'=>'Dokumentari'],
                  '动画片' => ['zh'=>'动画片', 'en'=>'Animation', 'ms'=>'Animasi'],
                  '邵氏电影' => ['zh'=>'邵氏电影', 'en'=>'Shaw Bros', 'ms'=>'Shaw Bros'],
                  'Netflix电影' => ['zh'=>'Netflix电影', 'en'=>'Netflix', 'ms'=>'Netflix'],
                  '4K电影' => ['zh'=>'4K电影', 'en'=>'4K Movies', 'ms'=>'Filem 4K'],
                  '4K Movies' => ['zh'=>'4K Movies', 'en'=>'4K Movies', 'ms'=>'Filem 4K'],
                  '预告片' => ['zh'=>'预告片', 'en'=>'Trailer', 'ms'=>'Treler'],
                  'Trailer' => ['zh'=>'Trailer', 'en'=>'Trailer', 'ms'=>'Treler'],
                  '影视解说' => ['zh'=>'影视解说', 'en'=>'Recap', 'ms'=>'Ringkasan'],
                  'Recap' => ['zh'=>'Recap', 'en'=>'Recap', 'ms'=>'Ringkasan'],
                  
                  // TV Shows
                  '国产剧' => ['zh'=>'国产剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
                  '陆剧' => ['zh'=>'陆剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
                  '内地剧' => ['zh'=>'内地剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
                  '大陆剧' => ['zh'=>'大陆剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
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
                  
                  // Shorts & Sub-Genres
                  '短剧' => ['zh'=>'短剧', 'en'=>'Short Drama', 'ms'=>'Drama Pendek'],
                  'Short Drama' => ['zh'=>'Short Drama', 'en'=>'Short Drama', 'ms'=>'Drama Pendek'],
                  '反转' => ['zh'=>'反转', 'en'=>'Plot Twist', 'ms'=>'Plot Twist'],
                  '爽剧' => ['zh'=>'爽剧', 'en'=>'Satisfying', 'ms'=>'Drama Memuaskan'],
                  'Netflix自制剧' => ['zh'=>'Netflix自制剧', 'en'=>'Netflix Original', 'ms'=>'Netflix Asli'],
                  '擦边短剧' => ['zh'=>'擦边短剧', 'en'=>'Racy Shorts', 'ms'=>'Shorts Sensasi'],
                  '女频恋爱' => ['zh'=>'女频恋爱', 'en'=>'Romance (Female)', 'ms'=>'Romantik (Wanita)'],
                  '反转爽剧' => ['zh'=>'反转爽剧', 'en'=>'Twist & Satisfying', 'ms'=>'Plot Twist Memuaskan'],
                  '古装仙侠' => ['zh'=>'古装仙侠', 'en'=>'Historical/Wuxia', 'ms'=>'Sejarah/Wuxia'],
                  '年代穿越' => ['zh'=>'年代穿越', 'en'=>'Time Travel', 'ms'=>'Perjalanan Masa'],
                  '脑洞悬疑' => ['zh'=>'脑洞悬疑', 'en'=>'Mystery/Sci-Fi', 'ms'=>'Misteri/Sains Fiksyen'],
                  '现代都市' => ['zh'=>'现代都市', 'en'=>'Modern Urban', 'ms'=>'Bandar Moden'],
                  
                  // Variety
                  '大陆综艺' => ['zh'=>'大陆综艺', 'en'=>'CN-Variety', 'ms'=>'Variasi CN'],
                  '内地综艺' => ['zh'=>'内地综艺', 'en'=>'CN-Variety', 'ms'=>'Variasi CN'],
                  '国产综艺' => ['zh'=>'国产综艺', 'en'=>'CN-Variety', 'ms'=>'Variasi CN'],
                  '日韩综艺' => ['zh'=>'日韩综艺', 'en'=>'KR/JP-Variety', 'ms'=>'Variasi KR/JP'],
                  '韩国综艺' => ['zh'=>'韩国综艺', 'en'=>'KR-Variety', 'ms'=>'Variasi KR'],
                  '港台综艺' => ['zh'=>'港台综艺', 'en'=>'TW/HK-Variety', 'ms'=>'Variasi TW/HK'],
                  '台湾综艺' => ['zh'=>'台湾综艺', 'en'=>'TW-Variety', 'ms'=>'Variasi TW'],
                  '欧美综艺' => ['zh'=>'欧美综艺', 'en'=>'Western-Variety', 'ms'=>'Variasi Barat'],
                  
                  // Anime
                  '国产动漫' => ['zh'=>'国产动漫', 'en'=>'CN-Anime', 'ms'=>'Anime CN'],
                  '大陆动漫' => ['zh'=>'大陆动漫', 'en'=>'CN-Anime', 'ms'=>'Anime CN'],
                  '日韩动漫' => ['zh'=>'日韩动漫', 'en'=>'JP/KR-Anime', 'ms'=>'Anime JP/KR'],
                  '日本动漫' => ['zh'=>'日本动漫', 'en'=>'JP-Anime', 'ms'=>'Anime JP'],
                  '欧美动漫' => ['zh'=>'欧美动漫', 'en'=>'Western-Anime', 'ms'=>'Anime Barat'],
                  '港台动漫' => ['zh'=>'港台动漫', 'en'=>'TW/HK-Anime', 'ms'=>'Anime TW/HK'],
                  '海外动漫' => ['zh'=>'海外动漫', 'en'=>'Overseas-Anime', 'ms'=>'Anime Luar Negara'],
                  '有声动漫' => ['zh'=>'有声动漫', 'en'=>'Audio Anime', 'ms'=>'Anime Audio'],
                  'Audio Anime' => ['zh'=>'Audio Anime', 'en'=>'Audio Anime', 'ms'=>'Anime Audio'],
                  
                  // Sports & Live Events
                  '演唱会' => ['zh'=>'演唱会', 'en'=>'Concert', 'ms'=>'Konsert'],
                  '体育赛事' => ['zh'=>'体育赛事', 'en'=>'Sports', 'ms'=>'Sukan'],
                  '篮球' => ['zh'=>'篮球', 'en'=>'Basketball', 'ms'=>'Bola Keranjang'],
                  '足球' => ['zh'=>'足球', 'en'=>'Football', 'ms'=>'Bola Sepak'],
                  '斯诺克' => ['zh'=>'斯诺克', 'en'=>'Snooker', 'ms'=>'Snuker'],
                  
                  // Mature/18+ (Ethics)
                  '伦理' => ['zh'=>'伦理', 'en'=>'R18/Mature', 'ms'=>'Dewasa/18+'],
                  '港台三级' => ['zh'=>'港台三级', 'en'=>'HK/TW R18', 'ms'=>'R18 HK/TW'],
                  '韩国伦理' => ['zh'=>'韩国伦理', 'en'=>'KR R18', 'ms'=>'R18 KR'],
                  '西方伦理' => ['zh'=>'西方伦理', 'en'=>'Western R18', 'ms'=>'R18 Barat'],
                  '日本伦理' => ['zh'=>'日本伦理', 'en'=>'JP R18', 'ms'=>'R18 JP'],
                  '两性课堂' => ['zh'=>'两性课堂', 'en'=>'Sex Education', 'ms'=>'Pendidikan Seks'],
                  '写真热舞' => ['zh'=>'写真热舞', 'en'=>'Gravure/Dance', 'ms'=>'Tarian Seksi'],
                  '福利' => ['zh'=>'福利', 'en'=>'Bonus/18+', 'ms'=>'Bonus/18+'],
              ];

              if(!empty($cats)) foreach ($cats as $c): 
                $raw_name = trim((string)($c['name'] ?? ''));
                $display_name = isset($tr_cat_menu[$raw_name]) ? $tr_cat_menu[$raw_name][$current_lang] : $raw_name;
            ?>
              <a class="dropdown-item" href="/category.php?type=<?= urlencode($c['id']) ?>"><?= htmlspecialchars($display_name) ?></a>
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

  <?php if (!empty($items_movie)): $base_id = $nav_movie[0]['id']; ?>
  <div class="dashboard-sec">
    <div class="sec-head">
      <h2 class="sec-title"><?= $tr_sec['movie'][$current_lang] ?></h2>
      <div class="sec-links">
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['动作'], $base_id) ?>" class="sec-link"><?= $tr_ql['action'][$current_lang] ?></a>
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['喜剧'], $base_id) ?>" class="sec-link"><?= $tr_ql['comedy'][$current_lang] ?></a>
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['科幻'], $base_id) ?>" class="sec-link"><?= $tr_ql['scifi'][$current_lang] ?></a>
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['恐怖'], $base_id) ?>" class="sec-link"><?= $tr_ql['horror'][$current_lang] ?></a>
        <a href="/category.php?type=<?= $base_id ?>" class="sec-link more-btn"><?= $tr_sec['more'][$current_lang] ?></a>
      </div>
    </div>
    <div class="grid">
      <?php foreach($items_movie as $it): $srcName = SourceManager::nameByKey((string)($it['sourceKey'] ?? '')); ?>
        <a class="card" href="/detail.php?source=<?=urlencode($it['sourceKey'])?>&id=<?=urlencode($it['id'])?>">
          <div class="poster-wrapper"><img class="poster" src="<?=h($it['poster'])?>" alt=""></div> 
          <div class="t"><?=h($it['title'])?></div>
          <div class="src"><?=h($srcName)?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($items_tv)): $base_id = $nav_tv[0]['id']; ?>
  <div class="dashboard-sec">
    <div class="sec-head">
      <h2 class="sec-title"><?= $tr_sec['tv'][$current_lang] ?></h2>
      <div class="sec-links">
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['陆剧', '国产'], $base_id) ?>" class="sec-link"><?= $tr_ql['cn'][$current_lang] ?></a>
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['韩剧', '韩国'], $base_id) ?>" class="sec-link"><?= $tr_ql['kr'][$current_lang] ?></a>
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['美剧', '欧美'], $base_id) ?>" class="sec-link"><?= $tr_ql['us'][$current_lang] ?></a>
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['台剧', '台湾'], $base_id) ?>" class="sec-link"><?= $tr_ql['tw'][$current_lang] ?></a>
        <a href="/category.php?type=<?= $base_id ?>" class="sec-link more-btn"><?= $tr_sec['more'][$current_lang] ?></a>
      </div>
    </div>
    <div class="grid">
      <?php foreach($items_tv as $it): $srcName = SourceManager::nameByKey((string)($it['sourceKey'] ?? '')); ?>
        <a class="card" href="/detail.php?source=<?=urlencode($it['sourceKey'])?>&id=<?=urlencode($it['id'])?>">
          <div class="poster-wrapper"><img class="poster" src="<?=h($it['poster'])?>" alt=""></div> 
          <div class="t"><?=h($it['title'])?></div>
          <div class="src"><?=h($srcName)?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($items_variety)): $base_id = $nav_variety[0]['id']; ?>
  <div class="dashboard-sec">
    <div class="sec-head">
      <h2 class="sec-title"><?= $tr_sec['variety'][$current_lang] ?></h2>
      <div class="sec-links">
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['大陆', '内地'], $base_id) ?>" class="sec-link"><?= $tr_ql['cn_var'][$current_lang] ?></a>
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['日韩', '韩国'], $base_id) ?>" class="sec-link"><?= $tr_ql['kr_var'][$current_lang] ?></a>
        <a href="/category.php?type=<?= $base_id ?>" class="sec-link more-btn"><?= $tr_sec['more'][$current_lang] ?></a>
      </div>
    </div>
    <div class="grid">
      <?php foreach($items_variety as $it): $srcName = SourceManager::nameByKey((string)($it['sourceKey'] ?? '')); ?>
        <a class="card" href="/detail.php?source=<?=urlencode($it['sourceKey'])?>&id=<?=urlencode($it['id'])?>">
          <div class="poster-wrapper"><img class="poster" src="<?=h($it['poster'])?>" alt=""></div> 
          <div class="t"><?=h($it['title'])?></div>
          <div class="src"><?=h($srcName)?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($items_anime)): $base_id = $nav_anime[0]['id']; ?>
  <div class="dashboard-sec">
    <div class="sec-head">
      <h2 class="sec-title"><?= $tr_sec['anime'][$current_lang] ?></h2>
      <div class="sec-links">
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['日本', '日韩'], $base_id) ?>" class="sec-link"><?= $tr_ql['jp_ani'][$current_lang] ?></a>
        <a href="/category.php?type=<?= getQuickLinkId($cats, ['国产', '大陆'], $base_id) ?>" class="sec-link"><?= $tr_ql['cn_ani'][$current_lang] ?></a>
        <a href="/category.php?type=<?= $base_id ?>" class="sec-link more-btn"><?= $tr_sec['more'][$current_lang] ?></a>
      </div>
    </div>
    <div class="grid">
      <?php foreach($items_anime as $it): $srcName = SourceManager::nameByKey((string)($it['sourceKey'] ?? '')); ?>
        <a class="card" href="/detail.php?source=<?=urlencode($it['sourceKey'])?>&id=<?=urlencode($it['id'])?>">
          <div class="poster-wrapper"><img class="poster" src="<?=h($it['poster'])?>" alt=""></div> 
          <div class="t"><?=h($it['title'])?></div>
          <div class="src"><?=h($srcName)?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

</div> 
</body>
</html>