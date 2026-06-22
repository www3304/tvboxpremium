<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kuala_Lumpur');

define('APP_ROOT', dirname(__DIR__));
define('STORAGE_DIR', APP_ROOT . '/storage');
define('CACHE_DIR', STORAGE_DIR . '/cache');

if (!is_dir(CACHE_DIR)) {
  @mkdir(CACHE_DIR, 0775, true);
}

function json_read(string $path, $default = []) {
  if (!file_exists($path)) return $default;
  $raw = file_get_contents($path);
  $data = json_decode($raw, true);
  return is_array($data) ? $data : $default;
}

function json_write(string $path, $data): void {
  $tmp = $path . '.tmp';
  file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
  rename($tmp, $path);
}

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function getAds() {
    $file = __DIR__ . '/../storage/ads.json';
    if (!file_exists($file)) return [];
    return json_decode(file_get_contents($file), true);
}

// --- 多语言 (Multi-language) 设置 ---
$allowed_langs = ['zh', 'en', 'ms'];
$current_lang = $_COOKIE['lang'] ?? 'zh';

if (isset($_GET['lang']) && in_array($_GET['lang'], $allowed_langs)) {
    $current_lang = $_GET['lang'];
    setcookie('lang', $current_lang, time() + 86400 * 30, '/');
}

$lang_dict = [
    'zh' => [
        // 基础 UI
        'home' => '首页', 'search' => '搜索', 'categories' => '分类', 'source_management' => '源管理',
        'search_placeholder' => '搜索影片 / 剧集...', 'search_btn' => '搜索', 'hot' => '热门',
        // 分类词汇 (原样保留中文)
        '首页' => '首页', '搜索' => '搜索', '分类' => '分类', '电影' => '电影', '电视剧' => '电视剧', '综艺' => '综艺', '动漫' => '动漫',
        '动作片' => '动作片', '喜剧片' => '喜剧片', '爱情片' => '爱情片', '科幻片' => '科幻片', '恐怖片' => '恐怖片', '剧情片' => '剧情片',
        '战争片' => '战争片', '国产剧' => '国产剧', '欧美剧' => '欧美剧', '韩国剧' => '韩国剧', '日本剧' => '日本剧', '港台剧' => '港台剧',
        '台湾剧' => '台湾剧', '泰国剧' => '泰国剧', '纪录片' => '纪录片', '海外剧' => '海外剧', '大陆综艺' => '大陆综艺', '日韩综艺' => '日韩综艺',
        '港台综艺' => '港台综艺', '欧美综艺' => '欧美综艺', '国产动漫' => '国产动漫', '日韩动漫' => '日韩动漫', '欧美动漫' => '欧美动漫',
        '动画片' => '动画片', '港台动漫' => '港台动漫', '海外动漫' => '海外动漫', '演唱会' => '演唱会', '体育赛事' => '体育赛事', '篮球' => '篮球',
        '足球' => '足球', '预告片' => '预告片', '斯诺克' => '斯诺克', '影视解说' => '影视解说', '短剧' => '短剧', '伦理' => '伦理',
        '港台三级' => '港台三级', '韩国伦理' => '韩国伦理', '西方伦理' => '西方伦理', '日本伦理' => '日本伦理', '两性课堂' => '两性课堂',
        '写真热舞' => '写真热舞', '4K电影' => '4K电影', '有声动漫' => '有声动漫', '女频恋爱' => '女频恋爱', '反转爽剧' => '反转爽剧',
        '古装仙侠' => '古装仙侠', '年代穿越' => '年代穿越', '脑洞悬疑' => '脑洞悬疑', '现代都市' => '现代都市', '邵氏电影' => '邵氏电影',
        'Netflix电影' => 'Netflix电影', 'Netflix自制剧' => 'Netflix自制剧', '擦边短剧' => '擦边短剧', '预告解说' => '预告解说', '科普学习' => '科普学习', '源管理' => '源管理'
    ],
    'en' => [
        // 基础 UI
        'home' => 'Home', 'search' => 'Search', 'categories' => 'Categories', 'source_management' => 'Sources Admin',
        'search_placeholder' => 'Search movies / TV shows...', 'search_btn' => 'Search', 'hot' => 'Trending',
        // 分类词汇 (英文翻译)
        '首页' => 'Home', '搜索' => 'Search', '分类' => 'Categories', '电影' => 'Movies', '电视剧' => 'TV Shows', '综艺' => 'Variety', '动漫' => 'Anime',
        '动作片' => 'Action', '喜剧片' => 'Comedy', '爱情片' => 'Romance', '科幻片' => 'Sci-Fi', '恐怖片' => 'Horror', '剧情片' => 'Drama',
        '战争片' => 'War', '国产剧' => 'Chinese Drama', '欧美剧' => 'Western Drama', '韩国剧' => 'K-Drama', '日本剧' => 'J-Drama', '港台剧' => 'HK/TW Drama',
        '台湾剧' => 'Taiwanese Drama', '泰国剧' => 'Thai Drama', '纪录片' => 'Documentary', '海外剧' => 'Overseas Drama', '大陆综艺' => 'CN Variety', '日韩综艺' => 'JP/KR Variety',
        '港台综艺' => 'HK/TW Variety', '欧美综艺' => 'Western Variety', '国产动漫' => 'CN Anime', '日韩动漫' => 'JP/KR Anime', '欧美动漫' => 'Western Cartoons',
        '动画片' => 'Animation', '港台动漫' => 'HK/TW Anime', '海外动漫' => 'Overseas Anime', '演唱会' => 'Concerts', '体育赛事' => 'Sports', '篮球' => 'Basketball',
        '足球' => 'Football', '预告片' => 'Trailers', '斯诺克' => 'Snooker', '影视解说' => 'Recaps', '短剧' => 'Shorts', '伦理' => 'R-Rated',
        '港台三级' => 'HK/TW Cat-III', '韩国伦理' => 'KR R-Rated', '西方伦理' => 'Western R-Rated', '日本伦理' => 'JP R-Rated', '两性课堂' => 'Sex Ed',
        '写真热舞' => 'Idol & Dance', '4K电影' => '4K Movies', '有声动漫' => 'Audio Anime', '女频恋爱' => 'Romance Shorts', '反转爽剧' => 'Revenge Shorts',
        '古装仙侠' => 'Costume/Xianxia', '年代穿越' => 'Time Travel', '脑洞悬疑' => 'Mystery/Suspense', '现代都市' => 'Modern Urban', '邵氏电影' => 'Shaw Bros',
        'Netflix电影' => 'Netflix Movies', 'Netflix自制剧' => 'Netflix Originals', '擦边短剧' => 'Edgy Shorts', '预告解说' => 'Trailer & Comm.', '科普学习' => 'Education', '源管理' => 'Sources Admin'
    ],
    'ms' => [
        // 基础 UI
        'home' => 'Laman Utama', 'search' => 'Carian', 'categories' => 'Kategori', 'source_management' => 'Sumber Admin',
        'search_placeholder' => 'Cari filem / siri...', 'search_btn' => 'Cari', 'hot' => 'Sohor Kini',
        // 分类词汇 (马来文翻译)
        '首页' => 'Laman Utama', '搜索' => 'Carian', '分类' => 'Kategori', '电影' => 'Filem', '电视剧' => 'Siri TV', '综艺' => 'Varieti', '动漫' => 'Anime',
        '动作片' => 'Aksi', '喜剧片' => 'Komedi', '爱情片' => 'Romantik', '科幻片' => 'Sains Fiksyen', '恐怖片' => 'Seram', '剧情片' => 'Drama',
        '战争片' => 'Perang', '国产剧' => 'Drama Cina', '欧美剧' => 'Drama Barat', '韩国剧' => 'Drama Korea', '日本剧' => 'Drama Jepun', '港台剧' => 'Drama HK/TW',
        '台湾剧' => 'Drama Taiwan', '泰国剧' => 'Drama Thai', '纪录片' => 'Dokumentari', '海外剧' => 'Drama Luar', '大陆综艺' => 'Varieti CN', '日韩综艺' => 'Varieti JP/KR',
        '港台综艺' => 'Varieti HK/TW', '欧美综艺' => 'Varieti Barat', '国产动漫' => 'Anime CN', '日韩动漫' => 'Anime JP/KR', '欧美动漫' => 'Kartun Barat',
        '动画片' => 'Animasi', '港台动漫' => 'Anime HK/TW', '海外动漫' => 'Anime Luar', '演唱会' => 'Konsert', '体育赛事' => 'Sukan', '篮球' => 'Bola Keranjang',
        '足球' => 'Bola Sepak', '预告片' => 'Treler', '斯诺克' => 'Snuker', '影视解说' => 'Ulasan Filem', '短剧' => 'Drama Pendek', '伦理' => '18+ Dewasa',
        '港台三级' => 'HK/TW 18+', '韩国伦理' => 'KR 18+', '西方伦理' => 'Barat 18+', '日本伦理' => 'JP 18+', '两性课堂' => 'Pend. Seks',
        '写真热舞' => 'Tarian Seksi', '4K电影' => 'Filem 4K', '有声动漫' => 'Anime Audio', '女频恋爱' => 'Drama Romantik', '反转爽剧' => 'Drama Balas Dendam',
        '古装仙侠' => 'Drama Kostum', '年代穿越' => 'Merentas Masa', '脑洞悬疑' => 'Misteri', '现代都市' => 'Bandar Moden', '邵氏电影' => 'Filem Shaw Bros',
        'Netflix电影' => 'Filem Netflix', 'Netflix自制剧' => 'Siri Asli Netflix', '擦边短剧' => 'Drama Tepi', '预告解说' => 'Ulasan Treler', '科普学习' => 'Pendidikan', '源管理' => 'Sumber Admin'
    ]
];

function t(string $key): string {
    global $lang_dict, $current_lang;
    return $lang_dict[$current_lang][$key] ?? $lang_dict['zh'][$key] ?? $key;
}