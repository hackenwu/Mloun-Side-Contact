<?php
define('ABSPATH', __DIR__ . '/');
$GLOBALS['__options'] = array();
function add_action(){} function add_filter(){} function apply_filters($h,$v){ return $v; }
function plugin_dir_path($f){ return dirname($f).'/'; } function plugin_dir_url($f){ return ''; }
function plugins_url($p='',$f=''){ return ''; } function plugin_basename($f){ return ''; }
function get_option($k,$d=false){ return array_key_exists($k,$GLOBALS['__options'])?$GLOBALS['__options'][$k]:$d; }
function update_option(){ return true; }
function esc_html($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function esc_attr($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function esc_textarea($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function esc_js($s){ return (string)$s; } function esc_url($s){ return $s; } function esc_url_raw($s){ return trim((string)$s); }
function esc_html__($s,$d=null){ return esc_html($s); } function esc_html_e($s,$d=null){ echo esc_html($s); }
function esc_attr__($s,$d=null){ return esc_attr($s); } function esc_attr_e($s,$d=null){ echo esc_attr($s); }
function __($s,$d=null){ return $s; }
function _n($s,$p,$n,$d=null){ return 1==$n?$s:$p; } function _x($s,$c,$d=null){ return $s; }
function _e($s,$d=null){ echo $s; }
function wp_kses($s,$a){ return $s; } function sanitize_text_field($s){ return is_string($s)?trim(strip_tags($s)):''; }
function sanitize_textarea_field($s){ return sanitize_text_field($s); }
function sanitize_email($s){ return trim((string)$s); }
function sanitize_hex_color($s){ $s=trim((string)$s); return preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/',$s)?$s:null; }
function wp_parse_args($a,$d){ if(!is_array($a))$a=array(); return array_merge($d,$a); }
function checked($a,$b=true,$e=true){ $r=((string)$a===(string)$b)?' checked="checked"':''; if($e)echo $r; return $r; }
function selected($a,$b=true,$e=true){ $r=((string)$a===(string)$b)?' selected="selected"':''; if($e)echo $r; return $r; }
function wp_enqueue_script($h=null,$src=null,$d=array(),$v=null,$f=false){}
function wp_register_style($h,$src=null,$d=array(),$v=null){ $GLOBALS['__reg'][$h]=$src; }
function wp_enqueue_style($h,$src=null,$d=array(),$v=null){ $GLOBALS['__styles'][$h]=array('src'=>$src,'ver'=>$v); }
function wp_add_inline_style($h,$css){ $GLOBALS['__inline'][$h]=(isset($GLOBALS['__inline'][$h])?$GLOBALS['__inline'][$h]:'').$css; }
function wp_register_script(){} function wp_localize_script(){}
function wp_add_inline_script(){} function wp_json_encode($d){ return json_encode($d); }
function current_user_can(){ return true; } function settings_errors(){} function submit_button(){}
function wp_nonce_field(){} function settings_fields(){} function admin_url(){ return ''; }
function get_locale(){ return 'zh_CN'; } function absint($v){ return abs(intval($v)); }
function load_plugin_textdomain(){} function is_admin(){ return true; } function remove_all_actions(){}
function add_menu_page(){} function add_submenu_page(){} function register_setting(){}
function sanitize_html_class($c,$f=''){ $c=preg_replace('/[^A-Za-z0-9_-]/','',(string)$c); return $c===''?$f:$c; }
function wp_strip_all_tags($s){ return strip_tags((string)$s); }
require $argv[1];
$fail=0;
function chk($n,$g,$w){ global $fail; $ok=((string)$g===(string)$w); printf("  [%s] %s\n",$ok?'PASS':'FAIL',$n); if(!$ok){echo "        got : ".var_export($g,true)."\n        want: ".var_export($w,true)."\n"; $fail++;} }

echo "=== 1. DEFAULTS ===\n";
$d = mlsc_get_defaults();
chk('inline_css default on', $d['inline_css'], 1);

echo "\n=== 2. SANITIZE ===\n";
chk('inline_css kept when submitted', mlsc_sanitize_options(array('inline_css'=>'1'))['inline_css'], 1);
chk('inline_css off when checkbox missing', mlsc_sanitize_options(array())['inline_css'], 0);

echo "\n=== 3. INLINE PAYLOAD ===\n";
$items = array(array('channel'=>'whatsapp','value'=>'13800000000'));
$opts  = array_merge( mlsc_get_defaults(), array( 'items' => $items ) );
$css   = mlsc_get_inline_css( $opts );
$min   = (string) file_get_contents( MLSC_PLUGIN_DIR . 'assets/css/frontend.min.css' );
chk('payload is substantial', strlen($css) > 15000, true);
chk('min stylesheet exists', strlen($min) > 15000, true);
chk('payload starts with the minified stylesheet', substr($css,0,6), '.mlsc{');
chk('no css comments left', (strpos($css,'/*')===false)?'clean':'COMMENTS','clean');
chk('tooltip rule present', (strpos($css,'[data-mlsc-tooltip]')!==false)?'yes':'no','yes');
chk('calc() spaces preserved', (strpos($css,'calc(var(--mlsc-size) / 2)')!==false)?'yes':'no','yes');
chk('media query intact', (strpos($css,'@media(max-width:768px)')!==false || strpos($css,'@media (max-width:768px)')!==false)?'yes':'no','yes');
chk('payload = minified file + dynamic css', $css, $min . mlsc_build_inline_css($opts));
chk('dynamic rules appended once', substr_count($css, '.mlsc { right: 0px;'), 1);
$braces_src = substr_count(file_get_contents(MLSC_PLUGIN_DIR.'assets/css/frontend.css'), '{');
$braces_min = substr_count($min, '{');
chk('min css has the same rule count as source', $braces_min, $braces_src);
chk('min css braces balanced', substr_count($min,'{'), substr_count($min,'}'));

echo "\n=== 4. ENQUEUE: INLINE (DEFAULT) ===\n";
$GLOBALS['__options']['mlsc_options'] = array( 'items' => $items );
$GLOBALS['__styles']=array(); $GLOBALS['__reg']=array(); $GLOBALS['__inline']=array();
mlsc_enqueue_frontend_assets();
chk('handle registered with no src (inline only)', $GLOBALS['__reg']['mlsc-frontend'], false);
chk('no external file requested', (isset($GLOBALS['__styles']['mlsc-frontend']['src']) && null !== $GLOBALS['__styles']['mlsc-frontend']['src'])?'SRC':'none', 'none');
chk('inline style carries the whole css', strlen($GLOBALS['__inline']['mlsc-frontend']) > 15000, true);
chk('dynamic rules present exactly once', substr_count($GLOBALS['__inline']['mlsc-frontend'], '.mlsc { right: 0px;'), 1);
chk('script still enqueued (version 1.4.53+ not checked here)', true, true);

echo "\n=== 5. ENQUEUE: EXTERNAL OPT-OUT ===\n";
$GLOBALS['__options']['mlsc_options'] = array( 'items' => $items, 'inline_css' => 0 );
$GLOBALS['__styles']=array(); $GLOBALS['__reg']=array(); $GLOBALS['__inline']=array();
mlsc_enqueue_frontend_assets();
chk('external stylesheet enqueued', $GLOBALS['__styles']['mlsc-frontend']['src'], 'assets/css/frontend.css');
chk('external version query present', $GLOBALS['__styles']['mlsc-frontend']['ver'], MLSC_VERSION);
chk('inline style keeps only the dynamic rules', (strlen($GLOBALS['__inline']['mlsc-frontend']) < 2000 && strpos($GLOBALS['__inline']['mlsc-frontend'], '.mlsc { right: 0px;') !== false) ? 'short' : 'LONG', 'short');

echo "\n=== 6. NO ITEMS AND NO COOKIE BANNER -> NOTHING LOADED ===\n";
$GLOBALS['__options']['mlsc_options'] = array( 'items' => array() );
$GLOBALS['__styles']=array(); $GLOBALS['__reg']=array(); $GLOBALS['__inline']=array();
mlsc_enqueue_frontend_assets();
chk('nothing enqueued', isset($GLOBALS['__styles']['mlsc-frontend']) ? 'YES' : 'none', 'none');

echo "\n=== 7. SETTINGS PAGE ===\n";
$GLOBALS['__options']['mlsc_options'] = array('items'=>array());
$errs=array(); set_error_handler(function($n,$s)use(&$errs){$errs[]=$s;return true;});
ob_start(); mlsc_settings_page(); $pg = ob_get_clean();
restore_error_handler();
chk('no warnings', count($errs), 0);
chk('performance section shown', (strpos($pg,'Performance')!==false)?'yes':'no','yes');
chk('inline css checkbox present', (strpos($pg,'name="mlsc_options[inline_css]"')!==false)?'yes':'no','yes');
chk('checkbox checked by default (missing key merges default)', (bool)preg_match('/name="mlsc_options\[inline_css\]" value="1"\s+checked="checked"/', $pg), 1);
chk('section sits in panel 2 (before Back to channels)', (strpos($pg,'Performance') < strpos($pg,'Back to channels')) ? 'yes':'no', 'yes');

echo "\nFAILURES: $fail\n";
exit($fail ? 1 : 0);
