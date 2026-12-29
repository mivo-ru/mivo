<?php
// Mivo Cloud (PHP) — один файл. Положите рядом с index.html на хостинг с PHP 7.4+.
// Аккаунты, монеты, подарки, Premium, промокоды, поиск, настройки приложения и админ-функции.
const ADMIN_KEY = 'testkey123';   // ← придумайте длинный секретный ключ и вставьте сюда. Пока пусто, админ-функции выключены.
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); header('Access-Control-Allow-Headers: Content-Type'); header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
$DIR = __DIR__ . '/mivo-data';
if (!is_dir($DIR)) { @mkdir($DIR, 0700, true); @file_put_contents($DIR . '/.htaccess', "Require all denied\nDeny from all\n"); @file_put_contents($DIR . '/index.html', ''); }
$FILE = $DIR . '/db.php';
function out($c, $o) { http_response_code($c); echo json_encode($o, JSON_UNESCAPED_UNICODE); exit; }
function gifts0() { return [['id'=>'coffee','n'=>'Кофе','e'=>'☕','p'=>5],['id'=>'rose','n'=>'Роза','e'=>'🌹','p'=>15],['id'=>'teddy','n'=>'Мишка','e'=>'🧸','p'=>25],['id'=>'rocket','n'=>'Ракета','e'=>'🚀','p'=>50],['id'=>'diamond','n'=>'Алмаз','e'=>'💎','p'=>100],['id'=>'crown','n'=>'Корона','e'=>'👑','p'=>150],['id'=>'unicorn','n'=>'Единорог','e'=>'🦄','p'=>200]]; }
function def() { return ['users'=>new stdClass,'byc'=>new stdClass,'sess'=>new stdClass,'promo'=>new stdClass,'pay'=>[],'chan'=>new stdClass,'hits'=>new stdClass,'rp'=>['shop'=>'','key'=>'','secret'=>''],
  'cfg'=>['epoch'=>'2026-12-29','update'=>'29.12.26','notes'=>'Новый вход по аккаунту, магазин, подарки и Premium','maint'=>['on'=>false,'until'=>0,'text'=>'Мы обновляем Mivo. Скоро вернёмся!'],'banners'=>[],'gifts'=>gifts0(),'prices'=>['premium'=>50,'days'=>30]]]; }
$fh = fopen($FILE, 'c+'); if (!$fh) out(500, ['error' => 'Не удаётся открыть базу. Проверьте права на папку.']);
flock($fh, LOCK_EX); $raw = stream_get_contents($fh); $raw = preg_replace('/^<\?php[^\n]*\n/', '', $raw);
$db = json_decode($raw, true); if (!is_array($db)) $db = json_decode(json_encode(def()), true);
function now_ms() { return (int)(microtime(true) * 1000); }
function finish($c, $o) { global $db, $fh; ftruncate($fh, 0); rewind($fh); fwrite($fh, "<?php http_response_code(403);exit; ?>\n" . json_encode($db, JSON_UNESCAPED_UNICODE)); fflush($fh); flock($fh, LOCK_UN); fclose($fh); out($c, $o); }
function norm_c($c) { $c = mb_strtolower(trim((string)$c)); if (strpos($c, '@') !== false) return preg_match('/^\S+@\S+\.\S+$/', $c) ? 'e:' . $c : ''; $d = preg_replace('/\D/', '', $c); if (strlen($d) == 11 && $d[0] == '8') $d = '7' . substr($d, 1); if (strlen($d) == 10) $d = '7' . $d; return (strlen($d) >= 10 && strlen($d) <= 15) ? 'p:' . $d : ''; }
function cl($s, $n) { return mb_substr((string)$s, 0, $n); }
function pub($u) { return ['nick'=>$u['nick'],'name'=>$u['name'],'bio'=>$u['bio'],'photo'=>$u['photo'],'es'=>$u['es'],'prem'=>$u['prem'] > now_ms() ? $u['prem'] : 0,'gifts'=>array_slice($u['gifts'], -24)]; }
function self_($u) { global $db; return array_merge(pub($u), ['contact'=>$u['contact'],'coins'=>$u['coins'],'created'=>$u['created'],'epoch'=>$db['cfg']['epoch']]); }
function maint() { global $db; $m = $db['cfg']['maint']; return !empty($m['on']) && (empty($m['until']) || $m['until'] > now_ms()); }
function pub_cfg() { global $db; $c = $db['cfg']; return ['epoch'=>$c['epoch'],'update'=>$c['update'],'notes'=>$c['notes'],'maint'=>['on'=>maint(),'until'=>$c['maint']['until'],'text'=>$c['maint']['text']],'banners'=>$c['banners'],'gifts'=>$c['gifts'],'prices'=>$c['prices']]; }
function limited($k, $n, $ms) { global $db; $ip = $_SERVER['REMOTE_ADDR'] ?? 'x'; $key = $ip . $k; $t = now_ms(); $a = array_values(array_filter($db['hits'][$key] ?? [], function ($x) use ($t, $ms) { return $t - $x < $ms; })); $a[] = $t; $db['hits'][$key] = $a; return count($a) > $n; }
function login($u) { global $db; $t = bin2hex(random_bytes(24)); $db['sess'][$t] = $u['nick']; return ['ok'=>1,'token'=>$t,'user'=>self_($u)]; }
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
$r = (string)($_GET['r'] ?? ''); $tok = (string)($in['_t'] ?? ''); $akey = (string)($in['_k'] ?? '');
$me = null; if ($tok && isset($db['sess'][$tok])) { $n = $db['sess'][$tok]; if (isset($db['users'][$n]) && empty($db['users'][$n]['ban'])) $me = &$db['users'][$n]; }
$NICK = '/^[a-z0-9_]{3,20}$/i';
if (strpos($r, 'admin/') === 0) {
  if (ADMIN_KEY === '' || !hash_equals(ADMIN_KEY, $akey)) finish(401, ['error' => ADMIN_KEY === '' ? 'Админ-ключ не задан в api.php' : 'Неверный админ-ключ']);
  if (limited('adm', 120, 60000)) finish(429, ['error' => 'Слишком часто']);
  $c = &$db['cfg'];
  switch ($r) {
    case 'admin/overview': $us = array_values($db['users']); $now = now_ms(); finish(200, ['users'=>count($us),'prem'=>count(array_filter($us, function ($x) use ($now) { return $x['prem'] > $now; })),'coins'=>array_sum(array_column($us, 'coins')),'promo'=>(object)$db['promo'],'cfg'=>$c,'rp'=>['shop'=>$db['rp']['shop'],'hasKey'=>$db['rp']['key'] !== '','hasSecret'=>$db['rp']['secret'] !== ''],'pay'=>array_slice($db['pay'], -30)]);
    case 'admin/users': $s = mb_strtolower((string)($in['q'] ?? '')); $o = [];
      foreach ($db['users'] as $x) { if ($s === '' || strpos($x['nick'], $s) !== false || strpos(mb_strtolower($x['name']), $s) !== false || strpos(mb_strtolower($x['contact']), $s) !== false) $o[] = ['nick'=>$x['nick'],'name'=>$x['name'],'contact'=>$x['contact'],'coins'=>$x['coins'],'prem'=>$x['prem'],'ban'=>!empty($x['ban']),'created'=>$x['created'],'gifts'=>count($x['gifts'])]; if (count($o) >= 60) break; }
      finish(200, ['users' => $o]);
    case 'admin/user': $n = mb_strtolower((string)($in['nick'] ?? '')); if (!isset($db['users'][$n])) finish(404, ['error' => 'Нет такого пользователя']); $x = &$db['users'][$n]; $a = $in['act'] ?? ''; $k = (float)($in['n'] ?? 0);
      if ($a == 'ban') $x['ban'] = 1; if ($a == 'unban') $x['ban'] = 0; if ($a == 'coins') $x['coins'] = max(0, $x['coins'] + (int)$k); if ($a == 'prem') $x['prem'] = max($x['prem'], now_ms()) + (int)($k * 86400000); if ($a == 'noprem') $x['prem'] = 0;
      if ($a == 'delete') { foreach ($db['byc'] as $kc => $nn) if ($nn == $n) unset($db['byc'][$kc]); unset($db['users'][$n]); } finish(200, ['ok' => 1]);
    case 'admin/config':
      if (isset($in['maint'])) { $c['maint']['on'] = !empty($in['maint']['on']); $c['maint']['until'] = (int)($in['maint']['until'] ?? 0); if (isset($in['maint']['text'])) $c['maint']['text'] = cl($in['maint']['text'], 200); }
      if (isset($in['banners']) && is_array($in['banners'])) { $c['banners'] = []; foreach (array_slice($in['banners'], 0, 5) as $b) $c['banners'][] = ['id'=>cl($b['id'] ?? substr(bin2hex(random_bytes(3)), 0, 6), 12),'text'=>cl($b['text'] ?? '', 160),'link'=>cl($b['link'] ?? '', 200)]; }
      if (isset($in['update'])) $c['update'] = cl($in['update'], 30); if (isset($in['notes'])) $c['notes'] = cl($in['notes'], 300);
      if (!empty($in['resetAll'])) { $c['epoch'] = (string)now_ms(); $db['sess'] = new stdClass; }
      if (isset($in['prices'])) { $c['prices']['premium'] = max(1, (int)($in['prices']['premium'] ?? 50)); $c['prices']['days'] = max(1, (int)($in['prices']['days'] ?? 30)); }
      if (isset($in['gifts']) && is_array($in['gifts'])) { $c['gifts'] = []; foreach (array_slice($in['gifts'], 0, 60) as $g) if (!empty($g['id']) && !empty($g['n'])) $c['gifts'][] = ['id'=>cl($g['id'], 20),'n'=>cl($g['n'], 30),'e'=>cl($g['e'] ?? '', 8),'p'=>max(1, min(5000, (int)($g['p'] ?? 1)))]; }
      finish(200, ['ok' => 1, 'cfg' => $c]);
    case 'admin/promo': $code = mb_strtoupper(cl(trim((string)($in['code'] ?? '')) ?: strtoupper(bin2hex(random_bytes(3))), 20));
      if (!empty($in['del'])) { unset($db['promo'][$code]); finish(200, ['ok' => 1]); }
      $db['promo'][$code] = ['coins'=>max(0, (int)($in['coins'] ?? 0)),'days'=>max(0, (int)($in['days'] ?? 0)),'max'=>max(0, (int)($in['max'] ?? 0)),'used'=>$db['promo'][$code]['used'] ?? []]; finish(200, ['ok' => 1, 'code' => $code]);
    case 'admin/rollypay': if (isset($in['shop'])) $db['rp']['shop'] = cl($in['shop'], 100); if (!empty($in['key'])) $db['rp']['key'] = cl($in['key'], 300); if (!empty($in['secret'])) $db['rp']['secret'] = cl($in['secret'], 300); finish(200, ['ok' => 1]);
  }
  finish(404, ['error' => 'not found']);
}
switch ($r) {
  case 'config': finish(200, pub_cfg());
  case 'nick': $n = mb_strtolower((string)($in['n'] ?? '')); $ok = (bool)preg_match($NICK, $n); finish(200, ['ok' => $ok, 'free' => $ok && !isset($db['users'][$n])]);
  case 'auth':
    if (limited('auth', 30, 60000)) finish(429, ['error' => 'Слишком много попыток, подождите минуту']);
    if (maint()) finish(503, ['error' => 'maintenance', 'text' => $db['cfg']['maint']['text']]);
    $c = norm_c($in['contact'] ?? ''); if (!$c) finish(400, ['error' => 'Введите корректный номер или почту']);
    if (isset($db['byc'][$c])) { $u = &$db['users'][$db['byc'][$c]]; if (!empty($u['ban'])) finish(403, ['error' => 'Аккаунт заблокирован']); finish(200, login($u)); }
    if (empty($in['nick'])) finish(200, ['need' => 'register']);
    $n = mb_strtolower((string)$in['nick']); if (!preg_match($NICK, $n)) finish(400, ['error' => 'Ник: 3–20 символов, латиница, цифры и _']);
    if (isset($db['users'][$n])) finish(409, ['error' => 'Этот ник уже занят']);
    $nm = trim(cl($in['name'] ?? '', 24)); if ($nm === '') finish(400, ['error' => 'Введите имя']);
    $ph = (isset($in['photo']) && strpos((string)$in['photo'], 'data:image/') === 0) ? cl($in['photo'], 200000) : '';
    $db['users'][$n] = ['nick'=>$n,'name'=>$nm,'bio'=>'','photo'=>$ph,'es'=>'','contact'=>cl(trim((string)$in['contact']), 80),'coins'=>0,'prem'=>0,'gifts'=>[],'created'=>now_ms()];
    $db['byc'][$c] = $n; $u = &$db['users'][$n]; finish(200, login($u));
  case 'me': if (!$me) finish(401, ['error' => 'auth']); finish(200, ['ok'=>1,'user'=>self_($me),'cfg'=>pub_cfg()]);
  case 'profile': if (!$me) finish(401, ['error' => 'auth']);
    if (isset($in['name'])) { $n = trim(cl($in['name'], 24)); if ($n !== '') $me['name'] = $n; } if (isset($in['bio'])) $me['bio'] = cl($in['bio'], 70); if (isset($in['es'])) $me['es'] = cl($in['es'], 8);
    if (isset($in['photo'])) $me['photo'] = strpos((string)$in['photo'], 'data:image/') === 0 ? cl($in['photo'], 200000) : '';
    finish(200, ['ok' => 1, 'user' => self_($me)]);
  case 'user': $n = mb_strtolower((string)($in['n'] ?? '')); if (isset($db['users'][$n]) && empty($db['users'][$n]['ban'])) finish(200, ['ok'=>1,'user'=>pub($db['users'][$n])]); finish(404, ['error' => 'Не найден']);
  case 'search': $s = trim(ltrim(mb_strtolower((string)($in['q'] ?? '')), '@')); if (mb_strlen($s) < 2) finish(200, ['users'=>[],'channels'=>[]]); $us = []; $ch = [];
    foreach ($db['users'] as $x) { if (empty($x['ban']) && (strpos($x['nick'], $s) !== false || strpos(mb_strtolower($x['name']), $s) !== false)) $us[] = ['nick'=>$x['nick'],'name'=>$x['name'],'photo'=>$x['photo'],'es'=>$x['es']]; if (count($us) >= 10) break; }
    foreach ($db['chan'] as $x) { if (strpos($x['username'], $s) !== false || strpos(mb_strtolower($x['title']), $s) !== false) $ch[] = $x; if (count($ch) >= 10) break; }
    finish(200, ['users'=>$us,'channels'=>$ch]);
  case 'channel': if (!$me) finish(401, ['error' => 'auth']); $un = mb_strtolower((string)($in['username'] ?? ''));
    if (!preg_match($NICK, $un) || isset($db['users'][$un])) finish(400, ['error' => 'Недопустимый или занятый юзернейм']);
    if (isset($db['chan'][$un]) && $db['chan'][$un]['own'] !== $me['nick']) finish(409, ['error' => 'Юзернейм занят']);
    $db['chan'][$un] = ['username'=>$un,'title'=>cl($in['title'] ?? '', 40),'kind'=>(($in['kind'] ?? '') == 'group') ? 'group' : 'channel','own'=>$me['nick'],'gid'=>cl($in['gid'] ?? '', 30)]; finish(200, ['ok' => 1]);
  case 'promo': if (!$me) finish(401, ['error' => 'auth']); if (limited('promo', 10, 60000)) finish(429, ['error' => 'Слишком много попыток']);
    $code = mb_strtoupper(trim((string)($in['code'] ?? ''))); if (!isset($db['promo'][$code])) finish(404, ['error' => 'Промокод не найден']); $p = &$db['promo'][$code];
    if ($p['max'] && count($p['used']) >= $p['max']) finish(410, ['error' => 'Промокод закончился']); if (in_array($me['nick'], $p['used'])) finish(409, ['error' => 'Вы уже использовали этот промокод']);
    $p['used'][] = $me['nick']; if ($p['coins']) $me['coins'] += $p['coins']; if ($p['days']) $me['prem'] = max($me['prem'], now_ms()) + $p['days'] * 86400000;
    finish(200, ['ok'=>1,'user'=>self_($me),'msg'=>'Начислено' . ($p['coins'] ? ': ' . $p['coins'] . ' монет' : '') . ($p['days'] ? ($p['coins'] ? ' и ' : ': ') . 'Premium на ' . $p['days'] . ' дн.' : '')]);
  case 'buy/premium': if (!$me) finish(401, ['error' => 'auth']); $pr = $db['cfg']['prices']['premium']; if ($me['coins'] < $pr) finish(402, ['error' => 'Не хватает монет. Нужно ' . $pr]);
    $me['coins'] -= $pr; $me['prem'] = max($me['prem'], now_ms()) + $db['cfg']['prices']['days'] * 86400000; finish(200, ['ok'=>1,'user'=>self_($me)]);
  case 'gift': if (!$me) finish(401, ['error' => 'auth']); $g = null; foreach ($db['cfg']['gifts'] as $x) if ($x['id'] == ($in['gid'] ?? '')) $g = $x; $to = mb_strtolower((string)($in['to'] ?? ''));
    if (!$g) finish(404, ['error' => 'Подарок не найден']); if (!isset($db['users'][$to]) || !empty($db['users'][$to]['ban'])) finish(404, ['error' => 'Получатель не найден']);
    if ($to == $me['nick']) finish(400, ['error' => 'Нельзя подарить самому себе']); if ($me['coins'] < $g['p']) finish(402, ['error' => 'Не хватает монет. Нужно ' . $g['p']]);
    $me['coins'] -= $g['p']; $db['users'][$to]['gifts'][] = ['g'=>$g['id'],'from'=>$me['nick'],'fn'=>$me['name'],'ts'=>now_ms()]; finish(200, ['ok'=>1,'user'=>self_($me)]);
  case 'pay/create': if (!$me) finish(401, ['error' => 'auth']);
    if ($db['rp']['shop'] === '' || $db['rp']['key'] === '') finish(501, ['error' => 'Оплата пока не подключена. Для пополнения используйте промокод.']);
    finish(501, ['error' => 'Интеграция RollyPay ожидает подключения (нужна документация API).']);
  case 'pay/webhook': $body = file_get_contents('php://input'); $sig = $_SERVER['HTTP_X_SIGNATURE'] ?? ''; $sec = $db['rp']['secret'];
    if ($sec === '' || !hash_equals(hash_hmac('sha256', $body, $sec), $sig)) finish(403, ['error' => 'bad signature']);
    $n = mb_strtolower((string)($in['nick'] ?? '')); $a = (float)($in['amount'] ?? 0); $oid = (string)($in['order_id'] ?? '');
    $dup = false; foreach ($db['pay'] as $p) if ($p['id'] === $oid) $dup = true;
    if (isset($db['users'][$n]) && ($in['status'] ?? '') == 'paid' && $a > 0 && !$dup) { $db['users'][$n]['coins'] += (int)floor($a); $db['pay'][] = ['id'=>$oid,'nick'=>$n,'amount'=>$a,'ts'=>now_ms()]; }
    finish(200, ['ok' => 1]);
}
finish(404, ['error' => 'not found']);
