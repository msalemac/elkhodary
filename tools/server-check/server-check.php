<?php
/**
 * ============================================================================
 *  Server Check — فاحص السيرفر  (v1.0.6)
 *  Project: Elkhodary (Laravel 13 + Filament 5) — reusable for any Laravel app
 * ============================================================================
 *  ملف واحد، من غير مكتبات. بيفحص السيرفر قبل التركيب وبيطلّع تقرير ورسالة جاهزة
 *  للدعم الفني بالحاجات الناقصة بس.
 *
 *  🌐 من المتصفح:  ارفعه في الـ public / public_html ← عدّل SC_ACCESS_KEY تحت ←
 *                   افتح  https://your-domain/server-check.php?key=YOUR-KEY
 *  ⌨️ من الترمينال: php server-check.php            (تقرير نصي + بيحفظ النتيجة للصفحة)
 *                   php server-check.php --cron     (من cron — بيحفظ النتيجة بس)
 *
 *  الأمان: بيرفض يشتغل في المتصفح لحد ما تغيّر المفتاح · بيقفل نفسه بعد
 *  SC_EXPIRE_HOURS ساعة من آخر تعديل للملف · زرار "امسحني" · ما بيعرضش باسوردات
 *  ولا متغيرات بيئة · بيانات قاعدة البيانات والإيميل ما بتتحفظش.
 *  ⚠️ امسح الملف (والملفات اللي بيعملها: server-check-state.php ومجلد server-check-rw)
 *  أول ما تخلص.
 * ============================================================================
 */

// ============================ الإعدادات =====================================
define('SC_ACCESS_KEY', 'CHANGE-ME');   // ← غيّرها لكلمة عشوائية (12 حرف على الأقل)
define('SC_EXPIRE_HOURS', 24);          // بيقفل بعد كام ساعة من آخر تعديل للملف
define('SC_PROJECT', 'Elkhodary — Laravel 13 + Filament 5');
define('SC_PHP_MIN', '8.3.0');          // أقل إصدار يشتغل (Laravel 13)
define('SC_PHP_REC', '8.4.0');          // الإصدار المعتمد للمشروع
define('SC_VERSION', '1.0.7');
// ============================================================================

error_reporting(E_ALL);
if (function_exists('ini_set')) @ini_set('display_errors', '0');

$SC_ARGV = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : array();
$SC_IS_CLI = (PHP_SAPI === 'cli') || (!isset($_SERVER['REQUEST_METHOD']) && !empty($SC_ARGV));
$SC_R = array();   // النتائج

// لو حصل أي Fatal (مثلًا دالة مقفولة على السيرفر)، اعرضه بدل صفحة 500 فاضية
register_shutdown_function(function () {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) return;
    $msg = $e['message'] . ' (line ' . $e['line'] . ')';
    if (PHP_SAPI === 'cli') { fwrite(STDERR, "\n  FATAL: $msg\n"); return; }
    if (!headers_sent()) { http_response_code(200); header('Content-Type: text/html; charset=UTF-8'); }
    echo '<div dir="rtl" style="font:15px system-ui;max-width:800px;margin:30px auto;padding:16px;border:2px solid #c4161c;border-radius:12px">'
       . '<b>⚠️ الفاحص وقف بسبب خطأ في السيرفر</b><br>ابعت السطر ده للمطوّر:<pre dir="ltr" style="white-space:pre-wrap">'
       . htmlspecialchars($msg) . '</pre></div>';
});

// ------------------------------- أدوات ---------------------------------------
function sc_add($group, $id, $title, $status, $value, $detail = '', $impact = '', $fix = '', $support = '')
{
    global $SC_R;
    $SC_R[] = array(
        'group' => $group, 'id' => $id, 'title' => $title, 'status' => $status,
        'value' => (string)$value, 'detail' => $detail, 'impact' => $impact,
        'fix' => $fix, 'support' => $support,
    );
}

function sc_bytes($v)
{
    $v = trim((string)$v);
    if ($v === '' ) return 0;
    if ($v === '-1') return -1;
    $n = (float)$v;
    $u = strtolower(substr($v, -1));
    if ($u === 'g') $n *= 1073741824;
    elseif ($u === 'm') $n *= 1048576;
    elseif ($u === 'k') $n *= 1024;
    return $n;
}

function sc_h($bytes)
{
    if ($bytes < 0) return 'unlimited';
    $u = array('B', 'KB', 'MB', 'GB', 'TB', 'PB');
    $i = 0;
    while ($bytes >= 1024 && $i < count($u) - 1) { $bytes /= 1024; $i++; }
    return round($bytes, $i ? 1 : 0) . ' ' . $u[$i];
}

function sc_disabled()
{
    static $d = null;
    if ($d === null) {
        $d = function_exists('ini_get') ? array_filter(array_map('trim', explode(',', strtolower((string)ini_get('disable_functions'))))) : array();
    }
    return $d;
}

function sc_fn($f)
{
    return function_exists($f) && !in_array(strtolower($f), sc_disabled(), true);
}

function sc_esc($s)
{
    if (sc_fn('escapeshellarg')) return escapeshellarg($s);
    return "'" . str_replace("'", "'\\''", $s) . "'";
}

function sc_env($k)
{
    if (sc_fn('getenv')) { $v = getenv($k); if ($v !== false) return $v; }
    return isset($_SERVER[$k]) ? $_SERVER[$k] : (isset($_ENV[$k]) ? $_ENV[$k] : false);
}

/** تشغيل أمر (بـ proc_open بس) — يرجّع [code, output] أو null لو مش متاح */
function sc_run($cmd, $timeout = 15)
{
    if (!sc_fn('proc_open')) return null;
    $spec = array(1 => array('pipe', 'w'), 2 => array('pipe', 'w'));
    $p = @proc_open($cmd, $spec, $pipes);
    if (!is_resource($p)) return null;
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $out = '';
    $start = time();
    while (true) {
        $out .= stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        $st = proc_get_status($p);
        if (!$st['running']) break;
        if (time() - $start > $timeout) { @proc_terminate($p); break; }
        if (sc_fn('usleep')) usleep(50000);
    }
    $out .= stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $code = proc_close($p);
    if (isset($st) && !$st['running'] && $st['exitcode'] !== -1) $code = $st['exitcode'];
    return array($code, trim($out));
}

/** أول ملف بالاسم ده في الـ PATH (من غير تشغيل أوامر) */
function sc_path_lookup($name)
{
    $path = sc_env('PATH');
    if (!$path) $path = '/usr/local/bin:/usr/bin:/bin';
    foreach (explode(':', $path) as $d) {
        if ($d === '') continue;
        $f = rtrim($d, '/') . '/' . $name;
        if (@is_file($f) && @is_executable($f)) return $f;
    }
    return null;
}

/** إصدار Composer من ملف الـ phar نفسه (من غير تشغيله) */
function sc_composer_version_from_file($path)
{
    $c = @file_get_contents($path);
    if ($c === false) return null;
    if (preg_match("#const VERSION = '(\d+\.\d+\.\d+)'#", $c, $m)) return $m[1];
    if (preg_match("#Composer version (\d+\.\d+\.\d+)#", $c, $m)) return $m[1];
    return null;
}

function sc_which($name)
{
    $r = sc_run('command -v ' . sc_esc($name) . ' 2>/dev/null');
    if ($r && $r[0] === 0 && $r[1] !== '') return strtok($r[1], "\n");
    return null;
}

/** بيدوّر على ملف تنفيذي في مسارات معروفة (لما مفيش proc_open) */
function sc_find($candidates)
{
    foreach ($candidates as $c) {
        foreach ((strpos($c, '*') !== false ? (sc_fn('glob') ? (array)@glob($c) : array()) : array($c)) as $p) {
            if ($p && @is_file($p) && @is_executable($p)) return $p;
        }
    }
    return null;
}

function sc_home()
{
    if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
        $u = @posix_getpwuid(@posix_geteuid());
        if (!empty($u['dir'])) return $u['dir'];
    }
    $h = sc_env('HOME');
    if ($h) return $h;
    if (preg_match('#^(/home\d*/[^/]+)#', __DIR__, $m)) return $m[1];
    return null;
}

function sc_user()
{
    if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
        $u = @posix_getpwuid(@posix_geteuid());
        if (!empty($u['name'])) return $u['name'];
    }
    $u = sc_env('USER');
    if ($u) return $u;
    if (preg_match('#^/home\d*/([^/]+)#', __DIR__, $m)) return $m[1];
    return 'unknown';
}

/** طلب HTTP سريع — يرجّع [code, error, ms] */
function sc_http($url, $timeout = 6)
{
    $t = microtime(true);
    if (function_exists('curl_init') && sc_fn('curl_exec')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3, CURLOPT_CONNECTTIMEOUT => $timeout, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => 'server-check/' . SC_VERSION,
        ));
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return array($code, $err, (int)((microtime(true) - $t) * 1000));
    }
    if (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(array('http' => array('method' => 'HEAD', 'timeout' => $timeout, 'ignore_errors' => true)));
        $h = sc_fn('get_headers') ? @get_headers($url, 0, $ctx) : false;
        $code = ($h && preg_match('#\s(\d{3})\s#', $h[0], $m)) ? (int)$m[1] : 0;
        return array($code, $h ? '' : 'request failed', (int)((microtime(true) - $t) * 1000));
    }
    return array(0, 'no curl and allow_url_fopen=Off', 0);
}

function sc_state_file() { return __DIR__ . '/server-check-state.php'; }

function sc_state_save($data)
{
    $data['saved_at'] = time();
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return @file_put_contents(sc_state_file(), "<?php http_response_code(404); exit; ?>\n" . $json) !== false;
}

function sc_state_load()
{
    $f = sc_state_file();
    if (!@is_file($f)) return null;
    $c = @file_get_contents($f);
    $pos = strpos($c, "\n");
    if ($pos === false) return null;
    $d = json_decode(substr($c, $pos + 1), true);
    return is_array($d) ? $d : null;
}

/** مسار CLI مقترح من مسار PHP بتاع الويب (cPanel EA4 وغيره) */
function sc_guess_cli()
{
    $b = defined('PHP_BINARY') ? PHP_BINARY : '';
    if (preg_match('#^(/opt/cpanel/ea-php\d+/root/usr)/s?bin/#', $b, $m) && @is_file($m[1] . '/bin/php')) return $m[1] . '/bin/php';
    if (preg_match('#^(/opt/cpanel/ea-php\d+/root/usr)/#', $b, $m)) return $m[1] . '/bin/php';
    if (preg_match('#/opt/alt/php(\d+)/#', $b, $m)) return '/opt/alt/php' . $m[1] . '/usr/bin/php';
    if ($b && basename($b) === 'php') return $b;
    $v = PHP_MAJOR_VERSION . PHP_MINOR_VERSION;
    foreach (array("/opt/cpanel/ea-php$v/root/usr/bin/php", '/usr/local/bin/php', '/usr/bin/php') as $c) {
        if (@is_file($c)) return $c;
    }
    return 'php';
}

// =============================== الفحوصات ===================================

/** فحوصات PHP المشتركة (ويب و CLI) */
function sc_checks_php($ctx)
{
    $g = ($ctx === 'cli') ? 'cli' : 'php';
    $label = ($ctx === 'cli') ? ' (CLI)' : ' (الويب)';

    // الإصدار
    $v = PHP_VERSION;
    if (version_compare($v, SC_PHP_MIN, '<')) {
        sc_add($g, 'php_version', 'إصدار PHP' . $label, 'fail', $v, '',
            'Laravel 13 مش هيشتغل خالص.',
            'غيّر الإصدار من MultiPHP Manager لـ ' . SC_PHP_REC . ' أو أحدث.',
            'Please switch this domain/account to PHP ' . substr(SC_PHP_REC, 0, 3) . ' (minimum ' . substr(SC_PHP_MIN, 0, 3) . ') — required by Laravel 13.');
    } elseif (version_compare($v, SC_PHP_REC, '<')) {
        sc_add($g, 'php_version', 'إصدار PHP' . $label, 'warn', $v, 'شغّال، بس المشروع معتمد على ' . substr(SC_PHP_REC, 0, 3) . '.',
            'ممكن بعض الحزم تطلب إصدار أحدث في التحديثات الجاية.', 'يُفضّل ' . substr(SC_PHP_REC, 0, 3) . ' من MultiPHP Manager.',
            'Please make PHP ' . substr(SC_PHP_REC, 0, 3) . ' available for this account (currently ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ').');
    } else {
        sc_add($g, 'php_version', 'إصدار PHP' . $label, 'ok', $v);
    }

    // الإضافات
    $req = array(
        'ctype' => '', 'curl' => 'الاتصال بالخدمات الخارجية', 'dom' => '', 'fileinfo' => 'معرفة نوع الملفات المرفوعة',
        'filter' => '', 'mbstring' => 'النصوص العربي', 'openssl' => 'التشفير و HTTPS', 'pdo' => '', 'pdo_mysql' => 'قاعدة البيانات',
        'session' => '', 'tokenizer' => '', 'xml' => '', 'xmlwriter' => '', 'simplexml' => '', 'zip' => 'Composer والنسخ الاحتياطي',
        'intl' => 'Filament والتواريخ والأرقام العربي', 'gd' => 'الصور والعلامة المائية', 'bcmath' => 'الحسابات والإشعارات',
        'exif' => 'اتجاه صور الموبايل', 'iconv' => '', 'json' => '', 'sodium' => 'التشفير ومفاتيح الدخول',
    );
    if ($ctx === 'cli') $req = array('mbstring' => '', 'openssl' => '', 'pdo_mysql' => '', 'zip' => 'Composer', 'intl' => '', 'curl' => 'Composer', 'phar' => 'Composer و site:export/import', 'zlib' => 'site:export/import (الضغط)', 'tokenizer' => '', 'xml' => '');
    $missing = array();
    foreach ($req as $ext => $why) if (!extension_loaded($ext)) $missing[$ext] = $why;
    if ($missing) {
        $list = implode(', ', array_keys($missing));
        $imp = array();
        foreach ($missing as $e => $w) if ($w) $imp[] = "$e: $w";
        sc_add($g, 'ext_required', 'إضافات PHP المطلوبة' . $label, 'fail', 'ناقص: ' . $list, '', implode(' · ', $imp),
            'WHM ← EasyApache 4 ← PHP Extensions، أو اطلبها من الدعم.',
            'Please enable these PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' extensions' . ($ctx === 'cli' ? ' (also for CLI)' : '') . ': ' . $list . '.');
    } else {
        sc_add($g, 'ext_required', 'إضافات PHP المطلوبة' . $label, 'ok', count($req) . ' إضافة موجودين');
    }

    if ($ctx !== 'cli') {
        // مستحسنة
        $rec = array('opcache' => 'السرعة (أهم إضافة للأداء)', 'imagick' => 'صور أجود وWebP أسرع', 'gmp' => 'إشعارات الموبايل (Web Push) أسرع');
        $mr = array();
        foreach ($rec as $e => $w) if (!extension_loaded($e) && !($e === 'opcache' && extension_loaded('Zend OPcache'))) $mr[$e] = $w;
        if ($mr) {
            $imp = array();
            foreach ($mr as $e => $w) $imp[] = "$e: $w";
            sc_add($g, 'ext_recommended', 'إضافات مستحسنة', 'warn', 'ناقص: ' . implode(', ', array_keys($mr)), '', implode(' · ', $imp),
                'اطلبها من الدعم.', 'Recommended (not blocking): please enable PHP extensions ' . implode(', ', array_keys($mr)) . '.');
        } else {
            sc_add($g, 'ext_recommended', 'إضافات مستحسنة', 'ok', 'opcache · imagick · gmp');
        }
        // WebP
        $webp = false;
        if (function_exists('gd_info')) { $gi = gd_info(); $webp = !empty($gi['WebP Support']); }
        if (!$webp && class_exists('Imagick')) { try { $webp = (bool)Imagick::queryFormats('WEBP'); } catch (Exception $e) {} }
        sc_add($g, 'webp', 'دعم صور WebP', $webp ? 'ok' : 'fail', $webp ? 'مدعوم' : 'مش مدعوم', '',
            'الصور بتتحفظ WebP عشان تبقى أخف وأسرع على الموبايل.', 'GD مع WebP أو Imagick.',
            'Please build GD with WebP support (or enable Imagick with WEBP format).');
        // OPcache مفعّل؟
        if (extension_loaded('Zend OPcache')) {
            $on = (bool)ini_get('opcache.enable');
            sc_add($g, 'opcache_on', 'OPcache مفعّل', $on ? 'ok' : 'warn', $on ? 'On' : 'Off', '', 'الموقع هيبقى أبطأ بشكل ملحوظ.', '',
                'Please set opcache.enable=1 for this account.');
        }
        if (extension_loaded('intl') && defined('INTL_ICU_VERSION')) {
            sc_add($g, 'icu', 'نسخة ICU (intl)', 'info', INTL_ICU_VERSION);
        }
    } else {
        foreach (array('pcntl' => 'إيقاف المهام المعلّقة في الطابور (timeout)', 'posix' => 'إدارة الطابور') as $e => $w) {
            sc_add('cli', 'ext_' . $e, "إضافة $e (CLI)", extension_loaded($e) ? 'ok' : 'warn', extension_loaded($e) ? 'موجودة' : 'مش موجودة', '', $w, '',
                "Recommended: please enable the $e extension for PHP CLI.");
        }
    }

    // الحدود
    $mem = sc_bytes(ini_get('memory_limit'));
    $memMin = ($ctx === 'cli') ? 536870912 : 268435456;   // 512M CLI / 256M web
    if ($mem == -1) {
        sc_add($g, 'memory_limit', 'memory_limit' . $label, 'warn', 'unlimited (-1)', '', 'أي سكريبت فيه مشكلة ممكن ياكل رام السيرفر كله.', 'يُفضّل 1024M.',
            'memory_limit is unlimited (-1); a sane cap such as 1024M is recommended.');
    } elseif ($mem > 17179869184) {
        sc_add($g, 'memory_limit', 'memory_limit' . $label, 'warn', ini_get('memory_limit'), 'قيمة ضخمة غير منطقية (أكبر من 16GB).',
            'عمليًا مفيش حد — سكريبت معلّق ممكن يوقّع السيرفر كله.', 'WHM ← MultiPHP INI Editor: ‎1024M.',
            'memory_limit is set to an unrealistic value (' . ini_get('memory_limit') . '); please cap it (e.g. 1024M).');
    } elseif ($mem < $memMin) {
        sc_add($g, 'memory_limit', 'memory_limit' . $label, ($mem < 134217728) ? 'fail' : 'warn', ini_get('memory_limit'), '',
            ($ctx === 'cli') ? 'Composer ممكن يقف بـ "Allowed memory size exhausted".' : 'لوحة التحكم ومعالجة الصور ممكن تقع.',
            'MultiPHP INI Editor: ' . (($ctx === 'cli') ? '1024M' : '512M') . ' على الأقل.',
            'Please raise memory_limit to at least ' . (($ctx === 'cli') ? '512M (1024M preferred) for PHP CLI' : '256M (512M preferred)') . '.');
    } else {
        sc_add($g, 'memory_limit', 'memory_limit' . $label, 'ok', ini_get('memory_limit'));
    }

    if ($ctx !== 'cli') {
        $met = (int)ini_get('max_execution_time');
        if ($met === 0 || $met > 3600) {
            sc_add($g, 'max_execution_time', 'max_execution_time', 'warn', $met === 0 ? '0 (unlimited)' : $met . 's', '', 'طلب معلّق ممكن يمسك عامل PHP لمدة طويلة جدًا.', '‎600 كفاية.',
                'max_execution_time is ' . ($met === 0 ? 'unlimited' : $met . 's') . '; a cap around 300–600s is recommended.');
        } elseif ($met < 60) {
            sc_add($g, 'max_execution_time', 'max_execution_time', 'warn', $met . 's', '', 'رفع الصور والتصدير ممكن يقف في النص.', '‎120 على الأقل.',
                'Please raise max_execution_time to at least 120s.');
        } else {
            sc_add($g, 'max_execution_time', 'max_execution_time', 'ok', $met . 's');
        }

        $up = sc_bytes(ini_get('upload_max_filesize'));
        $post = sc_bytes(ini_get('post_max_size'));
        if ($up < 10485760) {
            sc_add($g, 'upload', 'upload_max_filesize', 'fail', ini_get('upload_max_filesize'), '', 'الفيديو (لحد 10MB) وصور الموبايل الكبيرة مش هتترفع.', '‎25M على الأقل.',
                'Please raise upload_max_filesize to at least 25M (and post_max_size accordingly).');
        } elseif ($up < 20971520) {
            sc_add($g, 'upload', 'upload_max_filesize', 'warn', ini_get('upload_max_filesize'), '', 'رفع أكتر من صورة مع بعض ممكن يفشل.', '‎25M.', 'Please raise upload_max_filesize to 25M.');
        } else {
            sc_add($g, 'upload', 'upload_max_filesize', 'ok', ini_get('upload_max_filesize'));
        }
        if ($post > 0 && $post < $up) {
            sc_add($g, 'post', 'post_max_size', 'warn', ini_get('post_max_size'), 'أصغر من upload_max_filesize.', 'الرفع هيفشل من غير رسالة واضحة.', 'خليه أكبر من upload_max_filesize.',
                'post_max_size must be larger than upload_max_filesize.');
        } else {
            sc_add($g, 'post', 'post_max_size', 'ok', ini_get('post_max_size'));
        }
        $miv = (int)ini_get('max_input_vars');
        sc_add($g, 'max_input_vars', 'max_input_vars', $miv >= 3000 ? 'ok' : 'warn', $miv, '', 'شاشات الإعدادات الكبيرة في اللوحة ممكن تتحفظ ناقصة من غير رسالة.', '‎3000 على الأقل.',
            'Please raise max_input_vars to at least 3000.');
        sc_add($g, 'file_uploads', 'file_uploads', ini_get('file_uploads') ? 'ok' : 'fail', ini_get('file_uploads') ? 'On' : 'Off', '', 'مفيش رفع ملفات خالص.', '', 'Please enable file_uploads.');
        $de = ini_get('display_errors');
        $deOn = in_array(strtolower((string)$de), array('1', 'on', 'stdout', 'stderr'), true);
        sc_add($g, 'display_errors', 'display_errors', $deOn ? 'warn' : 'ok', $deOn ? 'On' : 'Off', '', 'الأخطاء بتظهر للزوار ومعاها مسارات السيرفر.', 'Off في الإنتاج.',
            'Please set display_errors=Off for this account (security).');
        $ob = ini_get('open_basedir');
        sc_add($g, 'open_basedir', 'open_basedir', $ob ? 'info' : 'ok', $ob ? 'مفعّل' : 'مش مفعّل', $ob ? 'لو المشروع بره المسارات المسموحة هيظهر Permission denied.' : '');
    } else {
        // CLI: allow_url_fopen لـ Composer
        $auf = (bool)ini_get('allow_url_fopen');
        sc_add('cli', 'cli_url_fopen', 'allow_url_fopen (CLI)', $auf ? 'ok' : 'fail', $auf ? 'On' : 'Off', '', 'Composer مش هيوصل لـ packagist.', 'سطر allow_url_fopen = On في ملف ini خاص بالحساب.',
            'Please enable allow_url_fopen for PHP CLI on this account (Composer needs it). Web/FPM may stay Off — a per-account CLI ini (PHP_INI_SCAN_DIR) is sufficient.');
        $el = (string)ini_get('error_log');
        $rel = ($el !== '' && $el[0] !== '/' && strpos($el, 'syslog') !== 0);
        sc_add('cli', 'cli_error_log', 'مسار error_log (CLI)', $rel ? 'warn' : 'ok', $el === '' ? '(stderr)' : $el, '',
            $rel ? 'مسار نسبي: ملف error_log هيتعمل في أي مجلد بتشغّل فيه php (وممكن يترفع لـ Git).' : '',
            $rel ? 'error_log = "${HOME}/logs/php-cli-error.log" في ملف ini الحساب.' : '', '');
    }

    // الدوال المقفولة
    if ($ctx !== 'cli') {
        $po = sc_fn('proc_open');
        sc_add($g, 'web_proc_open', 'proc_open على الويب', $po ? 'ok' : 'info', $po ? 'مسموحة' : 'مقفولة',
            $po ? '' : 'عادي وآمن. زرار "حدّث" في اللوحة هيشتغل عن طريق المهمة المجدولة (cron) بدل التنفيذ المباشر.');
        foreach (array('symlink' => array('storage:link (لينك الصور)', 'Please allow the symlink() PHP function (needed for `php artisan storage:link`).'),
                       'stream_socket_client' => array('إرسال الإيميل SMTP', 'Please allow stream_socket_client() (needed for SMTP mail).'),
                       'set_time_limit' => array('العمليات الطويلة (تصدير/استيراد)', 'Please allow set_time_limit().'),
                       'curl_exec' => array('الاتصال بالخدمات الخارجية', 'Please allow curl_exec().'),
                       'fsockopen' => array('بعض مكتبات الإيميل والاتصال', 'Please allow fsockopen().')) as $f => $x) {
            if (!sc_fn($f)) sc_add($g, 'fn_' . $f, "الدالة $f()", ($f === 'symlink' || $f === 'stream_socket_client' || $f === 'curl_exec') ? 'fail' : 'warn', 'مقفولة', '', $x[0], '', $x[1]);
        }
    } else {
        $need = array('proc_open', 'proc_close', 'proc_terminate', 'escapeshellarg', 'escapeshellcmd');
        $nf = array();
        foreach ($need as $f) if (!sc_fn($f)) $nf[] = $f;
        if ($nf) {
            sc_add('cli', 'cli_need_fn', 'دوال Composer وartisan (CLI)', 'fail', 'مقفول: ' . implode(', ', $nf), '',
                'Composer والنسخ الاحتياطي (mysqldump) وتحديث الموقع مش هيشتغلوا.',
                'ملف ini خاص بالحساب يعيد تعريف disable_functions من غيرهم (الملف 05 §4.2).',
                'Please allow for PHP CLI only (not web) on this account: ' . implode(', ', $nf) . '. Required by Composer, Laravel scheduler and database backups. If a server-wide change is not possible, a per-account CLI override via PHP_INI_SCAN_DIR is sufficient; web/FPM can stay restricted.');
        } else {
            sc_add('cli', 'cli_need_fn', 'دوال Composer وartisan (CLI)', 'ok', implode(' · ', $need));
        }
        $q = array('pcntl_signal', 'pcntl_async_signals', 'pcntl_alarm', 'pcntl_waitpid', 'posix_kill');
        $qf = array();
        foreach ($q as $f) if (!sc_fn($f)) $qf[] = $f;
        sc_add('cli', 'cli_queue_fn', 'دوال الطابور (CLI)', $qf ? 'warn' : 'ok', $qf ? 'مقفول: ' . implode(', ', $qf) : 'متاحة', '',
            $qf ? 'المهام المعلّقة في الطابور مش هتتوقف لوحدها بعد المهلة.' : '', '',
            $qf ? 'Recommended for PHP CLI only: allow ' . implode(', ', $qf) . ' (Laravel queue worker timeouts).' : '');
        $danger = array();
        foreach (array('exec', 'shell_exec', 'system', 'passthru', 'popen') as $f) if (sc_fn($f)) $danger[] = $f;
        sc_add('cli', 'cli_danger_fn', 'دوال خطيرة مقفولة (CLI)', $danger ? 'info' : 'ok', $danger ? 'مفتوح: ' . implode(', ', $danger) : 'كلها مقفولة',
            $danger ? 'المشروع مش محتاجهم. لو السيرفر مشترك، الأأمن يتقفلوا.' : '');
    }
}

/** الملفات والمساحة */
function sc_checks_fs($g)
{
    $base = __DIR__;
    $free = sc_fn('disk_free_space') ? @disk_free_space($base) : false;
    if ($free === false) {
        sc_add($g, 'disk', 'المساحة الفاضية', 'unknown', 'مش قادر أقرا');
    } else {
        $st = $free < 1073741824 ? 'fail' : ($free < 5368709120 ? 'warn' : 'ok');
        sc_add($g, 'disk', 'المساحة الفاضية', $st, sc_h($free), '', 'الصور والنسخ الاحتياطي محتاجين مساحة (5GB على الأقل).', 'زوّد مساحة الحساب أو امسح ملفات قديمة.',
            'Disk space is low (' . sc_h($free) . ' free); at least 5GB is recommended for media and backups.');
    }
    $tmp = sys_get_temp_dir();
    $tf = sc_fn('disk_free_space') ? @disk_free_space($tmp) : false;
    $tt = sc_fn('disk_total_space') ? @disk_total_space($tmp) : false;
    $tw = @is_writable($tmp);
    $val = $tmp . ' · ' . ($tf !== false ? sc_h($tf) . ' فاضي' : '?') . ($tt ? ' من ' . sc_h($tt) : '');
    if (!$tw) {
        sc_add($g, 'tmp', 'المجلد المؤقت', 'fail', $val . ' · مش قابل للكتابة', '', 'الرفع والنسخ الاحتياطي مش هيشتغلوا.', '', 'The PHP temp directory (' . $tmp . ') is not writable.');
    } elseif ($tf !== false && $tf < 2147483648) {
        sc_add($g, 'tmp', 'المجلد المؤقت', 'warn', $val, 'صغير.', 'النسخة الاحتياطية الكاملة ممكن تملاه، وده بيوقّف الرفع لكل المواقع اللي على السيرفر.',
            'استخدم مجلد مؤقت جوه الحساب: TMPDIR=$HOME/tmp (الملف 03 §5.8).', '');
    } else {
        sc_add($g, 'tmp', 'المجلد المؤقت', 'ok', $val);
    }
    // symlink فعلي
    if (sc_fn('symlink')) {
        $t = $tmp . '/sc-link-' . (sc_fn('random_bytes') ? bin2hex(random_bytes(4)) : uniqid());
        $ok = @symlink(__FILE__, $t);
        if ($ok) @unlink($t);
        sc_add($g, 'symlink_real', 'إنشاء symlink فعلي', $ok ? 'ok' : 'warn', $ok ? 'نجح' : 'فشل', '', 'storage:link (لينك الصور) ممكن يفشل.', '',
            $ok ? '' : 'Creating symlinks fails for this account; `php artisan storage:link` needs it.');
    }
    sc_add($g, 'writable_here', 'الكتابة في مجلد الملف', @is_writable($base) ? 'ok' : 'warn', @is_writable($base) ? 'مسموح' : 'مش مسموح',
        @is_writable($base) ? '' : 'الفاحص مش هيقدر يحفظ نتيجة الـ CLI ولا يعمل اختبار .htaccess.');
}

/** الاتصال بالخارج */
function sc_checks_net($g)
{
    $targets = array(
        'packagist' => array('https://repo.packagist.org/packages.json', 'Composer (تحميل وتحديث الحزم)', true),
        'github' => array('https://github.com', 'Git ‏(سحب الكود) والتحديثات', true),
        'github_raw' => array('https://raw.githubusercontent.com/', 'بيانات العربيات (ANKUSI) وملفات التحديث', false),
        'google' => array('https://oauth2.googleapis.com/', 'الدخول بجوجل والنسخ على Google Drive', false),
        'turnstile' => array('https://challenges.cloudflare.com/', 'Cloudflare Turnstile (اختياري)', false),
    );
    $bad = array();
    foreach ($targets as $id => $t) {
        $r = sc_http($t[0]);
        $ok = $r[0] > 0;
        $host = parse_url($t[0], PHP_URL_HOST);
        if (!$ok) $bad[] = $host;
        sc_add($g, 'net_' . $id, $host, $ok ? 'ok' : ($t[2] ? 'fail' : 'warn'), $ok ? 'HTTP ' . $r[0] . ' · ' . $r[2] . 'ms' : ('فشل' . ($r[1] ? ': ' . $r[1] : '')), '',
            $t[1], 'الجدار الناري للسيرفر بيمنع الاتصال الخارجي.', '');
    }
    if ($bad) {
        sc_add($g, 'net_summary', 'الاتصال الخارجي (ملخص)', 'warn', count($bad) . ' فشل', '', '', '',
            'Outbound HTTPS from this account is blocked or failing for: ' . implode(', ', $bad) . '. Please allow outbound HTTPS (port 443) to these hosts.');
    }
}

/** الأدوات */
function sc_checks_tools($g, $ctx)
{
    $home = sc_home();
    $tools = array(
        'git' => array(array('/usr/bin/git', '/usr/local/cpanel/3rdparty/bin/git', '/usr/local/bin/git'), '--version', 'fail', 'سحب الكود وتحديث الموقع', 'Please install/enable git for this account (SSH/CLI).'),
        'composer' => array(array($home . '/bin/composer', '/usr/local/bin/composer', '/opt/cpanel/composer/bin/composer', '/usr/bin/composer'), '--version --no-ansi', 'fail', 'تثبيت وتحديث الحزم', 'Please provide Composer 2.x (or allow us to install it in ~/bin).'),
        'node' => array(array('/usr/bin/node', '/usr/local/bin/node', '/opt/cpanel/ea-nodejs*/bin/node', $home . '/.nvm/versions/node/*/bin/node'), '-v', 'warn', 'بناء الواجهة (CSS/JS) على السيرفر', 'Please provide Node.js 20+ and npm for this account (to build front-end assets).'),
        'npm' => array(array('/usr/bin/npm', '/usr/local/bin/npm', '/opt/cpanel/ea-nodejs*/bin/npm'), '-v', 'warn', 'بناء الواجهة', ''),
        'mysqldump' => array(array('/usr/bin/mysqldump', '/usr/bin/mariadb-dump', '/usr/local/bin/mysqldump'), '--version', 'fail', 'النسخ الاحتياطي لقاعدة البيانات', 'Please make mysqldump (or mariadb-dump) available to this account.'),
        'ffmpeg' => array(array('/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg'), '-version', 'info', 'ضغط الفيديو (اختياري — من غيره الفيديو بيترفع MP4 جاهز ≤ 10MB)', ''),
        'htpasswd' => array(array('/usr/bin/htpasswd', '/usr/local/apache/bin/htpasswd'), '', 'info', 'حماية نسخة التطوير بباسورد (اختياري)', ''),
    );
    foreach ($tools as $name => $t) {
        $path = ($ctx === 'cli') ? sc_which($name) : null;
        if (!$path) $path = sc_find($t[0]);
        $ver = '';
        if ($path && $t[1] !== '' && ($r = sc_run(sc_esc($path) . ' ' . $t[1] . ' 2>&1', 20))) {
            $lines = preg_split('#\R#', $r[1]);
            $ver = $lines[0];
            foreach ($lines as $ln) if (preg_match('#(version|^v?\d+\.\d+)#i', $ln) && stripos($ln, 'plugins have been disabled') === false) { $ver = $ln; break; }
            $ver = trim(preg_replace('#\s*Copyright.*$#i', '', $ver));
        }
        if ($path && $ver === '' && $name === 'composer' && ($cv = sc_composer_version_from_file($path))) {
            $ver = 'Composer version ' . $cv . ' (من الملف)';
        }
        if ($path) {
            $st = 'ok';
            $detail = '';
            $sup = '';
            if ($ver === '' && $t[1] !== '' && !sc_fn('proc_open')) {
                $st = 'info';
                $detail = 'موجود، بس الإصدار مش معروف (proc_open مقفولة).';
            }
            if ($name === 'composer' && preg_match('#Composer (?:version )?(\d+\.\d+\.\d+)#', $ver, $m)) {
                if (version_compare($m[1], '2.10.3', '<')) {
                    $st = 'fail';
                    $detail = 'نسخة قديمة فيها ثغرات أمنية (high) — أقل نسخة آمنة 2.10.3.';
                    $sup = 'Composer at ' . $path . ' is ' . $m[1] . ' which has known high-severity vulnerabilities; please update to the latest 2.x (or we will use a per-account copy in ~/bin).';
                }
            }
            if ($name === 'node' && preg_match('#v(\d+)#', $ver, $m) && (int)$m[1] < 20) {
                $st = 'warn'; $detail = 'Vite محتاج Node 20 أو أحدث.'; $sup = 'Node.js ' . $ver . ' is too old; Node 20+ is required.';
            }
            sc_add($g, 'tool_' . $name, $name, $st, ($ver ? $ver . ' · ' : '') . $path, $detail, $t[3], $st === 'ok' ? '' : 'نزّل نسخة حديثة في ~/bin (الملف 03 §5.7).', $sup);
        } else {
            $unknown = ($ctx !== 'cli' && !sc_fn('proc_open'));
            sc_add($g, 'tool_' . $name, $name, $unknown && $t[2] !== 'info' ? 'unknown' : $t[2], $unknown ? 'مش لاقيه في المسارات المعروفة (ممكن يكون موجود — افحص من الـ CLI)' : 'مش موجود', '', $t[3], '', $unknown ? '' : $t[4]);
        }
    }
}

/** فحوصات خاصة بالـ CLI */
function sc_checks_cli_only()
{
    sc_add('cli', 'cli_sapi', 'نوع PHP في الترمينال', PHP_SAPI === 'cli' ? 'ok' : 'fail', PHP_SAPI . ' · ' . (defined('PHP_BINARY') ? PHP_BINARY : ''),
        PHP_SAPI === 'cli' ? '' : 'إنت مشغّل نسخة CGI مش CLI.', 'Composer وartisan مش هيشتغلوا صح.',
        'استخدم المسار الكامل /opt/cpanel/ea-phpXX/root/usr/bin/php أو غلاف ~/bin/php (الملف 03 §5.5).',
        'The default `php` in PATH is a CGI binary (' . PHP_SAPI . '); please make the PHP CLI binary the default for this account.');
    // أول php في الـ PATH
    $p = sc_which('php');
    if (!$p && !sc_fn('proc_open')) {
        $p2 = sc_path_lookup('php');
        if ($p2) {
            $real = @realpath($p2);
            $isCgi = $real && stripos(basename($real), 'cgi') !== false;
            $cp = @is_dir('/usr/local/cpanel') && $p2 === '/usr/bin/php';
            sc_add('cli', 'cli_path_php', '`php` في الـ PATH', $isCgi ? 'fail' : ($cp ? 'warn' : 'info'), $p2 . ($real && $real !== $p2 ? ' → ' . $real : ''),
                $isCgi ? 'نسخة CGI.' : ($cp ? 'على cPanel، /usr/bin/php غالبًا نسخة CGI (مش قادر أتأكد لأن proc_open مقفولة).' : 'مش قادر أتأكد من نوعه (proc_open مقفولة).'),
                'Composer وأي سكريبت بيبدأ بـ #!/usr/bin/env php ممكن يشتغل غلط.', 'غلاف ~/bin/php قبل /usr/bin في الـ PATH (الملف 03 §5.5)، وفي cron استخدم المسار الكامل.',
                ($isCgi || $cp) ? 'The default `php` in PATH (' . $p2 . ') appears to be the CGI binary; please make PHP CLI the default `php` for this account (or confirm the CLI path to use in cron).' : '');
        }
    }
    if ($p) {
        $r = sc_run(sc_esc($p) . ' -r ' . sc_esc('echo PHP_SAPI, " ", PHP_VERSION;') . ' 2>&1');
        $sapi = $r ? strtok($r[1], "\n") : '';
        $okp = (strpos($sapi, 'cli ') === 0);
        sc_add('cli', 'cli_path_php', '`php` في الـ PATH', $okp ? 'ok' : 'fail', $p . ' → ' . ($sapi !== '' ? $sapi : 'مش بيرد على -r'),
            $okp ? '' : 'أمر php العادي (اللي Composer بيستخدمه عن طريق #!/usr/bin/env php) نسخة CGI.',
            'Composer وأي سكريبت بيبدأ بـ #!/usr/bin/env php هيشتغل غلط.', 'غلاف ~/bin/php قبل /usr/bin في الـ PATH (الملف 03 §5.5).',
            $okp ? '' : 'The first `php` in PATH (' . $p . ') is not the CLI SAPI. Please make PHP CLI the default `php` for this account.');
    }
    // TMPDIR
    $td = sc_env('TMPDIR');
    sc_add('cli', 'cli_tmpdir', 'TMPDIR', $td ? 'ok' : 'info', $td ? $td : '(مش متحدد — بيستخدم ' . sys_get_temp_dir() . ')');
    // ملفات ini
    $scanned = sc_fn('php_ini_scanned_files') ? php_ini_scanned_files() : '';
    $extra = array();
    if ($scanned) foreach (explode(',', $scanned) as $f) { $f = trim($f); if ($f !== '' && strpos($f, '/opt/') !== 0 && strpos($f, '/etc/') !== 0) $extra[] = $f; }
    sc_add('cli', 'cli_ini', 'ملفات ini خاصة بالحساب', 'info', $extra ? implode(', ', $extra) : 'مفيش', 'php.ini: ' . (sc_fn('php_ini_loaded_file') ? (php_ini_loaded_file() ?: '-') : '-'));
    sc_add('cli', 'cli_user', 'المستخدم / الهوم', 'info', sc_user() . ' · ' . (sc_home() ?: '?'));
}

/** فحوصات الويب */
function sc_checks_web()
{
    $sw = isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '?';
    sc_add('web', 'server_sw', 'سيرفر الويب', 'info', $sw);
    sc_add('web', 'sapi', 'طريقة تشغيل PHP', in_array(PHP_SAPI, array('fpm-fcgi', 'litespeed', 'apache2handler'), true) ? 'ok' : 'warn', PHP_SAPI, '',
        PHP_SAPI === 'cgi-fcgi' ? 'CGI أبطأ بكتير من FPM.' : '', 'فعّل PHP-FPM للدومين (MultiPHP Manager).', PHP_SAPI === 'cgi-fcgi' ? 'Please enable PHP-FPM for this domain (currently CGI).' : '');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    sc_add('web', 'https', 'HTTPS', $https ? 'ok' : 'fail', $https ? 'شغال' : 'الصفحة مفتوحة بـ http', '', 'الدخول والـ PWA والإشعارات محتاجين HTTPS.', 'شغّل AutoSSL من cPanel ← SSL/TLS Status.',
        'Please issue a valid SSL certificate (AutoSSL / Let\'s Encrypt) for this domain.');
    $cf = isset($_SERVER['HTTP_CF_CONNECTING_IP']) || isset($_SERVER['HTTP_CF_RAY']);
    sc_add('web', 'cloudflare', 'Cloudflare', 'info', $cf ? 'برتقالي (Proxied) — الزيارة عدّت من Cloudflare' : 'مش ظاهر (رمادي أو مش مستخدم)',
        $cf ? 'لازم trustProxies في Laravel + SSL على Full (strict) (الملف 03 §19).' : '');
    sc_add('web', 'rewrite', 'mod_rewrite و .htaccess', 'unknown', 'بيتفحص من المتصفح…', '', 'روابط الموقع كلها (Laravel) محتاجة mod_rewrite و .htaccess.',
        'فعّل AllowOverride / mod_rewrite.', 'Please make sure mod_rewrite is enabled and .htaccess overrides are allowed (AllowOverride All) for this document root.');
    sc_add('web', 'web_user', 'المستخدم / المسار', 'info', sc_user() . ' · ' . __DIR__);
}

/** تجهيز مجلد اختبار .htaccess */
function sc_prepare_rw()
{
    $d = __DIR__ . '/server-check-rw';
    if (!@is_dir($d) && !@mkdir($d, 0755)) return false;
    @file_put_contents($d . '/.htaccess', "<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule ^ping$ ok.txt [L]\n</IfModule>\n");
    @file_put_contents($d . '/ok.txt', 'REWRITE_OK');
    return @is_file($d . '/ok.txt');
}

function sc_cleanup()
{
    $d = __DIR__ . '/server-check-rw';
    @unlink($d . '/.htaccess'); @unlink($d . '/ok.txt'); @rmdir($d);
    @unlink(sc_state_file());
}

/** قاعدة البيانات (من الفورم — مفيش حفظ) */
function sc_checks_db($host, $port, $name, $user, $pass)
{
    if (!extension_loaded('pdo_mysql')) { sc_add('db', 'db_conn', 'الاتصال', 'fail', 'pdo_mysql مش موجودة'); return; }
    try {
        $dsn = 'mysql:host=' . $host . ';port=' . (int)$port . ($name !== '' ? ';dbname=' . $name : '') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $user, $pass, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5));
    } catch (Exception $e) {
        $msg = $e->getMessage();
        $hint = (strpos($msg, '1045') !== false) ? 'اتأكد إن المستخدم موجود ومربوط بالقاعدة (MySQL Databases ← Add User To Database) وإن الباسورد صح.' : '';
        sc_add('db', 'db_conn', 'الاتصال', 'fail', preg_replace('#\(using password.*#', '', $msg), $hint);
        return;
    }
    sc_add('db', 'db_conn', 'الاتصال', 'ok', 'نجح');
    $ver = $pdo->query('SELECT VERSION()')->fetchColumn();
    $isMaria = stripos($ver, 'mariadb') !== false;
    $num = preg_replace('#[^0-9.].*$#', '', $ver);
    $okv = $isMaria ? version_compare($num, '10.6', '>=') : version_compare($num, '8.0', '>=');
    sc_add('db', 'db_version', 'الإصدار', $okv ? 'ok' : 'fail', $ver, '', 'Laravel 13 محتاج MariaDB 10.6+ أو MySQL 8.0+.', '',
        'Please upgrade the database server to MariaDB 10.6+ or MySQL 8.0+ (currently ' . $ver . ').');
    $sc = $pdo->query('SELECT @@character_set_server, @@collation_server')->fetch(PDO::FETCH_NUM);
    sc_add('db', 'db_server_charset', 'ترميز السيرفر الافتراضي', stripos($sc[0], 'utf8mb4') === 0 ? 'ok' : 'warn', $sc[0] . ' / ' . $sc[1],
        stripos($sc[0], 'utf8mb4') === 0 ? '' : 'مش مشكلة لو ترميز القاعدة نفسها utf8mb4 (تحت).',
        'أي جدول يتعمل يدوي أو import من غير ترميز ممكن يحوّل العربي لـ ????.', 'mysqldump/mysql مع --default-character-set=utf8mb4.', '');
    if ($name !== '') {
        $st = $pdo->prepare('SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $st->execute(array($name));
        $dc = $st->fetch(PDO::FETCH_NUM);
        $okc = $dc && stripos($dc[0], 'utf8mb4') === 0;
        sc_add('db', 'db_charset', 'ترميز القاعدة', $okc ? 'ok' : 'fail', $dc ? $dc[0] . ' / ' . $dc[1] : '?', '', 'العربي والإيموجي محتاجين utf8mb4.',
            "ALTER DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;", '');
        // اختبار فعلي للعربي
        try {
            $pdo->exec('CREATE TEMPORARY TABLE sc_test (t VARCHAR(100)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $txt = 'مركز الخضري ✓ 🚗';
            $i = $pdo->prepare('INSERT INTO sc_test VALUES (?)');
            $i->execute(array($txt));
            $back = $pdo->query('SELECT t FROM sc_test')->fetchColumn();
            sc_add('db', 'db_arabic', 'كتابة وقراءة عربي + إيموجي', $back === $txt ? 'ok' : 'fail', $back, '', 'النصوص العربي هتبوظ.', '', 'utf8mb4 round-trip test failed.');
            $pdo->exec('DROP TEMPORARY TABLE sc_test');
        } catch (Exception $e) {
            sc_add('db', 'db_arabic', 'كتابة وقراءة عربي + إيموجي', 'warn', 'مش قادر أعمل جدول مؤقت: ' . $e->getMessage(), '', '', '',
                'The database user cannot CREATE TEMPORARY TABLES; please grant ALL PRIVILEGES on the project database.');
        }
    }
    // الصلاحيات
    $grants = array();
    foreach ($pdo->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_COLUMN) as $gr) $grants[] = $gr;
    $all = implode("\n", $grants);
    $needP = array('SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'DROP', 'ALTER', 'INDEX', 'REFERENCES', 'CREATE TEMPORARY TABLES', 'LOCK TABLES');
    $miss = array();
    if (stripos($all, 'ALL PRIVILEGES') === false) foreach ($needP as $p) if (stripos($all, $p) === false) $miss[] = $p;
    sc_add('db', 'db_grants', 'صلاحيات المستخدم', $miss ? 'fail' : 'ok', $miss ? 'ناقص: ' . implode(', ', $miss) : 'كفاية', '',
        'الجداول والتحديثات والنسخ الاحتياطي محتاجين الصلاحيات دي.', 'MySQL Databases ← المستخدم ← ALL PRIVILEGES.',
        'Please grant ALL PRIVILEGES on the project database to its user (missing: ' . implode(', ', $miss) . ').');
    $map = (int)$pdo->query('SELECT @@max_allowed_packet')->fetchColumn();
    sc_add('db', 'db_packet', 'max_allowed_packet', $map >= 16777216 ? 'ok' : 'warn', sc_h($map), '', 'الاسترجاع من نسخة احتياطية كبيرة ممكن يفشل.', '',
        'Please raise max_allowed_packet to at least 64M.');
    $eng = $pdo->query('SELECT @@default_storage_engine')->fetchColumn();
    sc_add('db', 'db_engine', 'محرك الجداول', strtoupper($eng) === 'INNODB' ? 'ok' : 'warn', $eng);
}

function sc_check_mail($to)
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { sc_add('mail', 'mail', 'إرسال إيميل تجريبي', 'fail', 'إيميل غير صحيح'); return; }
    if (!sc_fn('mail')) { sc_add('mail', 'mail', 'إرسال إيميل تجريبي', 'warn', 'الدالة mail() مقفولة', 'عادي — المشروع بيبعت عن طريق SMTP. اختبر SMTP من اللوحة بعد التركيب.'); return; }
    $host = isset($_SERVER['HTTP_HOST']) ? preg_replace('#[^a-z0-9.\-]#i', '', $_SERVER['HTTP_HOST']) : 'localhost';
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode('اختبار من فاحص السيرفر — ' . $host) . '?=',
        "الرسالة دي من server-check.php على $host.\nلو وصلت للـ Inbox (مش Spam) يبقى الإرسال تمام.\n",
        "Content-Type: text/plain; charset=UTF-8\r\nFrom: server-check@" . $host);
    sc_add('mail', 'mail', 'إرسال إيميل تجريبي', $ok ? 'ok' : 'fail', $ok ? "اتبعت لـ $to — شوف الـ Inbox والـ Spam" : 'فشل الإرسال', '',
        'إشعارات الموقع والإيميلات.', 'Email Deliverability ← SPF/DKIM.', $ok ? '' : 'PHP mail() fails on this account; please check the mail service (exim) for this domain.');
}

/** رسالة الدعم الفني */
function sc_support_message($results, $lang)
{
    $fail = array(); $warn = array(); $seen = array(); $pending = array();
    foreach ($results as $r) {
        if ($r['status'] === 'unknown' && $r['id'] !== 'rewrite') $pending[] = $r['title'];
        if ($r['support'] === '' || isset($seen[$r['support']])) continue;
        $seen[$r['support']] = true;
        if ($r['status'] === 'fail') $fail[] = $r;
        elseif ($r['status'] === 'warn') $warn[] = $r;
    }
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : (sc_fn('php_uname') ? php_uname('n') : 'server');
    $acct = sc_user();
    if ($lang === 'en') {
        $m = "Hello,\n\nI'm setting up a Laravel 13 application on account \"{$acct}\" (domain: $host, PHP " . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ").\nA server check found the following items. Could you please help with them?\n";
        if ($fail) { $m .= "\nREQUIRED:\n"; $i = 1; foreach ($fail as $r) $m .= ($i++) . ". " . $r['support'] . (preg_match('#^[\x20-\x7E]+$#', $r['value']) ? "\n   (current: " . $r['value'] . ")" : '') . "\n"; }
        if ($warn) { $m .= "\nRECOMMENDED (not blocking):\n"; $i = 1; foreach ($warn as $r) $m .= ($i++) . ". " . $r['support'] . "\n"; }
        if (!$fail && !$warn) $m .= "\n(Nothing to request — all checks passed.)\n";
        if ($pending) $m .= "\n[Note for the site owner — remove before sending: not tested yet: " . implode(' · ', $pending) . "]\n";
        $m .= "\nPlease apply changes to this account only where possible, without affecting other accounts.\nThank you!\n\n— generated by server-check.php v" . SC_VERSION . ' on ' . date('Y-m-d H:i');
        return $m;
    }
    $m = "السلام عليكم،\n\nبجهّز تطبيق Laravel 13 على الحساب \"{$acct}\" (الدومين: {$host}، PHP " . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ").\nفحص السيرفر طلّع النقاط دي، ياريت المساعدة فيها:\n";
    if ($fail) { $m .= "\nمطلوب:\n"; $i = 1; foreach ($fail as $r) $m .= ($i++) . '. ' . $r['title'] . ' — ' . $r['value'] . ($r['impact'] ? ' (' . $r['impact'] . ')' : '') . "\n"; }
    if ($warn) { $m .= "\nمستحسن:\n"; $i = 1; foreach ($warn as $r) $m .= ($i++) . '. ' . $r['title'] . ' — ' . $r['value'] . "\n"; }
    if (!$fail && !$warn) $m .= "\n(مفيش طلبات — كل الفحوصات سليمة.)\n";
    if ($pending) $m .= "\n[ملحوظة ليك — امسحها قبل ما تبعت: لسه ما اتفحصش: " . implode(' · ', $pending) . "]\n";
    $m .= "\nياريت التعديل يبقى على الحساب ده بس لو أمكن، من غير ما يأثر على حسابات تانية.\nشكرًا!";
    return $m;
}

// ================================= CLI ======================================
if ($SC_IS_CLI) {
    $cron = in_array('--cron', $SC_ARGV, true);
    sc_checks_cli_only();
    sc_checks_php('cli');
    sc_checks_tools('cli', 'cli');
    $net = array();
    foreach (array('https://repo.packagist.org/packages.json', 'https://github.com') as $u) {
        $r = sc_http($u);
        $h = parse_url($u, PHP_URL_HOST);
        sc_add('cli', 'cli_net_' . $h, "الاتصال بـ $h (CLI)", $r[0] > 0 ? 'ok' : 'fail', $r[0] > 0 ? 'HTTP ' . $r[0] : 'فشل ' . $r[1], '', 'Composer / Git', '',
            'Outbound HTTPS from PHP CLI to ' . $h . ' fails.');
    }
    // --cron من ترمينال حقيقي (مش من cron) ما يتحسبش cron
    $tty = (function_exists('posix_isatty') && @posix_isatty(STDOUT)) || (function_exists('stream_isatty') && @stream_isatty(STDOUT));
    $prev = sc_state_load();
    $saved = sc_state_save(array('db' => ($prev && isset($prev['db'])) ? $prev['db'] : null, 'saved_cli' => time(), 'via' => ($cron && !$tty) ? 'cron' : 'manual', 'php' => PHP_VERSION, 'binary' => defined('PHP_BINARY') ? PHP_BINARY : '', 'results' => $SC_R));
    if ($cron) exit(0);

    $icons = array('ok' => "\033[32m✔\033[0m", 'warn' => "\033[33m!\033[0m", 'fail' => "\033[31m✘\033[0m", 'info' => "\033[36mi\033[0m", 'unknown' => '?');
    echo "\n  Server Check v" . SC_VERSION . " — CLI  (" . PHP_SAPI . ' ' . PHP_VERSION . ")\n  " . str_repeat('─', 70) . "\n";
    foreach ($SC_R as $r) {
        printf("  %s  %-34s %s\n", $icons[$r['status']], $r['id'], $r['value']);
        if ($r['status'] === 'fail' || $r['status'] === 'warn') {
            if ($r['fix']) echo "       → " . $r['fix'] . "\n";
        }
    }
    $c = array('ok' => 0, 'warn' => 0, 'fail' => 0);
    foreach ($SC_R as $r) if (isset($c[$r['status']])) $c[$r['status']]++;
    echo "  " . str_repeat('─', 70) . "\n  ✔ {$c['ok']}   ! {$c['warn']}   ✘ {$c['fail']}\n";
    echo $saved ? "  النتيجة اتحفظت — هتظهر في صفحة الفاحص في المتصفح.\n" : "  ⚠ مش قادر أحفظ النتيجة جنب الملف (صلاحيات الكتابة).\n";
    if ($c['fail'] || $c['warn']) echo "\n  ── Message for hosting support ──\n\n" . sc_support_message($SC_R, 'en') . "\n";
    echo "\n";
    exit($c['fail'] ? 1 : 0);
}

// ================================= WEB ======================================
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

function sc_page($title, $body)
{
    echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . htmlspecialchars($title) . '</title>';
    echo '<style>' . sc_css() . '</style></head><body><main>' . $body . '</main></body></html>';
    exit;
}

function sc_css()
{
    return ':root{--bg:#f6f7f9;--card:#fff;--ink:#1d2433;--mut:#667085;--line:#e4e7ec;--ok:#12805c;--okb:#e7f6ef;--warn:#b54708;--warnb:#fef3e2;--fail:#c4161c;--failb:#fdeceb;--info:#1f4e8c;--infob:#eaf1fb;--navy:#16233f;--red:#c4161c}
@media (prefers-color-scheme:dark){:root{--bg:#0f141d;--card:#161d29;--ink:#e6e9ef;--mut:#98a2b3;--line:#263042;--okb:#0f2a20;--warnb:#2e2210;--failb:#2e1414;--infob:#121f33;--ok:#4cc38a;--warn:#f5a524;--fail:#f26b6b;--info:#7aa7e8}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.6 system-ui,-apple-system,"Segoe UI",Tahoma,"Noto Naskh Arabic",sans-serif}
main{max-width:1000px;margin:0 auto;padding:16px}h1{font-size:22px;margin:4px 0}h2{font-size:17px;margin:0 0 10px}
.hdr{background:var(--navy);color:#fff;border-radius:14px;padding:16px 18px;margin-bottom:14px;border-bottom:4px solid var(--red)}.hdr p{margin:2px 0;color:#c9d1e3;font-size:13px}
.sum{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.pill{padding:4px 12px;border-radius:99px;font-weight:600;font-size:13px}
.p-ok{background:var(--okb);color:var(--ok)}.p-warn{background:var(--warnb);color:var(--warn)}.p-fail{background:var(--failb);color:var(--fail)}.p-info,.p-unknown{background:var(--infob);color:var(--info)}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px;margin-bottom:14px}
.row{display:grid;grid-template-columns:28px minmax(0,1fr);gap:8px;padding:9px 0;border-top:1px solid var(--line)}.row:first-of-type{border-top:0}
.ic{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-weight:700;font-size:13px}
.t{font-weight:600}.v{unicode-bidi:plaintext;text-align:right;font-family:ui-monospace,Consolas,monospace;font-size:13px;color:var(--mut);word-break:break-word}
.d{font-size:13px;color:var(--mut)}.imp{font-size:13px}.fix{font-size:13px;color:var(--info)}
textarea{width:100%;min-height:220px;border:1px solid var(--line);border-radius:10px;padding:10px;background:var(--bg);color:var(--ink);font:13px/1.5 ui-monospace,Consolas,monospace}
.tabs button,.btn{border:1px solid var(--line);background:var(--card);color:var(--ink);padding:7px 14px;border-radius:9px;cursor:pointer;font:inherit;font-size:14px}
.tabs button.on{background:var(--navy);color:#fff;border-color:var(--navy)}.btn-red{background:var(--fail);color:#fff;border-color:var(--fail)}
form.inl{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px;align-items:end}
input{width:100%;padding:8px;border:1px solid var(--line);border-radius:8px;background:var(--bg);color:var(--ink);font:inherit;direction:ltr}
label{font-size:12px;color:var(--mut)}code{direction:ltr;unicode-bidi:embed;background:var(--bg);padding:1px 5px;border-radius:5px;font-size:13px}
pre{direction:ltr;text-align:left;background:var(--bg);border:1px solid var(--line);padding:10px;border-radius:10px;overflow:auto;font-size:13px}
.note{font-size:13px;color:var(--mut)}';
}

// ---------- الحماية ----------
if (SC_ACCESS_KEY === 'CHANGE-ME' || strlen(SC_ACCESS_KEY) < 12) {
    sc_page('Server Check', '<div class="hdr"><h1>🔒 فاحص السيرفر مقفول</h1><p>لازم تغيّر المفتاح الأول.</p></div><div class="card">
    <p>افتح الملف <code>' . htmlspecialchars(basename(__FILE__)) . '</code> من File Manager ← Edit، وغيّر السطر:</p>
    <pre>define(\'SC_ACCESS_KEY\', \'CHANGE-ME\');</pre><p>لكلمة عشوائية (12 حرف على الأقل، حروف وأرقام إنجليزي)، احفظ، وافتح:</p>
    <pre>' . htmlspecialchars('https://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'your-domain') . strtok(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', '?')) . '?key=المفتاح</pre></div>');
}
$sc_key = isset($_POST['key']) ? (string)$_POST['key'] : (isset($_GET['key']) ? (string)$_GET['key'] : '');
if (!function_exists('hash_equals') || !hash_equals(SC_ACCESS_KEY, $sc_key)) {
    http_response_code(404);
    echo 'Not Found';
    exit;
}
$sc_expires = @filemtime(__FILE__) + SC_EXPIRE_HOURS * 3600;
if (time() > $sc_expires) {
    sc_page('Server Check', '<div class="hdr"><h1>⏰ صلاحية الفاحص انتهت</h1><p>بيقفل نفسه بعد ' . SC_EXPIRE_HOURS . ' ساعة من آخر تعديل للملف.</p></div><div class="card"><p>امسح الملف من File Manager. ولو محتاجه تاني: عدّل أي حاجة فيه (أو ارفعه من جديد) وهيشتغل ' . SC_EXPIRE_HOURS . ' ساعة كمان.</p></div>');
}

// ---------- الأفعال ----------
$sc_action = isset($_POST['action']) ? $_POST['action'] : '';
if ($sc_action === 'delete') {
    sc_cleanup();
    $ok = @unlink(__FILE__);
    sc_page('Server Check', '<div class="hdr"><h1>' . ($ok ? '🗑️ الفاحص اتمسح' : '⚠️ مش قادر أمسح نفسي') . '</h1></div><div class="card"><p>' . ($ok ? 'الملف والملفات المؤقتة اتمسحوا. ممكن تقفل الصفحة.' : 'امسح الملف بإيدك من File Manager: ' . htmlspecialchars(basename(__FILE__))) . '</p></div>');
}
if ($sc_action === 'rwclean') { sc_cleanup(); }

sc_checks_web();
sc_checks_php('web');
sc_checks_fs('fs');
sc_checks_net('net');
sc_checks_tools('tools', 'web');
$sc_db_ran = false;
if ($sc_action === 'db') {
    $sc_db_ran = true;
    sc_checks_db(trim((string)$_POST['db_host']), (int)$_POST['db_port'] ?: 3306, trim((string)$_POST['db_name']), trim((string)$_POST['db_user']), (string)$_POST['db_pass']);
}
$sc_state = sc_state_load();
if ($sc_db_ran) {
    $dbr = array();
    foreach ($SC_R as $r) if ($r['group'] === 'db') $dbr[] = $r;
    $st = $sc_state ? $sc_state : array();
    $st['db'] = array('at' => time(), 'results' => $dbr);
    sc_state_save($st);
    $sc_state = sc_state_load();
} elseif ($sc_state && !empty($sc_state['db']['results'])) {
    foreach ($sc_state['db']['results'] as $r) $SC_R[] = $r;
    sc_add('db', 'db_when', 'آخر فحص للقاعدة', 'info', 'من ' . max(1, round((time() - (int)$sc_state['db']['at']) / 60)) . ' دقيقة', 'النتيجة محفوظة (من غير أي بيانات دخول). املا الفورم تاني لو عايز تعيد الفحص.');
} else {
    sc_add('db', 'db_pending', 'قاعدة البيانات', 'unknown', 'لسه ما اتفحصتش — املا الفورم تحت');
}
if ($sc_action === 'mail') sc_check_mail(trim((string)$_POST['mail_to']));

// نتيجة الـ CLI (من آخر تشغيل)
$sc_cli_cmd = sc_guess_cli() . ' ' . __FILE__ . ' --cron >/dev/null 2>&1';
$sc_cli_line = '* * * * * ' . $sc_cli_cmd;
if ($sc_state && !empty($sc_state['results']) && !empty($sc_state['saved_cli'])) {
    $age = time() - (int)$sc_state['saved_cli'];
    foreach ($sc_state['results'] as $r) $SC_R[] = $r;
    if ($sc_state['via'] === 'cron') {
        sc_add('cli', 'cron_seen', 'Cron', $age < 180 ? 'ok' : 'warn', 'آخر تشغيل من cron من ' . ($age < 120 ? $age . ' ثانية' : round($age / 60) . ' دقيقة'),
            $age < 180 ? 'الـ cron شغال كل دقيقة ✓ — امسح سطر الاختبار من Cron Jobs.' : 'مفروض بيشتغل كل دقيقة — اتأكد إن السطر لسه موجود.');
    } else {
        sc_add('cli', 'cron_seen', 'Cron', 'unknown', 'الـ CLI اتفحص يدويًا من ' . round($age / 60) . ' دقيقة — الـ cron نفسه لسه ما اتجرّبش', 'ضيف سطر الاختبار تحت في Cron Jobs.');
    }
} else {
    sc_add('cli', 'cron_seen', 'Cron + بيئة الترمينال (CLI)', 'unknown', 'لسه ما اتفحصش',
        'ضيف سطر الاختبار تحت في cPanel ← Cron Jobs، واستنى دقيقتين، واعمل Reload. أو شغّل من SSH: php ' . basename(__FILE__),
        'المهام المجدولة والطابور والنسخ الاحتياطي كلهم محتاجين cron — من غيره المشروع مش هيشتغل صح.', '', '');
}

// ---------- العرض ----------
$sc_groups = array(
    'web' => '🌐 الويب', 'php' => '🐘 PHP (الويب)', 'fs' => '💾 الملفات والمساحة', 'net' => '🔌 الاتصال بالخارج',
    'tools' => '🧰 الأدوات', 'cli' => '⌨️ الترمينال (CLI) و Cron', 'db' => '🗄️ قاعدة البيانات', 'mail' => '✉️ الإيميل',
);
$sc_count = array('ok' => 0, 'warn' => 0, 'fail' => 0, 'unknown' => 0, 'info' => 0);
foreach ($SC_R as $r) $sc_count[$r['status']]++;
$sc_icon = array('ok' => '✓', 'warn' => '!', 'fail' => '✕', 'info' => 'i', 'unknown' => '?');
$sc_k = htmlspecialchars(SC_ACCESS_KEY, ENT_QUOTES);
$sc_self = htmlspecialchars(strtok($_SERVER['REQUEST_URI'], '?'), ENT_QUOTES);
$sc_rw = sc_prepare_rw();

ob_start();
?>
<div class="hdr">
  <h1>🩺 فاحص السيرفر</h1>
  <p><?= htmlspecialchars(SC_PROJECT) ?> · v<?= SC_VERSION ?> · <?= htmlspecialchars(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') ?> · <?= date('Y-m-d H:i') ?></p>
  <p>بيقفل نفسه: <?= date('Y-m-d H:i', $sc_expires) ?> · ⚠️ امسحه أول ما تخلص</p>
  <div class="sum">
    <span class="pill p-fail">✕ لازم: <?= $sc_count['fail'] ?></span>
    <span class="pill p-warn">! مستحسن: <?= $sc_count['warn'] ?></span>
    <span class="pill p-ok">✓ سليم: <?= $sc_count['ok'] ?></span>
    <span class="pill p-unknown" id="unk">? لسه: <?= $sc_count['unknown'] ?></span>
  </div>
</div>

<?php foreach ($sc_groups as $gk => $gt):
    $rows = array();
    foreach ($SC_R as $r) if ($r['group'] === $gk) $rows[] = $r;
    if (!$rows && $gk !== 'db' && $gk !== 'mail') continue; ?>
<section class="card">
  <h2><?= $gt ?></h2>
  <?php foreach ($rows as $r): ?>
  <div class="row" <?= $r['id'] === 'rewrite' ? 'id="rw-row"' : '' ?>>
    <div class="ic p-<?= $r['status'] ?>"><?= $sc_icon[$r['status']] ?></div>
    <div>
      <div class="t"><?= htmlspecialchars($r['title']) ?></div>
      <div class="v"><?= htmlspecialchars($r['value']) ?></div>
      <?php if ($r['detail']): ?><div class="d"><?= htmlspecialchars($r['detail']) ?></div><?php endif; ?>
      <?php if ($r['impact'] && $r['status'] !== 'ok' && $r['status'] !== 'info'): ?><div class="imp">⬅ بيأثر على: <?= htmlspecialchars($r['impact']) ?></div><?php endif; ?>
      <?php if ($r['fix'] && ($r['status'] === 'fail' || $r['status'] === 'warn')): ?><div class="fix">🔧 <?= htmlspecialchars($r['fix']) ?></div><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>

  <?php if ($gk === 'cli'): ?>
    <p class="note"><b>اختبار الـ cron:</b> cPanel ← Advanced ← Cron Jobs ← <b>Common Settings: Once Per Minute</b> ← وفي خانة <b>Command</b> الصق الأمر ده بالظبط (ده أمر، <b>مش</b> رابط الصفحة) ← Add New Cron Job. استنى دقيقتين واعمل Reload. <b>امسحه بعد ما تشوف النتيجة.</b></p>
    <div style="display:flex;gap:6px;align-items:flex-start"><pre id="cron-cmd" style="flex:1;margin:0"><?= htmlspecialchars($sc_cli_cmd) ?></pre><button type="button" class="btn" onclick="var t=document.getElementById('cron-cmd').textContent;(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){},function(){});this.textContent='✓ اتنسخ'">📋 نسخ الأمر</button></div>
    <p class="note">في الـ crontab (لو بتكتبه بإيدك) السطر الكامل: <code><?= htmlspecialchars($sc_cli_line) ?></code></p>
    <p class="note">أو من SSH: <code>php <?= htmlspecialchars(__FILE__) ?></code> — ولو <code>php</code> طلع CGI جرّب: <code><?= htmlspecialchars(sc_guess_cli()) ?> <?= htmlspecialchars(__FILE__) ?></code></p>
  <?php endif; ?>

  <?php if ($gk === 'db'): ?>
    <?php if (!$sc_db_ran): ?><p class="note">اختياري. البيانات بتتستخدم للفحص بس — <b>مش بتتحفظ</b>.</p><?php endif; ?>
    <form method="post" class="inl" autocomplete="off">
      <input type="hidden" name="key" value="<?= $sc_k ?>"><input type="hidden" name="action" value="db">
      <div><label>Host</label><input name="db_host" value="localhost"></div>
      <div><label>Port</label><input name="db_port" value="3306"></div>
      <div><label>Database</label><input name="db_name" placeholder="account_db"></div>
      <div><label>User</label><input name="db_user" placeholder="account_user"></div>
      <div><label>Password</label><input name="db_pass" type="password" autocomplete="new-password"></div>
      <div><button class="btn">افحص القاعدة</button></div>
    </form>
  <?php endif; ?>

  <?php if ($gk === 'mail'): ?>
    <form method="post" class="inl">
      <input type="hidden" name="key" value="<?= $sc_k ?>"><input type="hidden" name="action" value="mail">
      <div><label>ابعت إيميل تجريبي لـ</label><input name="mail_to" type="email" placeholder="you@example.com"></div>
      <div><button class="btn">ابعت</button></div>
    </form>
  <?php endif; ?>
</section>
<?php endforeach; ?>

<section class="card">
  <h2>📨 رسالة للدعم الفني</h2>
  <p class="note">فيها النقاط الناقصة بس. ابعتها لشركة الاستضافة زي ما هي. (اعمل فحص قاعدة البيانات والـ cron الأول عشان تبقى كاملة.)</p>
  <div class="tabs" style="display:flex;gap:6px;margin-bottom:8px">
    <button type="button" class="on" data-t="en">English</button><button type="button" data-t="ar">عربي</button>
    <span style="flex:1"></span>
    <button type="button" class="btn" id="cp">📋 نسخ</button><button type="button" class="btn" id="dl">⬇️ تحميل</button>
  </div>
  <textarea id="msg-en" dir="ltr" readonly><?= htmlspecialchars(sc_support_message($SC_R, 'en')) ?></textarea>
  <textarea id="msg-ar" dir="rtl" readonly style="display:none"><?= htmlspecialchars(sc_support_message($SC_R, 'ar')) ?></textarea>
</section>

<section class="card">
  <h2>🗑️ خلصت؟</h2>
  <form method="post" onsubmit="return confirm('أمسح الفاحص والملفات المؤقتة؟')">
    <input type="hidden" name="key" value="<?= $sc_k ?>"><input type="hidden" name="action" value="delete">
    <button class="btn btn-red">امسح الفاحص من السيرفر</button>
    <span class="note">بيمسح: <?= htmlspecialchars(basename(__FILE__)) ?> + server-check-state.php + مجلد server-check-rw</span>
  </form>
</section>

<script>
(function(){
  var cur='en';
  document.querySelectorAll('.tabs [data-t]').forEach(function(b){b.onclick=function(){
    cur=b.dataset.t;document.querySelectorAll('.tabs [data-t]').forEach(function(x){x.classList.toggle('on',x===b)});
    document.getElementById('msg-en').style.display=cur==='en'?'':'none';document.getElementById('msg-ar').style.display=cur==='ar'?'':'none';};});
  document.getElementById('cp').onclick=function(){var t=document.getElementById('msg-'+cur);t.select();
    (navigator.clipboard?navigator.clipboard.writeText(t.value):Promise.reject()).then(function(){},function(){document.execCommand('copy')});this.textContent='✓ اتنسخ';};
  document.getElementById('dl').onclick=function(){var t=document.getElementById('msg-'+cur).value;var a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob([t],{type:'text/plain;charset=utf-8'}));a.download='server-check-support-'+cur+'.txt';a.click();};
  // اختبار mod_rewrite من المتصفح (بيعدّي باسورد الحماية تلقائيًا)
  var row=document.getElementById('rw-row');
  if(row){
    var base=location.pathname.replace(/[^\/]*$/,'');
    <?php if (!$sc_rw): ?>set('unknown','مش قادر أعمل مجلد الاختبار (صلاحيات الكتابة).');<?php else: ?>
    fetch(base+'server-check-rw/ping?x='+Date.now(),{credentials:'same-origin',cache:'no-store'})
      .then(function(r){return r.text().then(function(t){return [r.status,t]})})
      .then(function(a){ if(a[1].trim()==='REWRITE_OK') set('ok','شغال ✓'); else set('fail','مش شغال (HTTP '+a[0]+')'); })
      .catch(function(){ set('unknown','الطلب فشل'); });
    <?php endif; ?>
  }
  function set(st,txt){var ic=row.querySelector('.ic');ic.className='ic p-'+st;ic.textContent={ok:'✓',fail:'✕',unknown:'?'}[st];
    row.querySelector('.v').textContent=txt;if(st==='ok'){var i=row.querySelector('.imp'),f=row.querySelector('.fix');if(i)i.remove();if(f)f.remove();}
    var u=document.getElementById('unk');var n=parseInt(u.textContent.replace(/\D/g,''))||0;if(st!=='unknown'&&n>0)u.textContent='? لسه: '+(n-1);}
})();
</script>
<?php
$sc_html = ob_get_clean();
sc_page('Server Check — ' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''), $sc_html);
