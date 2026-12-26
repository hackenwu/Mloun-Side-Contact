<?php

/**
 * 1.4.40 — optional cookie consent banner (Step 3).
 *
 * Runtime checks: the plugin is required and the real sanitizer / renderer /
 * enqueue guard are executed, not grepped.
 */

define('ABSPATH', __DIR__ . '/');

$GLOBALS['__options'] = array();
$GLOBALS['__hooks']   = array();
$GLOBALS['__enq']     = array();
$GLOBALS['__reg']     = array();

function add_action($tag, $fn = '', $prio = 10, $args = 1){ $GLOBALS['__hooks'][] = array($tag, $fn, $prio); }
function add_filter($tag, $fn = '', $prio = 10, $args = 1){ $GLOBALS['__hooks'][] = array($tag, $fn, $prio); }
function apply_filters($h,$v){ return $v; }
function has_action($tag, $fn){ foreach($GLOBALS['__hooks'] as $h){ if($h[0]===$tag && $h[1]===$fn){ return true; } } return false; }

function plugin_dir_path($f){ return dirname($f).'/'; } function plugin_dir_url($f){ return ''; }
function plugins_url($p='',$f=''){ return ''; } function plugin_basename($f){ return ''; }

function get_option($k,$d=false){ return array_key_exists($k,$GLOBALS['__options'])?$GLOBALS['__options'][$k]:$d; }
function update_option($k,$v){ $GLOBALS['__options'][$k]=$v; return true; }

function esc_html($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function esc_attr($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function esc_textarea($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function esc_js($s){ return (string)$s; }
function esc_url($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function esc_url_raw($s){ return trim((string)$s); }

function esc_html__($s,$d=null){ return esc_html($s); } function esc_html_e($s,$d=null){ echo esc_html($s); }
function esc_attr__($s,$d=null){ return esc_attr($s); } function esc_attr_e($s,$d=null){ echo esc_attr($s); }
function __($s,$d=null){ return $s; }
function _n($s,$p,$n,$d=null){ return 1==$n?$s:$p; } function _x($s,$c,$d=null){ return $s; }
function _e($s,$d=null){ echo $s; }

function wp_kses($s,$a){ return $s; }
function sanitize_text_field($s){ return is_string($s)?trim(strip_tags($s)):''; }
function sanitize_textarea_field($s){ return sanitize_text_field($s); }
function sanitize_html_class($c, $fallback=''){ $c = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$c); return $c === '' ? $fallback : $c; }
function sanitize_email($s){ $s=trim((string)$s); return filter_var($s,FILTER_VALIDATE_EMAIL)?$s:''; }
function sanitize_hex_color($s){ $s=trim((string)$s); return preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/',$s)?$s:null; }
function wp_parse_args($a,$d){ if(!is_array($a))$a=array(); return array_merge($d,$a); }
function wp_strip_all_tags($s){ return strip_tags((string)$s); }
function checked($a,$b=true,$e=true){ $r=((string)$a===(string)$b)?' checked="checked"':''; if($e)echo $r; return $r; }
function selected($a,$b=true,$e=true){ $r=((string)$a===(string)$b)?' selected="selected"':''; if($e)echo $r; return $r; }

function wp_register_style($h='',$s=null){ } function wp_enqueue_style($h='',$s=null){ $GLOBALS['__enq'][] = 'style:'.$h; }
function wp_enqueue_script($h=''){ $GLOBALS['__enq'][] = 'script:'.$h; }
function wp_register_script(){} function wp_localize_script(){}
function wp_add_inline_script(){} function wp_add_inline_style($h=''){ $GLOBALS['__enq'][] = 'inline:'.$h; }
function wp_json_encode($d){ return json_encode($d); }
function current_user_can(){ return true; } function settings_errors(){} function submit_button(){}
function wp_nonce_field(){} function settings_fields(){} function admin_url(){ return ''; }
function get_locale(){ return 'zh_CN'; } function absint($v){ return abs(intval($v)); }
function load_plugin_textdomain(){} function is_admin(){ return false; } function remove_all_actions(){}
function add_menu_page(){} function add_submenu_page(){}
function register_setting($group, $name, $args = array()){ $GLOBALS['__reg'][$name] = $args; }
function get_current_screen(){ return null; }
function attachment_url_to_postid($url){ return 0; }
function get_post_meta($id, $key, $single = false){ return ''; }

require $argv[1];
$fail = 0;
function chk($n,$g,$w){ global $fail; $ok=((string)$g===(string)$w); printf("  [%s] %s\n",$ok?'PASS':'FAIL',$n); if(!$ok){echo "        got : ".var_export($g,true)."\n        want: ".var_export($w,true)."\n"; $fail++;} }

/* ============================================================
   1. Defaults + getter
   ============================================================ */

echo "=== 1. DEFAULTS ===\n";

$def = mlsc_cookie_defaults();

chk('defaults helper exists', function_exists('mlsc_cookie_defaults') ? 'yes' : 'no', 'yes');
chk('starts switched off', $def['enabled'], 0);
chk('default position', $def['position'], 'bottom-bar');
chk('default style', $def['style'], 'bar');
chk('default max width', $def['max_width'], 480);
chk('default radius', $def['radius'], 12);
chk('default expiry', $def['expire_days'], 180);
chk('default consent version', $def['version'], 1);
chk('reopen button off by default', $def['reopen_button'], 0);
chk('reopen position default', $def['reopen_pos'], 'bottom-left');
chk('hide on mobile off by default', $def['hide_mobile'], 0);
chk('all seven colour defaults exist',
    ( '' !== $def['bg'] && '' !== $def['fg'] && '' !== $def['link_color'] && '' !== $def['accept_bg']
        && '' !== $def['accept_fg'] && '' !== $def['reject_bg'] && '' !== $def['reject_fg'] ) ? 'yes' : 'no', 'yes');
chk('three category labels exist',
    ( '' !== $def['cat_necessary'] && '' !== $def['cat_analytics'] && '' !== $def['cat_marketing'] ) ? 'yes' : 'no', 'yes');
chk('four button labels exist',
    ( '' !== $def['btn_accept'] && '' !== $def['btn_reject'] && '' !== $def['btn_settings'] && '' !== $def['btn_save'] ) ? 'yes' : 'no', 'yes');

$GLOBALS['__options'] = array();
chk('getter merges over the defaults', mlsc_cookie_get()['position'], 'bottom-bar');

$GLOBALS['__options']['mlsc_cookie'] = array( 'enabled' => 1, 'position' => 'top-bar' );
$got = mlsc_cookie_get();
chk('getter keeps saved values', $got['position'], 'top-bar');
chk('getter fills the keys saved by an older version', isset($got['btn_save']) ? $got['btn_save'] : 'missing', $def['btn_save']);

/* ============================================================
   2. Sanitizer
   ============================================================ */

echo "\n=== 2. SANITIZER ===\n";

$clean = mlsc_cookie_sanitize( array( 'enabled' => '1', 'position' => 'top-bar', 'style' => 'card' ) );
chk('enabled flag kept', $clean['enabled'], 1);
chk('valid position kept', $clean['position'], 'top-bar');
chk('valid style kept', $clean['style'], 'card');

$bad = mlsc_cookie_sanitize( array( 'position' => 'center; background:url(x)', 'style' => 'huge' ) );
chk('bogus position falls back', $bad['position'], 'bottom-bar');
chk('bogus style falls back', $bad['style'], 'bar');

$bad2 = mlsc_cookie_sanitize( array( 'reopen_pos' => 'top-center' ) );
chk('bogus reopen position falls back', $bad2['reopen_pos'], 'bottom-left');

$clr = mlsc_cookie_sanitize( array( 'bg' => 'red', 'fg' => '#123456', 'link_color' => 'javascript:alert(1)' ) );
chk('invalid colour falls back to default', $clr['bg'], $def['bg']);
chk('valid hex colour is kept', $clr['fg'], '#123456');
chk('non-hex link colour falls back', $clr['link_color'], $def['link_color']);

$num = mlsc_cookie_sanitize( array( 'radius' => '500', 'max_width' => '10' ) );
chk('radius is clamped to 40', $num['radius'], 40);
chk('max width is clamped to 260', $num['max_width'], 260);

$num2 = mlsc_cookie_sanitize( array( 'radius' => 'abc', 'max_width' => '' ) );
chk('garbage radius falls back to default', $num2['radius'], 12);
chk('empty max width falls back to default', $num2['max_width'], 480);

$exp = mlsc_cookie_sanitize( array( 'expire_days' => '0' ) );
chk('zero expiry falls back to 180', $exp['expire_days'], 180);
$exp2 = mlsc_cookie_sanitize( array( 'expire_days' => '99999' ) );
chk('expiry is clamped to 3650', $exp2['expire_days'], 3650);
$exp3 = mlsc_cookie_sanitize( array( 'expire_days' => 'nope' ) );
chk('garbage expiry falls back', $exp3['expire_days'], 180);

$ver = mlsc_cookie_sanitize( array( 'version' => '-3' ) );
chk('version below 1 falls back to 1', $ver['version'], 1);
$ver2 = mlsc_cookie_sanitize( array( 'version' => '7' ) );
chk('version is kept', $ver2['version'], 7);

$txt = mlsc_cookie_sanitize( array( 'title' => '  <b>Cookies</b>  ', 'body' => '', 'btn_accept' => '' ) );
chk('title is sanitised', $txt['title'], 'Cookies');
chk('empty body falls back to the default', $txt['body'], $def['body']);
chk('empty button label falls back to the default', $txt['btn_accept'], $def['btn_accept']);

$url = mlsc_cookie_sanitize( array( 'policy_url' => '  /privacy-policy/  ' ) );
chk('policy url is trimmed', $url['policy_url'], '/privacy-policy/');

$off = mlsc_cookie_sanitize( array() );
chk('checkboxes absent mean off',
    ( 0 === $off['enabled'] && 0 === $off['reopen_button'] && 0 === $off['hide_mobile'] ) ? 'yes' : 'no', 'yes');

/* ============================================================
   3. Markup + render
   ============================================================ */

echo "\n=== 3. RENDER ===\n";

$GLOBALS['__options']['mlsc_cookie'] = array( 'enabled' => 0 );
ob_start(); mlsc_cookie_render(); $empty = ob_get_clean();
chk('disabled banner prints nothing', $empty, '');

$GLOBALS['__options']['mlsc_cookie'] = array(
    'enabled' => 1, 'position' => 'bottom-right', 'style' => 'card',
    'title' => 'We value your privacy', 'body' => 'Cookie text here',
    'btn_accept' => 'Accept all', 'btn_reject' => 'Essential only',
    'btn_settings' => 'Customize', 'btn_save' => 'Save choices',
    'cat_necessary' => 'Strictly necessary', 'cat_analytics' => 'Analytics', 'cat_marketing' => 'Marketing',
    'policy_url' => 'https://example.com/privacy', 'link_label' => 'Cookie Policy',
    'bg' => '#fff', 'fg' => '#111111', 'radius' => '10', 'max_width' => '420',
    'version' => '3', 'expire_days' => '90',
);
ob_start(); mlsc_cookie_render(); $h = ob_get_clean();

chk('banner wrapper printed', false !== strpos($h, 'class="mlsc-cookie ') ? 'yes' : 'no', 'yes');
chk('position class printed', false !== strpos($h, 'mlsc-cookie-pos-bottom-right') ? 'yes' : 'no', 'yes');
chk('style class printed', false !== strpos($h, 'mlsc-cookie-style-card') ? 'yes' : 'no', 'yes');
chk('banner starts hidden (no visible class)', false === strpos($h, 'mlsc-cookie-visible') ? 'yes' : 'no', 'yes');
chk('version travels in a data attribute', false !== strpos($h, 'data-version="3"') ? 'yes' : 'no', 'yes');
chk('expiry travels in a data attribute', false !== strpos($h, 'data-expire="90"') ? 'yes' : 'no', 'yes');
chk('hide-mobile attribute is 0 by default', false !== strpos($h, 'data-hide-mobile="0"') ? 'yes' : 'no', 'yes');
chk('title escaped into the markup', false !== strpos($h, '>We value your privacy<') ? 'yes' : 'no', 'yes');
chk('body escaped into the markup', false !== strpos($h, 'Cookie text here') ? 'yes' : 'no', 'yes');
chk('policy link rendered', false !== strpos($h, 'class="mlsc-cookie-link" href="https://example.com/privacy"') ? 'yes' : 'no', 'yes');
chk('policy link opens safely', false !== strpos($h, 'target="_blank" rel="noopener"') ? 'yes' : 'no', 'yes');
chk('accept button uses the data hook', false !== strpos($h, 'data-mlsc-cookie="accept"') ? 'yes' : 'no', 'yes');
chk('reject button uses the data hook', false !== strpos($h, 'data-mlsc-cookie="reject"') ? 'yes' : 'no', 'yes');
chk('customize button uses the data hook', false !== strpos($h, 'data-mlsc-cookie="customize"') ? 'yes' : 'no', 'yes');
chk('save button uses the data hook', false !== strpos($h, 'data-mlsc-cookie="save"') ? 'yes' : 'no', 'yes');
chk('necessary checkbox is locked on', false !== strpos($h, 'type="checkbox" checked disabled') ? 'yes' : 'no', 'yes');
chk('analytics checkbox is a preference input', false !== strpos($h, 'data-mlsc-pref="analytics"') ? 'yes' : 'no', 'yes');
chk('marketing checkbox is a preference input', false !== strpos($h, 'data-mlsc-pref="marketing"') ? 'yes' : 'no', 'yes');
chk('preferences panel starts hidden', false !== strpos($h, 'class="mlsc-cookie-prefs" hidden') ? 'yes' : 'no', 'yes');
chk('colour variables are inlined', false !== strpos($h, '--mlsc-ck-bg:#fff;') ? 'yes' : 'no', 'yes');
chk('radius clamp reaches the inline style', false !== strpos($h, '--mlsc-ck-radius:10px;') ? 'yes' : 'no', 'yes');
chk('max width reaches the inline style', false !== strpos($h, '--mlsc-ck-maxw:420px;') ? 'yes' : 'no', 'yes');
chk('banner exposes its position for the offset script', false !== strpos($h, 'data-position="bottom-right"') ? 'yes' : 'no', 'yes');

// No policy url -> no link, and markup must stay escaped against injection.
$GLOBALS['__options']['mlsc_cookie'] = array(
    'enabled' => 1, 'title' => '<script>alert(1)</script>', 'policy_url' => '', 'hide_mobile' => 1,
);
ob_start(); mlsc_cookie_render(); $h2 = ob_get_clean();
chk('no policy url means no policy link', false === strpos($h2, 'mlsc-cookie-link') ? 'yes' : 'no', 'yes');
chk('title markup is escaped', false === strpos($h2, '<script>') ? 'yes' : 'no', 'yes');
chk('hide-mobile flag reaches the markup', false !== strpos($h2, 'data-hide-mobile="1"') ? 'yes' : 'no', 'yes');
chk('hide-mobile adds its class', false !== strpos($h2, 'mlsc-cookie-hide-mobile') ? 'yes' : 'no', 'yes');

// Preview mode must be visible straight away (no script runs inside the canvas).
$prev = mlsc_cookie_markup( array( 'enabled' => 1, 'position' => 'bottom-bar' ), true );
chk('preview markup is visible before any script runs', false !== strpos($prev, 'mlsc-cookie-visible') ? 'yes' : 'no', 'yes');

// Reopen button
$GLOBALS['__options']['mlsc_cookie'] = array( 'enabled' => 1, 'reopen_button' => 1, 'reopen_pos' => 'bottom-right' );
ob_start(); mlsc_cookie_render(); $h3 = ob_get_clean();
chk('reopen button printed when enabled', false !== strpos($h3, 'class="mlsc-cookie-reopen mlsc-cookie-reopen-bottom-right"') ? 'yes' : 'no', 'yes');
chk('reopen button starts hidden', false !== strpos($h3, 'data-mlsc-cookie="open"') && false !== strpos($h3, ' hidden>') ? 'yes' : 'no', 'yes');
chk('reopen control is an anchor, not a button', ( false !== strpos( $h3, '<a href="#" role="button" class="mlsc-cookie-reopen' ) && false === strpos( $h3, '<button type="button" class="mlsc-cookie-reopen' ) ) ? 'yes' : 'no', 'yes');
chk('reopen anchor is closed properly', false !== strpos( $h3, '</svg></a>' ) ? 'yes' : 'no', 'yes');
$GLOBALS['__options']['mlsc_cookie'] = array( 'enabled' => 1, 'reopen_button' => 0 );
ob_start(); mlsc_cookie_render(); $h4 = ob_get_clean();
chk('reopen button absent when disabled', false === strpos($h4, 'mlsc-cookie-reopen') ? 'yes' : 'no', 'yes');

/* ============================================================
   4. Hooks, head script, enqueue guard, settings registration
   ============================================================ */

echo "\n=== 4. WIRING ===\n";

chk('banner renders from wp_footer', has_action('wp_footer', 'mlsc_cookie_render') ? 'yes' : 'no', 'yes');
chk('consent default runs in wp_head', has_action('wp_head', 'mlsc_cookie_head_script') ? 'yes' : 'no', 'yes');

$GLOBALS['__options']['mlsc_cookie'] = array( 'enabled' => 0 );
ob_start(); mlsc_cookie_head_script(); $headOff = trim(ob_get_clean());
chk('no consent script while the banner is off', $headOff, '');

$GLOBALS['__options']['mlsc_cookie'] = array( 'enabled' => 1 );
ob_start(); mlsc_cookie_head_script(); $headOn = ob_get_clean();
chk('consent default script printed', false !== strpos($headOn, "g( 'consent', 'default'") ? 'yes' : 'no', 'yes');
chk('all four consent signals start denied',
    ( false !== strpos($headOn, 'analytics_storage: \'denied\'') && false !== strpos($headOn, 'ad_storage: \'denied\'')
        && false !== strpos($headOn, 'ad_user_data: \'denied\'') && false !== strpos($headOn, 'ad_personalization: \'denied\'' ) ) ? 'yes' : 'no', 'yes');
chk('dataLayer is initialised', false !== strpos($headOn, 'window.dataLayer = window.dataLayer || []') ? 'yes' : 'no', 'yes');

// Enqueue guard: the shared stylesheet/script must load when the banner is on even with no channel.
$GLOBALS['__options']['mlsc_options'] = array( 'items' => array() );
$GLOBALS['__options']['mlsc_cookie']  = array( 'enabled' => 0 );
$GLOBALS['__enq'] = array();
mlsc_enqueue_frontend_assets();
chk('no assets with no channel and no banner', in_array('style:mlsc-frontend', $GLOBALS['__enq']) ? 'loaded' : 'none', 'none');

$GLOBALS['__options']['mlsc_cookie'] = array( 'enabled' => 1 );
$GLOBALS['__enq'] = array();
mlsc_enqueue_frontend_assets();
chk('stylesheet loads for the banner alone', in_array('style:mlsc-frontend', $GLOBALS['__enq']) ? 'loaded' : 'none', 'loaded');
chk('script loads for the banner alone', in_array('script:mlsc-frontend', $GLOBALS['__enq']) ? 'loaded' : 'none', 'loaded');

mlsc_register_settings();
chk('cookie option registered', isset($GLOBALS['__reg']['mlsc_cookie']) ? 'yes' : 'no', 'yes');
chk('cookie option uses its own sanitizer', $GLOBALS['__reg']['mlsc_cookie']['sanitize_callback'], 'mlsc_cookie_sanitize');
chk('widget option still registered', isset($GLOBALS['__reg']['mlsc_options']) ? 'yes' : 'no', 'yes');

/* ============================================================
   5. Frontend assets: the JS/CSS the banner depends on
   ============================================================ */

echo "\n=== 5. ASSETS ===\n";

$dir = dirname($argv[1]);
$js  = file_get_contents($dir . '/assets/js/frontend.js');
$css = file_get_contents($dir . '/assets/css/frontend.css');

chk('script stores the choice under mlsc_consent', false !== strpos($js, "COOKIE_CONSENT_NAME = 'mlsc_consent'") ? 'yes' : 'no', 'yes');
chk('script writes a SameSite=Lax cookie', false !== strpos($js, 'SameSite=Lax') ? 'yes' : 'no', 'yes');
chk('script supports Customize toggling', false !== strpos($js, "'customize' === action") ? 'yes' : 'no', 'yes');
chk('script emits the mlsc:consent event', false !== strpos($js, "new CustomEvent('mlsc:consent'") ? 'yes' : 'no', 'yes');
chk('script forwards Consent Mode v2', false !== strpos($js, "window.gtag('consent', 'update'") ? 'yes' : 'no', 'yes');
chk('script shifts the contact bar with the banner height', false !== strpos($js, '--mlsc-cookie-h') ? 'yes' : 'no', 'yes');
chk('bar bottom is read with the open class off', false !== strpos($js, "root.classList.remove('mlsc-cookie-open')") ? 'yes' : 'no', 'yes');
chk('banner stacks above floating widgets', false !== strpos($css, 'z-index: 999999;') ? 'yes' : 'no', 'yes');
chk('banner no longer reserves page padding (no blank band under the footer)', false === strpos($js, 'height += cookieVisibleHeight()') ? 'yes' : 'no', 'yes');
chk('script initialises the banner on boot', false !== strpos($js, 'initCookieBanner();') ? 'yes' : 'no', 'yes');
chk('reopen placement cannot be overridden by theme CSS', preg_match( '/\.mlsc-cookie-reopen \{[^}]*position:\s*fixed\s*!important/s', $css ) ? 'yes' : 'no', 'yes');
chk('reopen offsets carry !important', preg_match( '/\.mlsc-cookie-reopen-bottom-left \{\s*left:\s*16px\s*!important/', $css ) ? 'yes' : 'no', 'yes');
chk('reopen click does not jump to the top', preg_match( '/if \(reopen\).*?addEventListener\(\s*.click.,\s*function \(event\)[^}]*preventDefault\(\);[^}]*showBanner\(\);/s', $js ) ? 'yes' : 'no', 'yes');
chk('phone bottom bar: notice sits above the bar', false !== strpos($js, 'mlsc-cookie-abovebar') ? 'yes' : 'no', 'yes');
chk('phone bottom bar detected through isPhoneBottomBar', false !== strpos($js, 'isPhoneBottomBar(bar)') ? 'yes' : 'no', 'yes');
chk('above-bar CSS rule exists', false !== strpos($css, 'html.mlsc-cookie-abovebar .mlsc-cookie:not(.mlsc-cookie-pos-top-bar)') ? 'yes' : 'no', 'yes');
chk('mobile text block sizes to its content', false !== strpos($css, '.mlsc-cookie-text {') && false !== strpos($css, 'flex: 0 0 auto;') ? 'yes' : 'no', 'yes');
chk('admin.js carries the step on the form referer', false !== strpos(file_get_contents($dir . '/admin/admin.js'), '_wp_http_referer') ? 'yes' : 'no', 'yes');
chk('admin.js rewrites the step parameter', false !== strpos(file_get_contents($dir . '/admin/admin.js'), 'function withStep') ? 'yes' : 'no', 'yes');
chk('settings page reads ?step=', false !== strpos(file_get_contents($dir . '/mloun-side-contact.php'), "isset( \$_GET['step'] )") ? 'yes' : 'no', 'yes');
chk('banner CSS exists', false !== strpos($css, '.mlsc-cookie {') ? 'yes' : 'no', 'yes');
chk('bar offset rule exists', false !== strpos($css, 'html.mlsc-cookie-open .mlsc:not(.mlsc-centered)') ? 'yes' : 'no', 'yes');
chk('centered rail rule exists', false !== strpos($css, 'html.mlsc-cookie-open .mlsc.mlsc-centered') ? 'yes' : 'no', 'yes');
chk('all four positions styled',
    ( false !== strpos($css, '.mlsc-cookie-pos-bottom-bar') && false !== strpos($css, '.mlsc-cookie-pos-top-bar')
        && false !== strpos($css, '.mlsc-cookie-pos-bottom-left') && false !== strpos($css, '.mlsc-cookie-pos-bottom-right') ) ? 'yes' : 'no', 'yes');
chk('all three styles styled',
    ( false !== strpos($css, '.mlsc-cookie-style-card') && false !== strpos($css, '.mlsc-cookie-style-minimal') ) ? 'yes' : 'no', 'yes');
chk('mobile rules exist', false !== strpos($css, '.mlsc-cookie.mlsc-cookie-hide-mobile') ? 'yes' : 'no', 'yes');
chk('banner does not lock scrolling (no fixed full-screen overlay)',
    false === strpos($css, '.mlsc-cookie-overlay') ? 'yes' : 'no', 'yes');

echo "\nFAIL: $fail\n";
exit($fail > 0 ? 1 : 0);
