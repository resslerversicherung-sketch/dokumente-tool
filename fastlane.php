<?php
if (!defined('ABSPATH')) exit;
// FAST LANE – Anmeldeseite für potenzielle Flottenkunden (Muster: /fast-lane-muster/)

function efv_fl_pfade() { return ['fast-lane-muster']; } // nach Freigabe: 'fast-lane' ergänzen

add_action('template_redirect', function () {
  $p = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
  if (!in_array($p, efv_fl_pfade(), true)) return;
  global $wp_query; if ($wp_query) { $wp_query->is_404 = false; }
  status_header(200); nocache_headers();
  header('Content-Type: text/html; charset=utf-8');
  echo efv_fl_html($p === 'fast-lane-muster');
  exit;
}, 1);

add_action('rest_api_init', function () {
  register_rest_route('efv/v1', '/fastlane', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => 'efv_fl_anmeldung']);
});

add_action('rest_api_init', function () {
  register_rest_route('efv/v1', '/fastlane-check', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => 'efv_fl_check']);
});
function efv_fl_check(WP_REST_Request $r) {
  if ((string) $r->get_param('website') !== '') return ['ok' => true];
  $ip = md5((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
  if (get_transient('efv_flc_' . $ip)) return new WP_REST_Response(['error' => 'Bitte einen Moment warten und erneut senden.'], 429);
  $f = [];
  foreach (['firma' => 120, 'name' => 120, 'email' => 160, 'telefon' => 60] as $k => $max) $f[$k] = mb_substr(trim(sanitize_text_field((string) $r->get_param($k))), 0, $max);
  if ($f['firma'] === '' || $f['name'] === '' || !is_email($f['email']) || !$r->get_param('dsgvo'))
    return new WP_REST_Response(['error' => 'Bitte Firma, Name, E-Mail ausfüllen und dem Datenschutz zustimmen.'], 400);
  if (!function_exists('efvs_store_file')) return new WP_REST_Response(['error' => 'Upload derzeit nicht möglich.'], 500);
  $fp = $r->get_file_params(); $s = efvs_settings(); $links = ''; $n = 0; $ordner = 'fastlane-check/' . gmdate('Ymd-His') . '-' . sanitize_title($f['firma']);
  $erlaubt = ['pdf', 'xlsx', 'xls', 'csv', 'jpg', 'jpeg', 'png', 'heic', 'doc', 'docx', 'zip'];
  foreach (['renta' => 'Schadenrenta', 'esa' => 'Einzelschadenaufstellung', 'fuhrpark' => 'Fuhrparkliste'] as $key => $lab) {
    if (empty($fp[$key])) continue; $x = $fp[$key];
    $names = (array) $x['name']; $tmps = (array) $x['tmp_name']; $sizes = (array) $x['size']; $types = (array) $x['type']; $errs = (array) $x['error'];
    foreach ($names as $i => $nm) {
      if (!empty($errs[$i]) || empty($sizes[$i])) continue;
      $ext = strtolower(pathinfo($nm, PATHINFO_EXTENSION));
      if (!in_array($ext, $erlaubt, true)) return new WP_REST_Response(['error' => 'Dateityp nicht erlaubt: ' . $nm], 400);
      try { $sf = efvs_store_file(0, ['name' => $nm, 'size' => (int) $sizes[$i], 'tmp' => $tmps[$i], 'type' => $types[$i]], 'fastlane', $lab . ' - ', 25 * 1024 * 1024, $ordner); }
      catch (Exception $e) { return new WP_REST_Response(['error' => $e->getMessage()], 400); }
      if ($sf) { $n++; $links .= '• <a href="' . esc_url(efvs_datei_link($s, $sf['id'], 30)) . '">' . esc_html($sf['name']) . '</a><br>'; }
    }
  }
  if (!$n) return new WP_REST_Response(['error' => 'Bitte mindestens eine Datei hochladen.'], 400);
  set_transient('efv_flc_' . $ip, 1, 30);
  $l = (array) get_option('efv_fastlane_checks', []); $l[] = $f + ['zeit' => current_time('Y-m-d H:i'), 'dateien' => $n, 'ordner' => $ordner]; update_option('efv_fastlane_checks', $l, false);
  $info = '<table style="border-collapse:collapse;width:100%;font-size:14px">';
  foreach (['firma' => 'Firma', 'name' => 'Ansprechpartner', 'email' => 'E-Mail', 'telefon' => 'Telefon'] as $k => $t) if ($f[$k] !== '') $info .= '<tr><td style="padding:7px 10px;border-bottom:1px solid #eee;color:#6e6e73;width:40%">' . $t . '</td><td style="padding:7px 10px;border-bottom:1px solid #eee"><b>' . esc_html($f[$k]) . '</b></td></tr>';
  $info .= '</table>';
  efvs_send_mail($s, ['to' => 'info@ergoflottenversicherung.de', 'subject' => 'FAST LANE: Statistik-Check angefragt – ' . $f['firma'] . ' (' . $n . ' Dateien)',
    'html' => efvs_mail_html($s, 'Neuer kostenloser Statistik-Check', 'Eine Firma hat Unterlagen für den kostenlosen Statistik-Check hochgeladen:<br><br>' . $info . '<br><b>Dateien</b> (Links 30 Tage gültig):<br>' . $links . '<br>Bitte Statistikseite als Muster erstellen und dem Interessenten vorstellen.', null, '', '', 'ergoflottenversicherung.de – FAST LANE')]);
  efvs_send_mail($s, ['to' => $f['email'], 'subject' => 'Ihr kostenloser Statistik-Check – Unterlagen erhalten',
    'html' => efvs_mail_html($s, 'Danke, ' . $f['name'] . '!', 'wir haben Ihre Unterlagen für die <b>' . esc_html($f['firma']) . '</b> erhalten (' . $n . ' Datei' . ($n > 1 ? 'en' : '') . ').<br><br>Wir analysieren Ihre Flotte <b>komplett kostenlos</b> und melden uns mit Ihrer persönlichen Auswertung – inklusive Schadenquote, teuersten Schadenarten und konkreten Spartipps.<br><br>Fragen? <b>+49 251 9811572385</b>', home_url('/'), 'ergoflottenversicherung.de', '', 'ERGO Flottenversicherung – Kevin Ressler & Thomas Angermaier')]);
  return ['ok' => true];
}

function efv_fl_anmeldung(WP_REST_Request $r) {
  $b = (array) $r->get_json_params();
  if (!empty($b['website'])) return ['ok' => true]; // Honeypot
  $ip = md5((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
  if (get_transient('efv_fl_' . $ip)) return new WP_REST_Response(['error' => 'Bitte einen Moment warten und erneut senden.'], 429);
  $f = [];
  foreach (['firma' => 120, 'name' => 120, 'email' => 160, 'telefon' => 60, 'plz' => 60, 'fahrzeuge' => 20, 'arten' => 200, 'versicherer' => 120, 'ablauf' => 40, 'rueckruf' => 60, 'nachricht' => 2000] as $k => $max)
    $f[$k] = mb_substr(trim(sanitize_textarea_field((string) ($b[$k] ?? ''))), 0, $max);
  if ($f['firma'] === '' || $f['name'] === '' || !is_email($f['email']) || $f['telefon'] === '' || empty($b['dsgvo']))
    return new WP_REST_Response(['error' => 'Bitte Firma, Ansprechpartner, E-Mail, Telefon ausfüllen und dem Datenschutz zustimmen.'], 400);
  set_transient('efv_fl_' . $ip, 1, 30);
  $f['zeit'] = current_time('Y-m-d H:i'); $f['quelle'] = !empty($b['muster']) ? 'Muster' : 'Live';
  $l = (array) get_option('efv_fastlane_anmeldungen', []); $l[] = $f; update_option('efv_fastlane_anmeldungen', $l, false);
  $lab = ['firma' => 'Firma', 'name' => 'Ansprechpartner', 'email' => 'E-Mail', 'telefon' => 'Telefon', 'plz' => 'PLZ / Ort', 'fahrzeuge' => 'Anzahl Fahrzeuge', 'arten' => 'Fahrzeugarten', 'versicherer' => 'Aktueller Versicherer', 'ablauf' => 'Hauptfälligkeit', 'rueckruf' => 'Rückruf gewünscht', 'nachricht' => 'Nachricht', 'quelle' => 'Quelle'];
  $rows = '';
  foreach ($lab as $k => $t) if ($f[$k] !== '') $rows .= '<tr><td style="padding:7px 10px;border-bottom:1px solid #eee;color:#6e6e73;width:42%">' . esc_html($t) . '</td><td style="padding:7px 10px;border-bottom:1px solid #eee"><b>' . nl2br(esc_html($f[$k])) . '</b></td></tr>';
  $tab = '<table style="border-collapse:collapse;width:100%;font-size:14px">' . $rows . '</table>';
  if (function_exists('efvs_send_mail') && function_exists('efvs_mail_html')) {
    $s = efvs_settings();
    efvs_send_mail($s, ['to' => 'info@ergoflottenversicherung.de', 'subject' => 'FAST LANE: Neue Anmeldung – ' . $f['firma'] . ($f['fahrzeuge'] ? ' (' . $f['fahrzeuge'] . ' Fahrzeuge)' : '') . ($f['quelle'] === 'Muster' ? ' [Muster]' : ''),
      'html' => efvs_mail_html($s, 'Neue FAST-LANE-Anmeldung', 'Eine Firma hat sich über die FAST-LANE-Seite angemeldet:<br><br>' . $tab, null, '', '', 'ergoflottenversicherung.de – FAST LANE')]);
    efvs_send_mail($s, ['to' => $f['email'], 'subject' => 'Ihre Anmeldung zur ERGO FAST LANE',
      'html' => efvs_mail_html($s, 'Danke, ' . $f['name'] . '!', 'vielen Dank für Ihre Anmeldung zur <b>ERGO FAST LANE</b> für die <b>' . esc_html($f['firma']) . '</b>.<br><br>Ihr persönlicher Flottenspezialist meldet sich in Kürze bei Ihnen. Damit wir Ihr Angebot schnell erstellen können, halten Sie bitte bereit:<br><br>• aktuelle Fuhrparkliste<br>• Schadenrenta / Schadenstatistik der letzten Jahre<br>• aktuelle Beitragsrechnung<br><br>Fragen? Rufen Sie uns an: <b>+49 251 9811572385</b>', home_url('/'), 'ergoflottenversicherung.de', '', 'ERGO Flottenversicherung – Kevin Ressler & Thomas Angermaier')]);
  } else {
    wp_mail('info@ergoflottenversicherung.de', 'FAST LANE: Neue Anmeldung – ' . $f['firma'], $tab, ['Content-Type: text/html; charset=UTF-8', 'Bcc: flottenversicherung24@gmail.com']);
  }
  return ['ok' => true];
}

function efv_fl_html($muster) {
  $api = esc_url(rest_url('efv/v1/fastlane'));
  $og = esc_url(content_url('uploads/2026/12/og-fast-lane-2.jpg'));
  $url = esc_url(home_url('/fast-lane' . ($muster ? '-muster' : '') . '/'));
  $up = content_url('uploads/2026/10/');
  ob_start(); ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>ERGO FAST LANE für Flotten – Flottenportal &amp; Schadenstatistik</title>
<meta name="description" content="Melden Sie Ihre Flotte zur ERGO FAST LANE an: eigenes Flottenportal, Schadenstatistik, Schadenmeldung in 11 Sprachen und persönliche Flottenspezialisten – kostenlos und unverbindlich.">
<?php if ($muster) echo '<meta name="robots" content="noindex,nofollow">'; ?>
<meta property="og:type" content="website"><meta property="og:url" content="<?php echo $url; ?>">
<meta property="og:title" content="ERGO FAST LANE für Flotten"><meta property="og:description" content="Ihre Flotte. Ein Portal. Volle Kontrolle. Jetzt kostenlos anmelden.">
<meta property="og:image" content="<?php echo $og; ?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--r:#0a6cff;--rd:#0857cc;--t:#10b39b;--brand:#bf1528;--ink:#141414;--mu:#5f6368;--bg:#f6f7fb;--ln:#e3e5ec;--g:#16a34a;--b:#0184bc;--o:#f97316}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:Inter,-apple-system,Segoe UI,Arial,sans-serif;color:var(--ink);background:#fff;line-height:1.5;-webkit-font-smoothing:antialiased}
a{color:inherit}.w{max-width:1120px;margin:0 auto;padding:0 18px}
.top{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.92);backdrop-filter:blur(10px);border-bottom:1px solid var(--ln)}
.top .w{display:flex;align-items:center;justify-content:space-between;height:58px;gap:12px}
.logo{display:flex;align-items:center;gap:8px;text-decoration:none}.logo b{font-weight:800;letter-spacing:.06em;color:var(--brand);font-size:19px}.logo span{font-size:12px;font-weight:600;border-left:1px solid var(--ln);padding-left:8px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:48px;padding:0 22px;border-radius:999px;background:var(--r);color:#fff;font-weight:700;font-size:15.5px;text-decoration:none;border:0;cursor:pointer;font-family:inherit}
.btn:hover{background:var(--rd)}.btn.sm{min-height:40px;padding:0 16px;font-size:14px}.btn.ghost{background:#fff;color:var(--ink);border:1px solid var(--ln)}
.hero{background:radial-gradient(900px 500px at 85% 10%,#d9fbf3 0%,transparent 60%),linear-gradient(165deg,#eaf3ff 0%,#f4f9ff 100%);color:var(--ink);padding:40px 0 56px;overflow:hidden}
.hero .w{display:grid;gap:34px;align-items:center}
.pill{display:inline-flex;align-items:center;gap:6px;background:linear-gradient(90deg,var(--r),var(--t));color:#fff;font-weight:800;font-size:13px;letter-spacing:.06em;padding:7px 14px;border-radius:999px}
.hero h1{font-size:clamp(34px,9vw,60px);line-height:1.04;letter-spacing:-.025em;margin:16px 0 14px;font-weight:800}
.hero p.lead{font-size:17px;color:var(--mu);margin:0 0 22px;max-width:520px}

.chk{display:flex;flex-wrap:wrap;gap:8px 18px;margin-top:18px;font-size:14px;color:var(--mu)}.chk span:before{content:"✓ ";font-weight:800;color:var(--t)}
.dev{background:#fff;color:var(--ink);border-radius:26px;padding:18px;box-shadow:0 40px 80px -40px rgba(10,60,140,.45);border:1px solid var(--ln);max-width:430px;width:100%;margin:0 auto}
.dev .hd{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}.dev .hd b{font-size:17px}.dev .hd small{color:var(--mu);font-size:12px}
.kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.kpi{background:var(--bg);border-radius:14px;padding:10px}.kpi small{display:block;font-size:11px;color:var(--mu)}.kpi b{font-size:20px}
.bars{margin-top:12px;background:var(--bg);border-radius:14px;padding:12px}.bar{display:flex;align-items:center;gap:8px;font-size:12px;margin:6px 0}.bar i{flex:1;height:8px;background:#e6e8ef;border-radius:6px;overflow:hidden}.bar i u{display:block;height:100%;border-radius:6px}
.case{display:flex;align-items:center;gap:10px;margin-top:10px;border:1px solid var(--ln);border-radius:14px;padding:10px;font-size:13px}.case em{font-style:normal;margin-left:auto;font-size:11px;font-weight:700;padding:4px 9px;border-radius:999px;background:#fff3e0;color:#b45309}
section{padding:56px 0}.eb{font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--r)}
h2{font-size:clamp(26px,6.5vw,40px);line-height:1.12;letter-spacing:-.02em;margin:8px 0 12px;font-weight:800}.sub{color:var(--mu);font-size:16.5px;margin:0 0 26px;max-width:640px}
.feat{display:grid;gap:22px;align-items:center}.feat+.feat{margin-top:46px}
.list{list-style:none;padding:0;margin:0;display:grid;gap:12px}.list li{display:flex;gap:12px;align-items:flex-start}.list li b{display:block}.list li span{color:var(--mu);font-size:14.5px}
.ic{flex:0 0 40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:#e8f1ff;color:var(--r)}.ic svg{width:20px;height:20px}
.panel{background:var(--bg);border:1px solid var(--ln);border-radius:24px;padding:18px}
.tag{display:inline-block;font-size:11.5px;font-weight:700;padding:4px 10px;border-radius:999px;background:#fff;border:1px solid var(--ln);margin-bottom:10px}
.grid{display:grid;gap:14px}.card{background:#fff;border:1px solid var(--ln);border-radius:20px;padding:20px}.card h3{margin:10px 0 6px;font-size:17px}.card p{margin:0;color:var(--mu);font-size:14.5px}
.free{display:inline-block;font-size:11px;font-weight:800;color:var(--g);background:#e8f7ee;padding:3px 9px;border-radius:999px;margin-left:6px;vertical-align:middle}
.steps{counter-reset:s;display:grid;gap:14px}.step{background:#fff;border:1px solid var(--ln);border-radius:20px;padding:18px 18px 18px 64px;position:relative}.step:before{counter-increment:s;content:counter(s);position:absolute;left:18px;top:18px;width:32px;height:32px;border-radius:50%;background:var(--r);color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center}.step b{display:block}.step span{color:var(--mu);font-size:14.5px}
.team{display:grid;gap:14px}.p{display:flex;gap:14px;align-items:center;background:#fff;border:1px solid var(--ln);border-radius:20px;padding:16px}.p img{width:64px;height:64px;border-radius:50%;object-fit:cover}.p small{color:var(--mu);display:block;font-size:12.5px}.p a{font-size:14px;font-weight:600;color:var(--r);text-decoration:none}
.form{background:#fff;border-radius:26px;padding:22px;box-shadow:0 30px 70px -40px rgba(20,20,20,.5);border:1px solid var(--ln)}
.form h2{margin-top:0}.fg{display:grid;gap:12px}label.f{display:block;font-size:13.5px;font-weight:600;margin-bottom:5px}
input,select,textarea{width:100%;font:inherit;font-size:16px;padding:12px 14px;border:1px solid #cfd3dd;border-radius:12px;background:#fff;color:var(--ink)}textarea{min-height:90px;resize:vertical}
input:focus,select:focus,textarea:focus{outline:2px solid var(--r);outline-offset:1px;border-color:transparent}
.cb{display:flex;gap:10px;align-items:flex-start;font-size:13.5px;color:var(--mu)}.cb input{width:20px;height:20px;margin-top:2px;flex:0 0 20px}
.err{color:var(--r);font-weight:600;font-size:14px;min-height:20px}.ok{text-align:center;padding:30px 10px}.ok .big{font-size:46px}
.hp{position:absolute;left:-9999px}
.demo{display:grid;gap:14px}.demo a{display:flex;flex-direction:column;gap:6px;background:#fff;border:1px solid var(--ln);border-radius:20px;padding:20px;text-decoration:none;transition:transform .15s,box-shadow .15s}.demo a:hover{transform:translateY(-2px);box-shadow:0 18px 40px -24px rgba(10,60,140,.4)}.demo a b{font-size:17px}.demo a span{color:var(--mu);font-size:14.5px}.demo a i{font-style:normal;font-weight:700;color:var(--r);margin-top:6px}.flags{font-size:20px;letter-spacing:2px}
.prog{height:8px;background:#e6edf7;border-radius:6px;overflow:hidden;margin:4px 0 6px}.prog u{display:block;height:100%;width:20%;background:linear-gradient(90deg,var(--r),var(--t));border-radius:6px;transition:width .3s}.stp{font-size:12.5px;color:var(--mu);font-weight:600}.q{font-size:21px;font-weight:800;margin:14px 0 14px;line-height:1.25}.opts{display:grid;gap:10px}.opt{display:flex;align-items:center;gap:12px;width:100%;text-align:left;font:inherit;font-size:16px;font-weight:600;padding:15px 16px;border:2px solid var(--ln);border-radius:16px;background:#fff;cursor:pointer;color:var(--ink)}.opt:hover{border-color:#b9d3ff}.opt.on{border-color:var(--r);background:#f2f7ff}.opt small{display:block;font-weight:500;color:var(--mu);font-size:13px}.nav{display:flex;gap:10px;margin-top:16px}.nav .btn{flex:1}.pane{display:none}.pane.on{display:block;animation:fi .25s}@keyframes fi{from{opacity:0;transform:translateY(6px)}to{opacity:1}}
.up{display:flex;align-items:center;gap:12px;border:2px dashed #b9d3ff;border-radius:16px;padding:14px;background:#f7faff;cursor:pointer}.up b{display:block;font-size:15px}.up small{color:var(--mu);font-size:12.5px}.up input{display:none}.up.has{border-style:solid;border-color:var(--t);background:#effbf8}
.mbar{position:fixed;left:0;right:0;bottom:0;z-index:30;background:#fff;border-top:1px solid var(--ln);padding:10px 14px;display:flex;gap:10px}.mbar .btn{flex:1}
footer{background:#0b1f33;color:#c9d3df;padding:34px 0 90px;font-size:14px}footer a{color:#fff}
.muster{background:#fff3cd;color:#7a5a00;text-align:center;font-size:13px;font-weight:600;padding:7px 12px}
@media(min-width:760px){.demo{grid-template-columns:repeat(3,minmax(0,1fr))}.opts.g2{grid-template-columns:1fr 1fr}.hero{padding:70px 0 80px}.hero .w{grid-template-columns:1.1fr .9fr}.feat{grid-template-columns:1fr 1fr;gap:48px}.feat.rev .panel{order:-1}.grid{grid-template-columns:repeat(3,minmax(0,1fr))}.steps{grid-template-columns:repeat(3,minmax(0,1fr))}.team{grid-template-columns:1fr 1fr}.fg.two{grid-template-columns:1fr 1fr}.demo{display:grid;gap:14px}.demo a{display:flex;flex-direction:column;gap:6px;background:#fff;border:1px solid var(--ln);border-radius:20px;padding:20px;text-decoration:none;transition:transform .15s,box-shadow .15s}.demo a:hover{transform:translateY(-2px);box-shadow:0 18px 40px -24px rgba(10,60,140,.4)}.demo a b{font-size:17px}.demo a span{color:var(--mu);font-size:14.5px}.demo a i{font-style:normal;font-weight:700;color:var(--r);margin-top:6px}.flags{font-size:20px;letter-spacing:2px}
.prog{height:8px;background:#e6edf7;border-radius:6px;overflow:hidden;margin:4px 0 6px}.prog u{display:block;height:100%;width:20%;background:linear-gradient(90deg,var(--r),var(--t));border-radius:6px;transition:width .3s}.stp{font-size:12.5px;color:var(--mu);font-weight:600}.q{font-size:21px;font-weight:800;margin:14px 0 14px;line-height:1.25}.opts{display:grid;gap:10px}.opt{display:flex;align-items:center;gap:12px;width:100%;text-align:left;font:inherit;font-size:16px;font-weight:600;padding:15px 16px;border:2px solid var(--ln);border-radius:16px;background:#fff;cursor:pointer;color:var(--ink)}.opt:hover{border-color:#b9d3ff}.opt.on{border-color:var(--r);background:#f2f7ff}.opt small{display:block;font-weight:500;color:var(--mu);font-size:13px}.nav{display:flex;gap:10px;margin-top:16px}.nav .btn{flex:1}.pane{display:none}.pane.on{display:block;animation:fi .25s}@keyframes fi{from{opacity:0;transform:translateY(6px)}to{opacity:1}}
.mbar{display:none}footer{padding-bottom:34px}section{padding:80px 0}.form{padding:34px}}
</style></head><body>
<?php if ($muster) echo '<div class="muster">MUSTER – nicht öffentlich, nur zur Prüfung</div>'; ?>
<header class="top"><div class="w"><a class="logo" href="<?php echo esc_url(home_url('/')); ?>"><b>ERGO</b><span>Flottenversicherung</span></a><a class="btn sm" href="#anmelden">Jetzt anmelden</a></div></header>

<div class="hero"><div class="w">
 <div>
  <span class="pill"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>FAST LANE</span>
  <h1>Ihre Flotte.<br>Ein Portal.<br>Volle Kontrolle.</h1>
  <p class="lead">Melden Sie Ihre Firma zur ERGO FAST LANE an: Sie bekommen ein eigenes Flottenportal, eine transparente Schadenstatistik und persönliche Flottenspezialisten – digital und in 11 Sprachen.</p><p class="lead" style="margin-top:-8px"><b style="color:var(--ink)">Für unsere versicherten Kunden ist jede Leistung komplett kostenlos.</b></p>
  <a class="btn" href="#anmelden">Kostenlos anmelden →</a> <a class="btn ghost" href="#check" style="margin-top:8px">Kostenloser Statistik-Check</a>
  <div class="chk"><span>100 % kostenlos für Kunden</span><span>unverbindlich</span><span>persönlicher Ansprechpartner</span><span>Angebot nach Ihren Zahlen</span></div>
 </div>
 <div class="dev" aria-label="Vorschau Flottenportal">
  <div class="hd"><b>Flottenportal</b><small>Beispiel GmbH</small></div>
  <div class="kpis"><div class="kpi"><small>Fahrzeuge</small><b style="color:var(--b)">58</b></div><div class="kpi"><small>Schadenquote</small><b style="color:var(--g)">24 %</b></div><div class="kpi"><small>Offen</small><b style="color:var(--o)">3</b></div></div>
  <div class="bars"><div class="bar">Unfall eigenes Fzg.<i><u style="width:72%;background:var(--t)"></u></i></div><div class="bar">Rangieren<i><u style="width:48%;background:var(--o)"></u></i></div><div class="bar">Glasschäden<i><u style="width:22%;background:var(--b)"></u></i></div></div>
  <div class="case"><b>M-AB 1234</b> Auffahrunfall<em>In Bearbeitung</em></div>
 </div>
</div></div>

<div style="background:linear-gradient(90deg,var(--r),var(--t));color:#fff;text-align:center;font-weight:700;font-size:15.5px;padding:14px 18px">✓ Flottenportal, Statistikseite, Schadenmeldung &amp; alle Services – für versicherte Kunden komplett kostenlos</div>
<section id="portal"><div class="w">
 <div class="feat">
  <div>
   <div class="eb">Ihr Flottenportal <span class="free">KOSTENLOS</span></div>
   <h2>Alles zu Ihrer Flotte – an einem Ort.</h2>
   <p class="sub">Die Geschäftsführung sieht jederzeit, was in der Flotte passiert. Ohne Telefonate, ohne Papierchaos.</p>
   <ul class="list">
    <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></div><div><b>Schäden live verfolgen</b><span>Jede Meldung mit Status, Nachrichten und Dokumenten – Sie sehen immer den aktuellen Stand.</span></div></li>
    <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 13h18M5 13l2-6h10l2 6v5H5z M7 18v2m10-2v2"/></svg></div><div><b>Fuhrpark verwalten</b><span>Fahrzeuge an- und abmelden, Umfang wählen (Haftpflicht, Teil- oder Vollkasko), Dauer-eVB immer griffbereit.</span></div></li>
    <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16v16H4z M4 9h16 M9 4v16"/></svg></div><div><b>Digitale Post &amp; Verträge</b><span>Rahmenvertrag, Beitragsrechnungen und Bedingungen jederzeit abrufbar – mit Benachrichtigung bei Neuem.</span></div></li>
    <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h6v6H4zm10 0h6v6h-6zM4 14h6v6H4zm10 3h6m-3-3v6"/></svg></div><div><b>Schadenmeldung per QR-Code</b><span>Fahrer melden Schäden in 2 Minuten am Handy – in 11 Sprachen. Inklusive Visitenkarte fürs Handschuhfach.</span></div></li>
   </ul>
  </div>
  <div class="panel">
   <span class="tag">Flottenportal</span>
   <div class="kpis"><div class="kpi"><small>Gemeldet</small><b>12</b></div><div class="kpi"><small>Reguliert</small><b style="color:var(--g)">9</b></div><div class="kpi"><small>Offen</small><b style="color:var(--o)">3</b></div></div>
   <div class="case"><b>M-AB 1234</b> Auffahrunfall<em>In Bearbeitung</em></div>
   <div class="case"><b>M-XY 88</b> Glasschaden<em style="background:#e8f7ee;color:#15803d">Erledigt</em></div>
   <div class="case"><b>Neu</b> Fahrzeug zugelassen · Vollkasko<em style="background:#e8f1fb;color:#0369a1">Eingetragen</em></div>
  </div>
 </div>

 <div class="feat rev" id="statistik">
  <div>
   <div class="eb">Ihre Statistikseite <span class="free">KOSTENLOS</span></div>
   <h2>Schäden verstehen. Beitrag senken.</h2>
   <p class="sub">Ihre persönliche Statistikseite zeigt, wo die Kosten entstehen – damit Sie gezielt gegensteuern können.</p>
   <ul class="list">
    <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18M7 15l4-4 3 3 6-6"/></svg></div><div><b>Schadenquote auf einen Blick</b><span>Entwicklung über die Jahre – mit Warnung, bevor der Beitrag steigt.</span></div></li>
    <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10H12z M12 2v10h10"/></svg></div><div><b>Schadenarten &amp; Kosten</b><span>Welche Schäden am teuersten sind – Rangieren, Auffahren, Glas, Wild.</span></div></li>
    <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8m13 10v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></svg></div><div><b>Fahrzeuge &amp; Fahrer mit den meisten Schäden</b><span>Gezielte Gespräche und Trainings statt Gießkanne.</span></div></li>
    <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2"/></svg></div><div><b>Konkrete Spartipps</b><span>Maßnahmen, die zu Ihren Zahlen passen – monatlich aktualisiert.</span></div></li>
   </ul>
  </div>
  <div class="panel">
   <span class="tag">Statistikseite</span>
   <div class="kpis"><div class="kpi"><small>Quote 2025</small><b style="color:var(--g)">24 %</b></div><div class="kpi"><small>Schäden</small><b>17</b></div><div class="kpi"><small>Ø Schaden</small><b>3.077 €</b></div></div>
   <div class="bars"><div class="bar">2024<i><u style="width:62%;background:var(--o)"></u></i></div><div class="bar">2025<i><u style="width:24%;background:var(--g)"></u></i></div><div class="bar">2026<i><u style="width:38%;background:var(--b)"></u></i></div></div>
   <div class="case"><b>Tipp</b> Rangierschäden: Fahrer-Briefing &amp; Rückfahrkamera<em style="background:#e3f8f3;color:#0b8a77">−18 %</em></div>
  </div>
 </div>
</div></section>

<section style="background:var(--bg)"><div class="w">
 <div class="eb">Alles inklusive</div><h2>Service, der sonst extra kostet – bei uns 0 €.</h2><p class="sub">Alle Dienstleistungen sind für unsere versicherten Kunden komplett kostenlos. Keine Gebühren, kein Kleingedrucktes.</p>
 <div class="grid">
  <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12 3 8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/></svg></div><h3>Bußgeld-Check<span class="free">KOSTENLOS</span></h3><p>Bescheid hochladen – unser Partneranwalt prüft, ob sich ein Einspruch lohnt.</p></div>
  <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6"/></svg></div><h3>Unfall ohne Schuld<span class="free">KOSTENLOS</span></h3><p>Partneranwalt und Gutachter holen Ihr Geld von der gegnerischen Versicherung.</p></div>
  <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 8v4l3 2M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20"/></svg></div><h3>Monatliche Auswertung<span class="free">KOSTENLOS</span></h3><p>Ihre Statistik wird jeden Monat mit den neuesten Zahlen aktualisiert.</p></div>
 </div>
</div></section>

<section id="check"><div class="w"><div class="feat" style="align-items:start">
 <div>
  <div class="eb">Statistik-Check <span class="free">KOSTENLOS</span></div>
  <h2>Kostenloser Statistik-Check Ihrer Flotte.</h2>
  <p class="sub">Laden Sie Ihre zuletzt erhaltene <b>Schadenrenta</b>, die <b>Einzelschadenaufstellung</b> und Ihre <b>Fuhrparkliste</b> hoch – wir analysieren Ihre Flotte <b>komplett kostenlos</b>.</p>
  <ul class="list">
   <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18M7 15l4-4 3 3 6-6"/></svg></div><div><b>Ihre Schadenquote &amp; Entwicklung</b><span>Wo stehen Sie – und droht eine Beitragserhöhung?</span></div></li>
   <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10H12z M12 2v10h10"/></svg></div><div><b>Teuerste Schadenarten &amp; Fahrzeuge</b><span>Wo genau das Geld verloren geht.</span></div></li>
   <li><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2"/></svg></div><div><b>Konkrete Spartipps</b><span>Als eigene Statistikseite – unverbindlich und kostenlos.</span></div></li>
  </ul>
 </div>
 <div class="form" id="cf">
  <h2 style="font-size:24px">Unterlagen hochladen</h2><p class="sub" style="margin:-4px 0 14px;font-size:14.5px">PDF, Excel oder Foto · max. 25 MB je Datei · 100 % kostenlos</p>
  <form id="cff" novalidate><div class="fg">
   <label class="up"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v4h16v-4"/></svg></div><div><b>Schadenrenta</b><small data-t>Datei auswählen</small></div><input type="file" name="renta[]" multiple accept=".pdf,.xlsx,.xls,.csv,image/*"></label>
   <label class="up"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v4h16v-4"/></svg></div><div><b>Einzelschadenaufstellung</b><small data-t>Datei auswählen</small></div><input type="file" name="esa[]" multiple accept=".pdf,.xlsx,.xls,.csv,image/*"></label>
   <label class="up"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v4h16v-4"/></svg></div><div><b>Fuhrparkliste</b><small data-t>Datei auswählen</small></div><input type="file" name="fuhrpark[]" multiple accept=".pdf,.xlsx,.xls,.csv,image/*"></label>
   <div class="fg two"><div><label class="f" for="cfirma">Firma *</label><input id="cfirma" name="firma" autocomplete="organization"></div><div><label class="f" for="cname">Ansprechpartner *</label><input id="cname" name="name" autocomplete="name"></div></div>
   <div class="fg two"><div><label class="f" for="cemail">E-Mail *</label><input id="cemail" name="email" type="email" autocomplete="email"></div><div><label class="f" for="ctel">Telefon</label><input id="ctel" name="telefon" type="tel" autocomplete="tel"></div></div>
   <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
   <label class="cb"><input type="checkbox" name="dsgvo" value="1"><span>Ich bin einverstanden, dass meine Unterlagen und Angaben zur Analyse gespeichert und verwendet werden. Hinweise in der <a href="<?php echo esc_url(home_url('/datenschutzhinweise/')); ?>" target="_blank" rel="noopener">Datenschutzerklärung</a>. *</span></label>
   <div class="err" id="cfe" role="alert"></div>
   <button class="btn" type="submit" id="cfb">Kostenlos analysieren lassen</button>
  </div></form>
 </div>
</div></div></section>

<section style="background:linear-gradient(180deg,#f4f9ff,#fff)"><div class="w">
 <div class="eb">Live ausprobieren</div><h2>Testen Sie es selbst – mit unserer Test-Firma.</h2><p class="sub">Klicken Sie sich durch echte Beispielseiten – ohne Anmeldung, ohne Passwort. Genau das bekommen Sie als versicherter Kunde kostenlos.</p>
 <div class="demo">
  <a href="<?php echo esc_url(home_url('/schaden/portal/test-firma')); ?>" target="_blank" rel="noopener"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16v16H4z M4 9h16 M9 4v16"/></svg></div><b>Test-Flottenportal</b><span>Schäden, Fuhrpark, Post &amp; Verträge – so sieht Ihr Portal aus.</span><i>Portal öffnen →</i></a>
  <a href="<?php echo esc_url(home_url('/client/test-firma/')); ?>" target="_blank" rel="noopener"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18M7 15l4-4 3 3 6-6"/></svg></div><b>Test-Statistikseite</b><span>Schadenquote, Schadenarten, Fahrzeuge &amp; Fahrer – auf einen Blick.</span><i>Statistik öffnen →</i></a>
  <a href="<?php echo esc_url(home_url('/schadensbericht/?f=aro2tdogektdye')); ?>" target="_blank" rel="noopener"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h6v6H4zm10 0h6v6h-6zM4 14h6v6H4zm10 3h6m-3-3v6"/></svg></div><b>Test-Schadenmeldung</b><span class="flags">🇩🇪 🇬🇧 🇭🇺 🇷🇴 🇵🇱 🇹🇷 🇺🇦</span><span>In 11 Sprachen – Sprache wählen und eine Testmeldung durchklicken.</span><i>Meldung testen →</i></a>
 </div>
</div></section>

<section><div class="w">
 <div class="eb">So funktioniert's</div><h2>In 3 Schritten zur FAST LANE.</h2>
 <div class="steps">
  <div class="step"><b>Anmelden</b><span>Formular ausfüllen – dauert 1 Minute.</span></div>
  <div class="step"><b>Unterlagen senden</b><span>Fuhrparkliste und Schadenrenta – wir werten alles für Sie aus.</span></div>
  <div class="step"><b>Angebot &amp; Portal</b><span>Sie erhalten Ihr Angebot – als Kunde nutzen Sie Portal, Statistik und alle Services kostenlos.</span></div>
 </div>
</div></section>

<section id="anmelden" style="background:linear-gradient(180deg,#fff 0%,var(--bg) 100%)"><div class="w">
 <div class="feat" style="align-items:start">
  <div>
   <div class="eb">Ihre Flottenspezialisten</div><h2>Persönlich für Sie da.</h2><p class="sub">Kein Callcenter – Sie haben feste Ansprechpartner, die Ihre Flotte kennen. Auch die persönliche Betreuung ist für Kunden kostenlos.</p>
   <div class="team">
    <div class="p"><img src="<?php echo esc_url($up . 'kevin.jpg'); ?>" alt="Kevin Ressler" loading="lazy"><div><b>Kevin Ressler</b><small>Flottenspezialist</small><a href="tel:+4915122656507">+49 151 22656507</a></div></div>
    <div class="p"><img src="<?php echo esc_url($up . 'thomas.jpg'); ?>" alt="Thomas Angermaier" loading="lazy"><div><b>Thomas Angermaier</b><small>Flottenspezialist</small><a href="tel:+4915141932090">+49 151 41932090</a></div></div>
   </div>
   <p class="sub" style="margin-top:18px">Allgemein: <a href="tel:+492519811572385" style="font-weight:700">+49 251 9811572385</a></p>
  </div>
  <div class="form" id="fl">
   <h2 style="font-size:26px">Jetzt zur FAST LANE anmelden</h2><p class="sub" style="margin:-4px 0 12px;font-size:14.5px">Dauert 1 Minute · unverbindlich · alle Services für Kunden kostenlos</p>
   <div class="stp" id="stx">Schritt 1 von 5</div><div class="prog"><u id="pg"></u></div>
   <form id="flf" novalidate>
    <div class="pane on" data-s="1"><div class="q">Wie viele Fahrzeuge hat Ihre Flotte?</div><div class="opts g2" data-k="fahrzeuge">
     <button type="button" class="opt">3–9</button><button type="button" class="opt">10–24</button><button type="button" class="opt">25–49</button><button type="button" class="opt">50–99</button><button type="button" class="opt">100+</button><button type="button" class="opt">Weiß ich nicht genau</button></div></div>
    <div class="pane" data-s="2"><div class="q">Welche Fahrzeuge sind dabei?<br><small style="font-size:14px;font-weight:500;color:var(--mu)">Mehrfachauswahl möglich</small></div><div class="opts g2" data-k="arten" data-multi="1">
     <button type="button" class="opt">Pkw</button><button type="button" class="opt">Transporter bis 3,5 t</button><button type="button" class="opt">Lkw über 3,5 t</button><button type="button" class="opt">Zugmaschinen</button><button type="button" class="opt">Anhänger</button><button type="button" class="opt">Sonstige</button></div>
     <div class="nav"><button type="button" class="btn ghost" data-back>Zurück</button><button type="button" class="btn" data-next>Weiter</button></div></div>
    <div class="pane" data-s="3"><div class="q">Wann läuft Ihre aktuelle Versicherung ab?</div><div class="opts g2" data-k="ablauf" data-stay="1">
     <button type="button" class="opt">zum 01.01.</button><button type="button" class="opt">in den nächsten 3 Monaten</button><button type="button" class="opt">später im Jahr</button><button type="button" class="opt">Weiß ich nicht</button></div>
     <div style="margin-top:14px"><label class="f" for="versicherer">Aktueller Versicherer (optional)</label><input id="versicherer" name="versicherer"></div>
     <div class="nav"><button type="button" class="btn ghost" data-back>Zurück</button><button type="button" class="btn" data-next>Weiter</button></div></div>
    <div class="pane" data-s="4"><div class="q">Was ist Ihnen am wichtigsten?</div><div class="opts" data-k="nachricht" data-multi="1">
     <button type="button" class="opt">Günstigerer Beitrag</button><button type="button" class="opt">Schnelle Schadenabwicklung</button><button type="button" class="opt">Überblick über Schäden &amp; Kosten</button><button type="button" class="opt">Persönlicher Ansprechpartner</button></div>
     <div class="nav"><button type="button" class="btn ghost" data-back>Zurück</button><button type="button" class="btn" data-next>Weiter</button></div></div>
    <div class="pane" data-s="5"><div class="q">Fast geschafft – wohin dürfen wir Ihr Angebot schicken?</div><div class="fg">
     <div><label class="f" for="firma">Firma *</label><input id="firma" name="firma" autocomplete="organization"></div>
     <div class="fg two"><div><label class="f" for="name">Ansprechpartner *</label><input id="name" name="name" autocomplete="name"></div><div><label class="f" for="telefon">Telefon *</label><input id="telefon" name="telefon" type="tel" autocomplete="tel"></div></div>
     <div class="fg two"><div><label class="f" for="email">E-Mail *</label><input id="email" name="email" type="email" autocomplete="email"></div><div><label class="f" for="plz">PLZ / Ort</label><input id="plz" name="plz" autocomplete="postal-code"></div></div>
     <div><label class="f" for="rueckruf">Rückruf am besten</label><select id="rueckruf" name="rueckruf"><option value="">egal</option><option>vormittags</option><option>nachmittags</option><option>abends</option></select></div>
     <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
     <label class="cb"><input type="checkbox" name="dsgvo" value="1"><span>Ich bin einverstanden, dass meine Angaben zur Bearbeitung meiner Anfrage gespeichert und verwendet werden. Hinweise in der <a href="<?php echo esc_url(home_url('/datenschutzhinweise/')); ?>" target="_blank" rel="noopener">Datenschutzerklärung</a>. *</span></label>
     <div class="err" id="fle" role="alert"></div>
     <div class="nav"><button type="button" class="btn ghost" data-back>Zurück</button><button class="btn" type="submit" id="flb">Kostenlos anmelden</button></div>
    </div></div>
   </form>
  </div>
 </div>
</div></section>

<footer><div class="w">© <?php echo date('Y'); ?> ERGO Flottenversicherung · Kevin Ressler, gebundener Versicherungsvertreter der ERGO · <a href="<?php echo esc_url(home_url('/impressum/')); ?>">Impressum</a> · <a href="<?php echo esc_url(home_url('/datenschutzhinweise/')); ?>">Datenschutz</a></div></footer>
<div class="mbar"><a class="btn ghost" href="tel:+492519811572385">Anrufen</a><a class="btn" href="#anmelden">Anmelden</a></div>
<script>
(function(){var f=document.getElementById('flf'),e=document.getElementById('fle'),b=document.getElementById('flb'),S=1,N=5,V={};
function go(n){S=n;f.querySelectorAll('.pane').forEach(function(p){p.classList.toggle('on',+p.dataset.s===n)});document.getElementById('pg').style.width=(n/N*100)+'%';document.getElementById('stx').textContent='Schritt '+n+' von '+N;var t=document.getElementById('fl');if(t.getBoundingClientRect().top<0)t.scrollIntoView({behavior:'smooth'})}
go(1);
f.querySelectorAll('.opts').forEach(function(g){var k=g.dataset.k,m=g.dataset.multi;g.querySelectorAll('.opt').forEach(function(o){o.onclick=function(){if(m){o.classList.toggle('on')}else{g.querySelectorAll('.opt').forEach(function(x){x.classList.remove('on')});o.classList.add('on')}
V[k]=[].map.call(g.querySelectorAll('.opt.on'),function(x){return x.textContent.trim()}).join(', ');if(!m&&!g.dataset.stay)setTimeout(function(){go(S+1)},180)}})});
f.querySelectorAll('[data-next]').forEach(function(x){x.onclick=function(){go(Math.min(N,S+1))}});
f.querySelectorAll('[data-back]').forEach(function(x){x.onclick=function(){go(Math.max(1,S-1))}});
f.addEventListener('submit',async function(ev){ev.preventDefault();e.textContent='';var d={muster:<?php echo $muster ? 'true' : 'false'; ?>};new FormData(f).forEach(function(v,k){d[k]=v});for(var k in V)d[k]=V[k];if(d.nachricht)d.nachricht='Wichtig: '+d.nachricht;
if(!d.firma||!d.name||!d.telefon||!/\S+@\S+\.\S+/.test(d.email||'')){e.textContent='Bitte Firma, Ansprechpartner, Telefon und E-Mail ausfüllen.';return}
if(!d.dsgvo){e.textContent='Bitte der Datenschutzerklärung zustimmen.';return}
b.disabled=true;b.textContent='Wird gesendet …';
try{var r=await fetch('<?php echo $api; ?>',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)});var j=await r.json();if(!r.ok)throw new Error(j.error||'Fehler');
document.getElementById('fl').innerHTML='<div class="ok"><div class="big">🎉</div><h2>Danke für Ihre Anmeldung!</h2><p class="sub" style="margin:0 auto">Ihr Flottenspezialist meldet sich in Kürze. Eine Bestätigung haben wir Ihnen per E-Mail geschickt.</p></div>'}
catch(x){e.textContent=x.message||'Senden fehlgeschlagen – bitte erneut versuchen.';b.disabled=false;b.textContent='Kostenlos anmelden'}})})();
</script>
<script>
(function(){var f=document.getElementById('cff');if(!f)return;var e=document.getElementById('cfe'),b=document.getElementById('cfb');
f.querySelectorAll('.up input').forEach(function(i){i.onchange=function(){var l=i.closest('.up'),n=i.files.length;l.classList.toggle('has',n>0);l.querySelector('[data-t]').textContent=n?[].map.call(i.files,function(x){return x.name}).join(', '):'Datei auswählen'}});
f.addEventListener('submit',async function(ev){ev.preventDefault();e.textContent='';var fd=new FormData(f),n=0;f.querySelectorAll('.up input').forEach(function(i){n+=i.files.length});
if(!n){e.textContent='Bitte mindestens eine Datei hochladen.';return}
if(!fd.get('firma')||!fd.get('name')||!/\S+@\S+\.\S+/.test(fd.get('email')||'')){e.textContent='Bitte Firma, Ansprechpartner und E-Mail ausfüllen.';return}
if(!fd.get('dsgvo')){e.textContent='Bitte der Datenschutzerklärung zustimmen.';return}
b.disabled=true;b.textContent='Wird hochgeladen …';
try{var r=await fetch('<?php echo esc_url(rest_url('efv/v1/fastlane-check')); ?>',{method:'POST',body:fd});var j=await r.json();if(!r.ok)throw new Error(j.error||'Fehler');
document.getElementById('cf').innerHTML='<div class="ok"><div class="big">📊</div><h2>Unterlagen erhalten!</h2><p class="sub" style="margin:0 auto">Wir analysieren Ihre Flotte kostenlos und melden uns mit Ihrer persönlichen Auswertung.</p></div>'}
catch(x){e.textContent=x.message||'Upload fehlgeschlagen – bitte erneut versuchen.';b.disabled=false;b.textContent='Kostenlos analysieren lassen'}})})();
</script>
</body></html>
<?php return ob_get_clean();
}
