<?php
/**
 * Plugin Name: Analitik Blog Yayın
 * Description: GitHub'daki ASE-TR/analitik-blog-yayin deposundaki yeni yazıları alır ve yayınlar (kapak, kategori, Polylang dili, Yoast alanları). Şifre/token kullanmaz; yalnız sabit herkese açık depoyu okur.
 * Version: 1.3.0
 * Author: Analitik
 */
if (!defined('ABSPATH')) exit;

const AY_RAW   = 'https://raw.githubusercontent.com/ASE-TR/analitik-blog-yayin/main/';
const AY_DONE  = 'analitik_yayin_done';
const AY_LOG   = 'analitik_yayin_log';
const AY_HOOK  = 'analitik_yayin_sync';

function ay_log($m) {
    $l = get_option(AY_LOG, []);
    array_unshift($l, current_time('Y-m-d H:i') . ' ' . $m);
    update_option(AY_LOG, array_slice($l, 0, 40), false);
}

function ay_get($path, $json = false) {
    $r = wp_remote_get(AY_RAW . $path . '?t=' . time(), ['timeout' => 25]);
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return null;
    $b = wp_remote_retrieve_body($r);
    return $json ? json_decode($b, true) : $b;
}

function ay_sync() {
    if (get_transient('ay_lock')) return 'kilitli';
    set_transient('ay_lock', 1, 120);
    $idx = ay_get('index.json', true);
    if (!is_array($idx) || empty($idx['yazilar'])) { delete_transient('ay_lock'); return 'index yok'; }
    $done = get_option(AY_DONE, []);
    $n = 0;
    foreach ($idx['yazilar'] as $dir) {
        $dir = preg_replace('~[^a-z0-9\-/]~', '', strtolower($dir));
        if ($dir === '' || isset($done[$dir])) continue;
        $id = ay_publish($dir, $done);
        if ($id) { $done[$dir] = $id; update_option(AY_DONE, $done, false); $n++; }
        if ($n >= 6) break;
    }
    delete_transient('ay_lock');
    if ($n && function_exists('do_action')) do_action('litespeed_purge_all');
    return $n . ' yazı';
}

function ay_publish($dir, $done) {
    $p = ay_get("yazilar/$dir/yazi.json", true);
    $html = ay_get("yazilar/$dir/icerik.html");
    if (!$p || !$html || empty($p['baslik']) || empty($p['slug'])) { ay_log("HATA $dir: dosya okunamadı"); return 0; }
    $lang = ($p['dil'] ?? 'tr') === 'en' ? 'en' : 'tr';
    $slug = sanitize_title($p['slug']);

    // aynı slug zaten varsa (elle yüklenmiş) tekrar yayınlama
    $ex = get_posts(['name' => $slug, 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'lang' => '']);
    if ($ex) { ay_log("ATLANDI $dir: '$slug' zaten var (ID {$ex[0]->ID})"); return $ex[0]->ID; }

    $meta = [];
    if (!empty($p['odak']))      $meta['_yoast_wpseo_focuskw'] = sanitize_text_field($p['odak']);
    if (!empty($p['seo_baslik'])) $meta['_yoast_wpseo_title']   = sanitize_text_field($p['seo_baslik']);
    if (!empty($p['meta']))      $meta['_yoast_wpseo_metadesc'] = sanitize_text_field($p['meta']);

    $id = wp_insert_post([
        'post_title'   => sanitize_text_field($p['baslik']),
        'post_name'    => $slug,
        'post_content' => wp_kses_post($html),
        'post_excerpt' => sanitize_textarea_field($p['ozet'] ?? ''),
        'post_status'  => 'draft',
        'post_author'  => 1,
        'post_category'=> array_map('intval', (array)($p['kategori'] ?? [])),
        'comment_status' => get_default_comment_status('post'),
        'ping_status'  => 'closed',
        'meta_input'   => $meta,
    ], true);
    if (is_wp_error($id)) { ay_log("HATA $dir: " . $id->get_error_message()); return 0; }

    if (function_exists('pll_set_post_language')) pll_set_post_language($id, $lang);

    // kapak
    if (!empty($p['kapak'])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $tmp = download_url(AY_RAW . "yazilar/$dir/" . basename($p['kapak']), 60);
        if (!is_wp_error($tmp)) {
            $mid = media_handle_sideload(['name' => $slug . '-kapak.jpg', 'tmp_name' => $tmp], $id);
            if (!is_wp_error($mid)) {
                set_post_thumbnail($id, $mid);
                update_post_meta($mid, '_wp_attachment_image_alt', sanitize_text_field($p['kapak_alt'] ?? $p['baslik']));
                if (function_exists('pll_set_post_language')) pll_set_post_language($mid, $lang);
            } else { @unlink($tmp); ay_log("UYARI $dir: kapak yüklenemedi"); }
        } else ay_log("UYARI $dir: kapak indirilemedi");
    }

    // Polylang çeviri eşi (ör. "ceviri": {"tr": 175} ya da {"tr_klasor": "2026-12-04-tr-hakedis"})
    if (!empty($p['ceviri']) && function_exists('pll_save_post_translations')) {
        $other = 0;
        foreach ($p['ceviri'] as $k => $v) {
            if (is_numeric($v)) $other = (int)$v;
            elseif (isset($done[$v])) $other = (int)$done[$v];
        }
        if ($other && get_post($other)) {
            $ol = pll_get_post_language($other);
            if ($ol && $ol !== $lang) {
                $t = pll_get_post_translations($other); $t[$ol] = $other; $t[$lang] = $id;
                pll_save_post_translations($t);
            }
        }
    }

    $status = (($p['durum'] ?? 'publish') === 'draft') ? 'draft' : 'publish';
    wp_update_post(['ID' => $id, 'post_status' => $status]);
    ay_log("YAYIN $dir → ID $id ($status, $lang)");
    return $id;
}

// saatlik kontrol
add_action(AY_HOOK, 'ay_sync');
register_activation_hook(__FILE__, function () {
    if (!wp_next_scheduled(AY_HOOK)) wp_schedule_event(time() + 60, 'hourly', AY_HOOK);
});
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook(AY_HOOK); });
add_action('init', function () {
    if (!wp_next_scheduled(AY_HOOK)) wp_schedule_event(time() + 60, 'hourly', AY_HOOK);
});

// GitHub push'u sonrası anında tetikleme: yalnız sabit depoyu okur, dışarıdan veri almaz
add_action('rest_api_init', function () {
    register_rest_route('analitik-yayin/v1', '/sync', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function () {
            if (get_transient('ay_rl')) return ['durum' => 'bekle'];
            set_transient('ay_rl', 1, 30);
            return ['durum' => ay_sync()];
        },
    ]);
});

// Araçlar > Blog Yayın: kayıt ve elle senkron
add_action('admin_menu', function () {
    add_management_page('Blog Yayın', 'Blog Yayın', 'manage_options', 'analitik-yayin', function () {
        if (isset($_POST['ay_now']) && check_admin_referer('ay_now')) {
            echo '<div class="notice notice-info"><p>Sonuç: ' . esc_html(ay_sync()) . '</p></div>';
        }
        if (isset($_POST['ay_in']) && check_admin_referer('ay_now')) {
            $ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 40, 'fields' => 'ids', 'lang' => '']);
            ay_indexnow(array_map('get_permalink', $ids));
            echo '<div class="notice notice-info"><p>IndexNow: ' . count($ids) . ' yazı bildirildi.</p></div>';
        }
        echo '<div class="wrap"><h1>Blog Yayın</h1><p>Depo: ASE-TR/analitik-blog-yayin. Saatlik ve her GitHub gönderiminde kontrol edilir.</p>';
        echo '<form method="post">'; wp_nonce_field('ay_now');
        echo '<p><button class="button button-primary" name="ay_now" value="1">Şimdi kontrol et</button> <button class="button" name="ay_in" value="1">Tüm yazıları arama motorlarına bildir (IndexNow)</button></p></form>';
        echo '<h2>Kayıt</h2><pre>' . esc_html(implode("\n", get_option(AY_LOG, []))) . '</pre></div>';
    });
});

// IndexNow: Bing (Copilot, ChatGPT arama), Yandex, Seznam, Naver yeni adresi hemen öğrenir.
function ay_in_key() {
    $k = get_option('analitik_indexnow_key');
    if (!$k) { $k = wp_generate_password(32, false, false); update_option('analitik_indexnow_key', strtolower($k)); $k = strtolower($k); }
    return $k;
}
add_action('init', function () {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($path && preg_match('~/indexnow-key\.txt$~', $path)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo ay_in_key(); exit;
    }
}, 0);
function ay_indexnow($urls) {
    $urls = array_values(array_filter($urls));
    if (!$urls) return;
    $host = parse_url(home_url(), PHP_URL_HOST);
    $r = wp_remote_post('https://api.indexnow.org/indexnow', [
        'timeout' => 20,
        'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
        'body' => wp_json_encode(['host' => $host, 'key' => ay_in_key(),
            'keyLocation' => home_url('/indexnow-key.txt'), 'urlList' => $urls]),
    ]);
    ay_log('IndexNow ' . count($urls) . ' adres: ' . (is_wp_error($r) ? $r->get_error_message() : wp_remote_retrieve_response_code($r)));
}
// Yayınlanan ya da güncellenen yazılar sayfa isteği bitince bildirilir
$GLOBALS['ay_in_queue'] = [];
add_action('transition_post_status', function ($new, $old, $post) {
    if ($new === 'publish' && $post->post_type === 'post' && !wp_is_post_revision($post)) {
        $GLOBALS['ay_in_queue'][$post->ID] = 1;
    }
}, 10, 3);
add_action('shutdown', function () {
    if (empty($GLOBALS['ay_in_queue'])) return;
    $ids = array_keys($GLOBALS['ay_in_queue']); $GLOBALS['ay_in_queue'] = [];
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    ay_indexnow(array_map('get_permalink', $ids));
});

// Google Analytics 4 (G-9YB3HJQ0WL), onay modu ile. Giriş yapmış kullanıcılar (Ahmet) sayılmaz.
const AY_GA = 'G-9YB3HJQ0WL';
add_action('wp_head', function () {
    if (is_user_logged_in() || is_admin()) return;
    ?>
<script>
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}
var ayC=null;try{ayC=localStorage.getItem('ay_cerez');}catch(e){}
gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:ayC==='evet'?'granted':'denied'});
gtag('js',new Date());gtag('config','<?php echo AY_GA; ?>',{anonymize_ip:true});
</script>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo AY_GA; ?>"></script>
<?php
}, 1);
add_action('wp_footer', function () {
    if (is_user_logged_in() || is_admin()) return;
    $en = function_exists('pll_current_language') && pll_current_language() === 'en';
    $t  = $en ? 'We use cookies to measure visits. No advertising cookies.' : 'Ziyaretleri ölçmek için çerez kullanıyoruz. Reklam çerezi yok.';
    $ok = $en ? 'Accept' : 'Kabul et';
    $no = $en ? 'Decline' : 'Reddet';
    ?>
<div id="ay-cerez" hidden style="position:fixed;left:0;right:0;bottom:0;z-index:99999;background:#0b1f3a;color:#fff;font:14px/1.4 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;padding:12px 16px;display:flex;gap:12px;align-items:center;justify-content:center;flex-wrap:wrap">
<span><?php echo esc_html($t); ?></span>
<button type="button" data-v="evet" style="background:#00875A;color:#fff;border:0;padding:7px 16px;cursor:pointer;font:inherit"><?php echo esc_html($ok); ?></button>
<button type="button" data-v="hayir" style="background:transparent;color:#fff;border:1px solid #fff;padding:6px 15px;cursor:pointer;font:inherit"><?php echo esc_html($no); ?></button>
</div>
<script>
(function(){var b=document.getElementById('ay-cerez'),v=null;try{v=localStorage.getItem('ay_cerez');}catch(e){}
if(!v){b.hidden=false;b.style.display='flex';}else{b.style.display='none';}
b.addEventListener('click',function(e){var x=e.target.getAttribute('data-v');if(!x)return;
try{localStorage.setItem('ay_cerez',x);}catch(e){}
if(x==='evet'&&window.gtag)gtag('consent','update',{analytics_storage:'granted'});
b.style.display='none';});})();
</script>
<?php
}, 99);

// Güvenlik başlıkları (yalnız blog)
add_action('send_headers', function () {
    if (headers_sent()) return;
    header('Strict-Transport-Security: max-age=31536000');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
});
// Kullanıcı adı taramasını kapat (?author=N ve yazar arşivi)
add_action('template_redirect', function () {
    if (is_admin()) return;
    if (isset($_GET['author']) || is_author()) { wp_safe_redirect(home_url('/'), 301); exit; }
}, 1);
add_filter('author_link', function () { return home_url('/'); });
// Sürümü ele veren dosyalar: readme.html ve license.txt (WordPress güncellemesi geri getirirse yine kaldırılır)
function ay_surum_dosyalari() {
    foreach (['readme.html', 'license.txt', 'wp-config-sample.php'] as $f) {
        $p = ABSPATH . $f; if (file_exists($p)) @unlink($p);
    }
}
add_action('admin_init', function () { if (!get_transient('ay_sd')) { ay_surum_dosyalari(); set_transient('ay_sd', 1, DAY_IN_SECONDS); } });
add_action('upgrader_process_complete', 'ay_surum_dosyalari', 99);
remove_action('wp_head', 'wp_generator');
add_filter('the_generator', '__return_empty_string');
