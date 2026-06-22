<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once APP_ROOT . '/app/Services/SourceManager.php';
require_once APP_ROOT . '/app/Services/RouterService.php';

$source = (string)($_GET['source'] ?? '');
$id = (string)($_GET['id'] ?? '');
if ($source === '' || $id === '') die("Missing source or id");

$providers = SourceManager::enabledProviders();
$p = null;
$activeProvider = null;

foreach ($providers as $pp) {
  if ($pp->key() === $source) { 
    $p = $pp; 
    $activeProvider = $pp;
    break; 
  }
}
if (!$p) die("Provider not found: " . h($source));

$cats = [];
if ($activeProvider && method_exists($activeProvider, 'classes')) {
  $tmp = $activeProvider->classes();
  if (is_array($tmp) && count($tmp) > 0) $cats = $tmp;
}

// ✅ ULTRA-SMART AUTO-GROUPING 
$nav_movie = []; $nav_tv = []; $nav_variety = []; $nav_anime = [];
$empty_parents = ['电影', '电视剧', '连续剧', '综艺', '动漫'];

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

$sourceName = SourceManager::nameByKey($source);
$d = $p->detail($id);

// ✅ Cookie Language & Translation Setup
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
  <title><?=h($d['title'] ?? 'Detail')?> - VOD Demo</title>
  <style>
    .detail-wrap { display: flex; gap: 30px; margin-bottom: 40px; margin-top: 20px; }
    .detail-poster { width: 240px; flex-shrink: 0; }
    .detail-poster img { width: 100%; border-radius: var(--radius-lg); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
    .detail-info { flex: 1; }
    .detail-title { font-size: 28px; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .detail-meta { color: var(--text-muted); font-size: 14px; margin-bottom: 20px; line-height: 1.8; }
    .detail-meta span { color: #fff; }
    .detail-desc { color: var(--text-muted); font-size: 14px; line-height: 1.6; background: var(--panel-bg); padding: 15px; border-radius: var(--radius-lg); border: 1px solid var(--border); margin-bottom: 20px;}
    .ep-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); gap: 10px; margin-top: 15px; }
    .ep-btn { display: inline-flex; justify-content: center; align-items: center; padding: 10px 12px; background: var(--panel-bg); border: 1px solid var(--border); border-radius: var(--radius-sm); color: var(--text-main); text-decoration: none; font-size: 14px; transition: all 0.2s; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500;}
    .ep-btn:hover { border-color: var(--accent); color: var(--accent); background: rgba(0, 181, 29, 0.05); }
    @media (max-width: 768px) {
      .detail-wrap { flex-direction: column; align-items: center; text-align: center; }
      .detail-poster { width: 180px; }
      .detail-title { justify-content: center; font-size: 22px; }
      .ep-grid { grid-template-columns: repeat(auto-fill, minmax(75px, 1fr)); }
      .ep-btn { padding: 8px; font-size: 13px; }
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
        <input name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="搜索 / Search..." />
        <button>🔍</button>
      </form>
      
      <a href="/search.php" class="mobile-search-btn">🔍</a>
      
      <div class="dropdown">
          <button class="dropdown-btn"><?= ['zh'=>'分类', 'en'=>'Categories', 'ms'=>'Kategori'][$current_lang] ?> ▼</button>
          <div class="dropdown-menu">
            <?php 
              // ✅ Dynamic API Category Translator for the Dropdown
              $tr_cat_menu = [
                  '电影' => ['zh'=>'电影', 'en'=>'Movies', 'ms'=>'Filem'],
                  '连续剧' => ['zh'=>'连续剧', 'en'=>'TV Shows', 'ms'=>'Siri TV'],
                  '电视剧' => ['zh'=>'电视剧', 'en'=>'TV Shows', 'ms'=>'Drama TV'],
                  '综艺' => ['zh'=>'综艺', 'en'=>'Variety', 'ms'=>'Rancangan'],
                  '动漫' => ['zh'=>'动漫', 'en'=>'Anime', 'ms'=>'Anime'],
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
                  '国产剧' => ['zh'=>'国产剧', 'en'=>'C-Drama', 'ms'=>'Drama Cina'],
                  '韩国剧' => ['zh'=>'韩国剧', 'en'=>'K-Drama', 'ms'=>'Drama Korea'],
                  '韩剧' => ['zh'=>'韩剧', 'en'=>'K-Drama', 'ms'=>'Drama Korea'],
                  '欧美剧' => ['zh'=>'欧美剧', 'en'=>'Western', 'ms'=>'Barat'],
                  '香港剧' => ['zh'=>'香港剧', 'en'=>'HK-Drama', 'ms'=>'Drama HK'],
                  '台湾剧' => ['zh'=>'台湾剧', 'en'=>'TW-Drama', 'ms'=>'Drama Taiwan'],
                  '日本剧' => ['zh'=>'日本剧', 'en'=>'J-Drama', 'ms'=>'Drama Jepun'],
                  '海外剧' => ['zh'=>'海外剧', 'en'=>'Overseas', 'ms'=>'Luar Negara'],
                  '泰剧'   => ['zh'=>'泰剧', 'en'=>'Thai-Drama', 'ms'=>'Drama Thai']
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
  <div class="detail-wrap">
    <div class="detail-poster">
      <?php if (!empty($d['poster'])): ?>
        <img src="<?=h($d['poster'])?>" alt="Poster">
      <?php else: ?>
        <div style="width:100%; aspect-ratio:2/3; background:#333; border-radius:12px;"></div>
      <?php endif; ?>
    </div>

    <div class="detail-info">
      <h1 class="detail-title">
        <?=h($d['title'] ?? '')?>
        <?php if (!empty($d['douban_id'])): ?>
          <a href="https://movie.douban.com/subject/<?=urlencode($d['douban_id'])?>/" target="_blank" style="display:inline-flex; align-items:center; text-decoration:none; font-size:12px; background:#00B51D; color:#fff; padding:4px 10px; border-radius:6px; font-weight:bold;">
            豆瓣 <?=h($d['douban_id'])?>
          </a>
        <?php endif; ?>
      </h1>

      <div class="detail-meta">
        <div><strong><?= ['zh'=>'来源', 'en'=>'Source', 'ms'=>'Sumber'][$current_lang] ?>:</strong> <span><?=h($sourceName)?></span></div>
        <?php if(!empty($d['year'])): ?><div><strong><?= ['zh'=>'年份', 'en'=>'Year', 'ms'=>'Tahun'][$current_lang] ?>:</strong> <span><?=h($d['year'])?></span></div><?php endif; ?>
        <?php if(!empty($d['area'])): ?><div><strong><?= ['zh'=>'地区', 'en'=>'Area', 'ms'=>'Kawasan'][$current_lang] ?>:</strong> <span><?=h($d['area'])?></span></div><?php endif; ?>
        <?php if(!empty($d['class'])): ?><div><strong><?= ['zh'=>'类型', 'en'=>'Genre', 'ms'=>'Genre'][$current_lang] ?>:</strong> <span><?=h($d['class'])?></span></div><?php endif; ?>
        <?php if(!empty($d['actor'])): ?><div><strong><?= ['zh'=>'主演', 'en'=>'Cast', 'ms'=>'Pelakon'][$current_lang] ?>:</strong> <span><?=h($d['actor'])?></span></div><?php endif; ?>
        <?php if(!empty($d['director'])): ?><div><strong><?= ['zh'=>'导演', 'en'=>'Director', 'ms'=>'Pengarah'][$current_lang] ?>:</strong> <span><?=h($d['director'])?></span></div><?php endif; ?>
      </div>

      <?php if(!empty($d['des'])): ?>
        <div class="detail-desc">
          <strong><?= ['zh'=>'简介', 'en'=>'Synopsis', 'ms'=>'Sinopsis'][$current_lang] ?>:</strong><br>
          <?= nl2br(h($d['des'])) ?>
        </div>
      <?php endif; ?>
      
      <?php if (!empty($d['episodes'])): ?>
         <?php $firstEp = $d['episodes'][0]['ep'] ?? ''; ?>
         <a href="/play.php?source=<?=urlencode($source)?>&id=<?=urlencode($id)?>&ep=<?=urlencode($firstEp)?>" 
            style="display:inline-block; background:var(--accent); color:#fff; padding:12px 24px; border-radius:8px; text-decoration:none; font-weight:bold; font-size:16px; box-shadow: 0 4px 15px rgba(0, 181, 29, 0.4); transition: 0.2s;">
            <?= ['zh'=>'▶ 立即播放', 'en'=>'▶ Play Now', 'ms'=>'▶ Main Sekarang'][$current_lang] ?>
         </a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($d['episodes'])): ?>
    <h3 class="h2" style="border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
      <?= ['zh'=>'播放列表', 'en'=>'Episodes', 'ms'=>'Episod'][$current_lang] ?>
    </h3>
    <div class="ep-grid">
      <?php foreach ($d['episodes'] as $ep): ?>
        <a class="ep-btn" href="/play.php?source=<?=urlencode($source)?>&id=<?=urlencode($id)?>&ep=<?=urlencode($ep['ep'])?>">
          <?=h($ep['name'] ?? 'Play')?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>
</body>
</html>