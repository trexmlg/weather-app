<?php
<?php
function get_forecast($city){
    $url = "https://emo.lv/weather-api/forecast/?city=" . urlencode($city);
    $ctx = stream_context_create(['http'=>['timeout'=>5,'header'=>"User-Agent: VTDT-Sky/1.0\r\n"]]);
    $json = @file_get_contents($url, false, $ctx);
    return $json ? json_decode($json, true) : null;
}
function esc($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function img_for($icon){ return $icon ? "https://openweathermap.org/img/wn/{$icon}@2x.png" : ''; }

$q = isset($_GET['city']) && trim($_GET['city']) !== '' ? $_GET['city'] : 'cesis,latvia';
$resp = get_forecast($q);

$place = $resp['city'] ?? ['name'=>$q,'country'=>''];
$days = $resp['list'] ?? [];
$now = $days[0] ?? ($resp['current'] ?? []);
$tz = $place['timezone'] ?? 0;

$now_temp = $now['temp']['day'] ?? $now['temp'] ?? ($now['main']['temp'] ?? null);
$now_desc = $now['weather'][0]['description'] ?? ($now['description'] ?? '');
$now_icon = $now['weather'][0]['icon'] ?? '';
$now_feels = $now['feels_like']['day'] ?? ($now['main']['feels_like'] ?? null);
$now_wind = $now['wind']['speed'] ?? ($now['speed'] ?? null);
$now_hum = $now['humidity'] ?? ($now['main']['humidity'] ?? null);
$now_press = $now['pressure'] ?? ($now['main']['pressure'] ?? null);
$visibility = $resp['visibility'] ?? $now['visibility'] ?? null;
$aqi = $resp['air_quality'] ?? $resp['aqi'] ?? null;
$wind_kmh = is_null($now_wind) ? null : round($now_wind * 3.6,1);
function fmt_time($v,$tz=0){ if(!$v) return '—'; if(is_numeric($v)) return date('h:i A',intval($v)+intval($tz)); $t=strtotime((string)$v); return $t?date('h:i A',$t+intval($tz)):'—'; }
?>
<!doctype html>
<html lang="lv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Laikapstākļi — <?php echo esc(ucfirst($q)); ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main class="container">
        <header class="topbar">
            <div class="logo">VTDT Sky</div>
            <form class="searchbar" method="get">
                <input name="city" placeholder="Pilsēta, valsts (piem. cesis,latvia)" value="<?php echo esc($q); ?>">
                <button type="submit">Meklēt</button>
            </form>
        </header>

        <section class="now-card card">
            <div class="now-left">
                <?php if($now_icon): ?>
                    <img src="<?php echo esc(img_for($now_icon)); ?>" alt="" class="icon-large">
                <?php else: ?>
                    <div class="icon-large placeholder">☁️</div>
                <?php endif; ?>
                <div class="now-info">
                    <div class="label">Pašreiz</div>
                    <div class="big-temp"><?php echo is_null($now_temp) ? '—' : round($now_temp,1) . "°C"; ?></div>
                    <div class="desc"><?php echo esc(ucfirst($now_desc)); ?></div>
                    <div class="feels">Jūtas kā <?php echo is_null($now_feels) ? '—' : round($now_feels,1) . "°C"; ?></div>
                </div>
            </div>

            <div class="now-right">
                <div class="place"><?php echo esc($place['name'] ?? $q); ?>, <?php echo esc($place['country'] ?? ''); ?></div>
                <div class="local">Lokālais laiks: <?php echo date('H:i, d.m.Y'); ?></div>
                <div class="wind">Vējš: <?php echo is_null($wind_kmh) ? '—' : esc($wind_kmh) . ' km/h'; ?></div>
            </div>
        </section>

        <section class="info-grid">
            <div class="info-box card">
                <div class="icon">💨</div>
                <div class="title">Vējš</div>
                <div class="val"><?php echo is_null($wind_kmh) ? '—' : esc($wind_kmh) . ' km/h'; ?></div>
                <div class="sub">Avots: API</div>
            </div>

            <div class="info-box card">
                <div class="icon">💧</div>
                <div class="title">Mitrums</div>
                <div class="val"><?php echo is_null($now_hum) ? '—' : esc($now_hum) . '%'; ?></div>
                <div class="sub">Avots: API</div>
            </div>

            <div class="info-box card">
                <div class="icon">🧭</div>
                <div class="title">Spiediens</div>
                <div class="val"><?php echo is_null($now_press) ? '—' : esc($now_press) . ' hPa'; ?></div>
                <div class="sub">Avots: API</div>
            </div>
        </section>

        <section class="sun-panel card">
            <h2>Saules kopsavilkums</h2>
            <div class="sun-row">
                <?php
                    $sunrise = $resp['city']['sunrise'] ?? $resp['sun']['sunrise'] ?? $now['sunrise'] ?? null;
                    $sunset  = $resp['city']['sunset']  ?? $resp['sun']['sunset']  ?? $now['sunset']  ?? null;
                ?>
                <div class="sun-item">
                    <div class="ico">🌅</div>
                    <div class="tit">Saullēkts</div>
                    <div class="tim"><?php echo fmt_time($sunrise,$tz); ?></div>
                    <div class="arc"><span class="fill" style="width:40%"></span></div>
                </div>
                <div class="sun-item">
                    <div class="ico">🌇</div>
                    <div class="tit">Saulriets</div>
                    <div class="tim"><?php echo fmt_time($sunset,$tz); ?></div>
                </div>
            </div>
        </section>

        <section class="forecast card">
            <h2>Prognoze</h2>
            <div class="forecast-grid">
                <?php if(!empty($days)): foreach($days as $d):
                    $dt = $d['dt'] ?? $d['date'] ?? null;
                    $date = $dt ? date('d.m.', $dt + $tz) : ($d['date'] ?? '—');
                    $tmin = $d['temp']['min'] ?? $d['main']['temp_min'] ?? null;
                    $tmax = $d['temp']['max'] ?? $d['main']['temp_max'] ?? null;
                    $desc = $d['weather'][0]['description'] ?? $d['description'] ?? '';
                    $ic = $d['weather'][0]['icon'] ?? '';
                ?>
                <div class="day-tile">
                    <div class="d-date"><?php echo esc($date); ?></div>
                    <?php if($ic): ?><img src="<?php echo esc(img_for($ic)); ?>" class="d-icon"><?php endif; ?>
                    <div class="d-temps"><?php echo is_null($tmax)?'—':round($tmax).'°'; ?> / <?php echo is_null($tmin)?'—':round($tmin).'°'; ?></div>
                    <div class="d-desc"><?php echo esc(ucfirst($desc)); ?></div>
                </div>
                <?php endforeach; else: ?>
                <p>Prognozes dati nav pieejami.</p>
                <?php endif; ?>
            </div>
        </section>

        <footer class="site-footer">VTDT Sky © <?php echo date('Y'); ?></footer>
    </main>
</body>
</html>