<?php
require_once __DIR__ . '/app/bootstrap.php';
require_once APP_ROOT . '/app/Services/ProviderRegistry.php';
require_once APP_ROOT . '/app/Services/SourceManager.php';

$source = (string)($_GET['source'] ?? '');
$id = (string)($_GET['id'] ?? '');
$current_ep = (string)($_GET['ep'] ?? '1');
if ($source === '' || $id === '' || $current_ep === '') die("Missing play parameters");

$p = ProviderRegistry::byKey($source);
if (!$p) die("Provider not found: " . h($source));

$play = $p->play($id, $current_ep);
$stream = $play['url'] ?? '';
if (!$stream) die("No stream URL returned");

$d = $p->detail($id);
$title = $d['title'] ?? 'Playing';
$sourceName = function_exists('SourceManager::nameByKey') ? SourceManager::nameByKey($source) : $source;

$cats = [];
if (method_exists($p, 'classes')) {
  $tmp = $p->classes();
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

// ✅ Ads config
$ads = function_exists('getAds') ? (getAds() ?? []) : [];
$popup = $ads['player_popup'] ?? null;
$delay = (int)($popup['delay_seconds'] ?? 0);

$preroll = $ads['player_preroll'] ?? null;
$prVideo = $preroll['video'] ?? '';
$prLink  = $preroll['link'] ?? '#';
$skipAfter = (int)($preroll['skip_after_seconds'] ?? 5);
$maxSeconds = (int)($preroll['max_seconds'] ?? 15);
$muted = !empty($preroll['muted']);
$cooldownMinutes = (int)($preroll['cooldown_minutes'] ?? 15);
$cooldownMs = max(0, $cooldownMinutes) * 60 * 1000;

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
  <title><?= t('playing') ?? 'Play' ?>: <?=h($title)?></title>
  <style>
    .player-wrapper { position: relative; width: 100%; padding-top: 56.25%; background: #000; border-radius: var(--radius-lg); overflow: hidden; margin-bottom: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.6); border: 1px solid var(--border); }
    .ep-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 10px; margin-top: 15px; }
    .ep-btn { display: inline-flex; justify-content: center; align-items: center; padding: 8px 12px; background: var(--panel-bg); border: 1px solid var(--border); border-radius: var(--radius-sm); color: var(--text-main); text-decoration: none; font-size: 14px; transition: all 0.2s; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ep-btn:hover { border-color: var(--accent); color: var(--accent); }
    .ep-btn.active { background: var(--accent); color: #fff; border-color: var(--accent); font-weight: bold; }
    @media (max-width: 768px) {
      .ep-grid { grid-template-columns: repeat(auto-fill, minmax(70px, 1fr)); gap: 8px; }
      .ep-btn { font-size: 12px; padding: 6px 8px; }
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

<div class="container" style="max-width: 1000px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 15px;">
        <h2 class="h2" style="margin-bottom: 0;">
          <?=h($title)?> <span style="color:var(--text-muted); font-size:16px; font-weight:normal; margin-left:10px;">(<?=h($current_ep)?>)</span>
        </h2>
        <div class="pill"><?= ['zh'=>'来源', 'en'=>'Source', 'ms'=>'Sumber'][$current_lang] ?>: <?=h($sourceName)?></div>
    </div>

    <div class="player-wrapper">
      <video id="v" controls playsinline style="width:100%; height:100%; position:absolute; top:0; left:0;"></video>
    </div>

    <?php if (!empty($d['episodes'])): ?>
      <h3 class="h2" style="margin-top: 30px; font-size: 18px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
         <?= ['zh'=>'播放列表', 'en'=>'Episodes', 'ms'=>'Episod'][$current_lang] ?>
      </h3>
      <div class="ep-grid">
        <?php foreach ($d['episodes'] as $ep): ?>
          <?php $isActive = ((string)$ep['ep'] === $current_ep); ?>
          <a class="ep-btn <?= $isActive ? 'active' : '' ?>" 
             href="/play.php?source=<?=urlencode($source)?>&id=<?=urlencode($id)?>&ep=<?=urlencode($ep['ep'])?>">
            <?=h($ep['name'] ?? $ep['ep'] ?? 'Play')?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
<script>
const video = document.getElementById('v');
const src = <?=json_encode($stream)?>;
if (Hls.isSupported()) {
  const hls = new Hls();
  hls.loadSource(src);
  hls.attachMedia(video);
} else {
  video.src = src;
}
</script>

<?php if (!empty($popup) && !empty($popup['image'])): ?>
  <div id="popupAd" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);justify-content:center;align-items:center;z-index:99999;padding:18px;">
    <div style="position:relative;max-width:720px;width:100%;">
      <a href="<?=h($popup['link'] ?? '#')?>" target="_blank" rel="nofollow noopener">
        <img src="<?=h($popup['image'])?>" alt="Advertisement" style="width:100%;border-radius:14px;display:block;max-height:80vh;object-fit:contain;">
      </a>
      <button id="closeAd" style="position:absolute;top:-15px;right:-15px;width:40px;height:40px;border:0;background:#ff3b30;color:#fff;border-radius:999px;cursor:pointer;font-size:20px;">✕</button>
    </div>
  </div>
  <script>
  (function () {
    var ad = document.getElementById('popupAd');
    var closeBtn = document.getElementById('closeAd');
    if (!ad || !closeBtn) return;
    var KEY = 'vod_popup_last_shown';
    var COOLDOWN_MS = 5 * 60 * 1000; 
    var now = Date.now();
    var last = parseInt(localStorage.getItem(KEY) || '0', 10);
    function closeAd() { ad.style.display = 'none'; }
    closeBtn.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); closeAd(); });
    ad.addEventListener('click', function (e) { if (e.target === ad) closeAd(); });
    if (last && (now - last) < COOLDOWN_MS) return;
    setTimeout(function () { ad.style.display = 'flex'; localStorage.setItem(KEY, String(Date.now())); }, <?= max(0, $delay) * 1000 ?>);
  })();
  </script>
<?php endif; ?>

<?php if (!empty($prVideo)): ?>
  <div id="prerollWrap" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.95);z-index:100000;justify-content:center;align-items:center;padding:16px;">
    <div style="width:min(960px, 100%);">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
        <div style="color:#fff;font-weight:600;">Advertisement</div>
        <button id="prerollSkip" disabled style="padding:8px 12px;border:0;border-radius:10px;cursor:pointer;background:#333;color:#fff;">Skip in <?= $skipAfter ?></button>
      </div>
      <a href="<?=h($prLink)?>" target="_blank" rel="nofollow noopener" style="display:block;">
        <video id="prerollVideo" playsinline style="width:100%;border-radius:14px;background:#000;" <?= $muted ? 'muted' : '' ?>></video>
      </a>
    </div>
  </div>
  <script>
  (function () {
    var mainVideo = document.getElementById('v');
    var wrap = document.getElementById('prerollWrap');
    var pv = document.getElementById('prerollVideo');
    var skipBtn = document.getElementById('prerollSkip');
    if (!mainVideo || !wrap || !pv || !skipBtn) return;
    var KEY = 'vod_preroll_last_shown';
    var now = Date.now();
    var last = parseInt(localStorage.getItem(KEY) || '0', 10);
    var COOLDOWN = <?= (int)$cooldownMs ?>;
    function startMain() { wrap.style.display = 'none'; try { pv.pause(); } catch(e) {} try { mainVideo.play(); } catch(e) {} }
    if (last && COOLDOWN > 0 && (now - last) < COOLDOWN) { startMain(); return; }
    try { mainVideo.pause(); } catch(e) {}
    wrap.style.display = 'flex';
    pv.src = <?= json_encode($prVideo) ?>;
    pv.currentTime = 0;
    pv.play().catch(function(){});
    localStorage.setItem(KEY, String(Date.now()));
    var remain = <?= (int)$skipAfter ?>;
    function tick() { if (remain <= 0) { skipBtn.disabled = false; skipBtn.textContent = 'Skip Ad'; skipBtn.style.background = '#00B51D'; return; } skipBtn.textContent = 'Skip in ' + remain; remain--; setTimeout(tick, 1000); }
    tick();
    skipBtn.addEventListener('click', function (e) { e.preventDefault(); if (skipBtn.disabled) return; startMain(); });
    pv.addEventListener('ended', startMain);
    var MAX = <?= (int)$maxSeconds ?>;
    if (MAX > 0) { setTimeout(function(){ startMain(); }, MAX * 1000); }
  })();
  </script>
<?php endif; ?>

</body>
</html>