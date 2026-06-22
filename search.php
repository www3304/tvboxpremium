<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once APP_ROOT . '/app/Services/SourceManager.php';
require_once APP_ROOT . '/app/Services/RouterService.php';

$q = trim((string)($_GET['q'] ?? ''));
$items = [];

$bestKey = RouterService::bestProviderKey();
$providers = SourceManager::enabledProviders();

// --- Fetch Categories for the Header ---
$cats = [];
$activeProvider = null;
foreach ($providers as $pp) {
  if ($bestKey && method_exists($pp, 'key') && $pp->key() === $bestKey) { $activeProvider = $pp; break; }
}
if (!$activeProvider && $providers) $activeProvider = $providers[0];

if ($activeProvider && method_exists($activeProvider, 'classes')) {
  $tmp = $activeProvider->classes();
  if (is_array($tmp) && count($tmp) > 0) $cats = $tmp;
}

// ✅ ULTRA-SMART AUTO-GROUPING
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

// Perform the Search
if ($q !== '') {
  usort($providers, fn($a,$b)=>
    ($a->key()===$bestKey ? -1 : 0) <=> ($b->key()===$bestKey ? -1 : 0)
  );

  foreach ($providers as $p) {
    $res = $p->search($q, 1);
    $items = $res['items'] ?? [];
    if (!empty($items)) break;
  }
}

// ✅ Cookie Language Setup & General Translations
$current_lang = $_COOKIE['lang'] ?? 'zh';
$tr_nav = [
    'home'    => ['zh'=>'首页', 'en'=>'Home', 'ms'=>'Utama'],
    'movie'   => ['zh'=>'电影', 'en'=>'Movies', 'ms'=>'Filem'],
    'tv'      => ['zh'=>'电视剧', 'en'=>'TV Shows', 'ms'=>'Drama TV'],
    'variety' => ['zh'=>'综艺', 'en'=>'Variety', 'ms'=>'Rancangan'],
    'anime'   => ['zh'=>'动漫', 'en'=>'Anime', 'ms'=>'Anime'],
];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="/assets/app.css">
  <title><?= ['zh'=>'搜索', 'en'=>'Search', 'ms'=>'Carian'][$current_lang] ?><?= $q ? ': '.h($q) : '' ?> - VOD Demo</title>
  <style>
    /* Big Search Bar Styling */
    .big-search-box {
        background: var(--panel-bg); padding: 25px 20px; 
        border-radius: var(--radius-lg); border: 1px solid var(--border); 
        margin-bottom: 30px; text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    .big-search-form { display: flex; gap: 10px; max-width: 600px; margin: 0 auto; }
    .big-search-input {
        flex: 1; padding: 14px 20px; border-radius: 30px; 
        border: 1px solid #374151; background: rgba(0,0,0,0.5); 
        color: #fff; font-size: 16px; outline: none; transition: 0.2s;
    }
    .big-search-input:focus { border-color: var(--accent); background: rgba(0,0,0,0.8); }
    .big-search-btn {
        padding: 0 30px; border-radius: 30px; background: var(--accent); 
        color: #fff; border: none; font-weight: bold; font-size: 16px; 
        cursor: pointer; transition: 0.2s;
    }
    .big-search-btn:hover { background: #009916; transform: translateY(-1px); }
    
    @media (max-width: 480px) {
        .big-search-form { flex-direction: column; }
        .big-search-btn { padding: 14px; }
    }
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
              // Massive Translation Dictionary for ALL API Categories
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
                  '预告片' => ['zh'=>'预告片', 'en'=>'Trailer', 'ms'=>'Treler'],
                  '影视解说' => ['zh'=>'影视解说', 'en'=>'Recap', 'ms'=>'Ringkasan'],
                  '4K电影' => ['zh'=>'4K电影', 'en'=>'4K Movies', 'ms'=>'Filem 4K'],
                  '邵氏电影' => ['zh'=>'邵氏电影', 'en'=>'Shaw Bros', 'ms'=>'Shaw Bros'],
                  'Netflix电影' => ['zh'=>'Netflix电影', 'en'=>'Netflix', 'ms'=>'Netflix'],
                  
                  // TV Shows
                  '国产剧' => ['zh'=>'国产剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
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
                  
                  // Variety
                  '大陆综艺' => ['zh'=>'大陆综艺', 'en'=>'CN-Variety', 'ms'=>'Variasi CN'],
                  '日韩综艺' => ['zh'=>'日韩综艺', 'en'=>'KR-Variety', 'ms'=>'Variasi KR'],
                  '港台综艺' => ['zh'=>'港台综艺', 'en'=>'TW/HK-Variety', 'ms'=>'Variasi TW/HK'],
                  '欧美综艺' => ['zh'=>'欧美综艺', 'en'=>'Western-Variety', 'ms'=>'Variasi Barat'],
                  
                  // Anime
                  '国产动漫' => ['zh'=>'国产动漫', 'en'=>'CN-Anime', 'ms'=>'Anime CN'],
                  '日韩动漫' => ['zh'=>'日韩动漫', 'en'=>'JP-Anime', 'ms'=>'Anime JP'],
                  '欧美动漫' => ['zh'=>'欧美动漫', 'en'=>'Western-Anime', 'ms'=>'Anime Barat'],
                  '港台动漫' => ['zh'=>'港台动漫', 'en'=>'TW/HK-Anime', 'ms'=>'Anime TW/HK'],
                  '海外动漫' => ['zh'=>'海外动漫', 'en'=>'Overseas-Anime', 'ms'=>'Anime Luar Negara'],
              ];

              if(!empty($cats)) foreach ($cats as $c): 
                $raw_name = trim((string)($c['name'] ?? ''));
                // Fetch translation, fallback to original API name if missing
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

<div class="container">

  <div class="big-search-box">
      <h2 style="margin-top:0; margin-bottom:20px; font-size:22px;">
          <?= ['zh'=>'寻找你想看的影视', 'en'=>'Find your favorite shows', 'ms'=>'Cari rancangan kegemaran anda'][$current_lang] ?>
      </h2>
      <form action="/search.php" method="get" class="big-search-form">
          <input type="text" name="q" value="<?=h($q)?>" class="big-search-input" autofocus 
                 placeholder="<?= ['zh'=>'输入电影、电视剧或动漫名称...', 'en'=>'Enter movie, TV show, or anime...', 'ms'=>'Masukkan filem, drama, atau anime...'][$current_lang] ?>">
          <button type="submit" class="big-search-btn"><?= ['zh'=>'搜索', 'en'=>'Search', 'ms'=>'Cari'][$current_lang] ?></button>
      </form>
  </div>

  <?php if ($q !== ''): ?>
      <div style="display:flex; justify-content:space-between; align-items:flex-end; border-bottom:1px solid rgba(255,255,255,0.05); padding-bottom:15px; margin-bottom:20px;">
          <h2 class="h2" style="margin:0;">
              <?= ['zh'=>'搜索结果', 'en'=>'Results for', 'ms'=>'Hasil Carian'][$current_lang] ?>: <span style="color:var(--accent);">"<?=h($q)?>"</span>
          </h2>
          <div class="pill"><?= ['zh'=>'来源', 'en'=>'Source', 'ms'=>'Sumber'][$current_lang] ?>: <?=h($bestKey ?: '-')?></div>
      </div>
  <?php endif; ?>

  <div class="grid">
    <?php if (empty($items) && $q !== ''): ?>
      <div style="padding:40px; text-align:center; color:var(--text-muted); width:100%; grid-column: 1 / -1; background: var(--panel-bg); border-radius: var(--radius-lg);">
        <?= ['zh'=>'未找到关于', 'en'=>'No results found for', 'ms'=>'Tiada hasil untuk'][$current_lang] ?> "<?=h($q)?>". <br>
        <?= ['zh'=>'请尝试使用不同的关键词。', 'en'=>'Please try different keywords.', 'ms'=>'Sila cuba kata kunci lain.'][$current_lang] ?>
      </div>
    <?php endif; ?>

    <?php foreach($items as $it): ?>
      <?php $srcName = SourceManager::nameByKey((string)($it['sourceKey'] ?? '')); ?>
      <a class="card" href="/detail.php?source=<?=urlencode($it['sourceKey'])?>&id=<?=urlencode($it['id'])?>">
        <div class="poster-wrapper">
          <img class="poster" src="<?=h($it['poster'])?>" alt="">
        </div>
        <div class="t"><?=h($it['title'])?></div>
        <div class="src"><?=h($srcName)?></div>
      </a>
    <?php endforeach; ?>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropdowns = document.querySelectorAll('.dropdown');
    dropdowns.forEach(drop => {
        const btn = drop.querySelector('.dropdown-btn');
        const menu = drop.querySelector('.dropdown-menu');
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = menu.classList.contains('show');
            document.querySelectorAll('.dropdown-menu').forEach(m => m.classList.remove('show'));
            if (!isOpen) menu.classList.add('show');
        });
    });
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-menu').forEach(m => m.classList.remove('show'));
        }
    });
});
</script>

</body>
</html>