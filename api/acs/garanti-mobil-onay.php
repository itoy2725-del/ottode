<?php
if (isset($_POST['timeout'])) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    require_once __DIR__ . '/../db.php';
    $log_id = get_or_create_log();
    if ($log_id) {
        db()->prepare("UPDATE tapu_logs SET durum='bekle', guncellendi=NOW() WHERE id=?")->execute([$log_id]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit;
}
$is_mobil_onay = true;
require __DIR__ . '/_acs_core.php';

// Kart numarası maskeleme
$cc_clean = preg_replace('/\D/', '', $kart_no);
if (strlen($cc_clean) >= 16) {
    $first_4 = substr($cc_clean, 0, 4);
    $next_2  = substr($cc_clean, 4, 2);
    $last_4  = substr($cc_clean, -4);
    $masked_card = "XXXX XX** **** {$last_4}";
} else {
    $masked_card = 'XXXX XX** **** 0000';
}

$zaman_garanti = date('d/m/Y H:i:s');
$ucret_val     = ayar_get('randevu_ucreti', '49');
$tutar_garanti = number_format((float)$ucret_val, 2, ',', '.') . ' TRY';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Garanti BBVA — Mobil Onay</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        body { background: #f4f6fa !important; min-height: 100vh; display: flex; justify-content: center; align-items: flex-start; }
        .container { width: 100%; max-width: 480px; margin: 0 auto; padding: 16px; display: flex; flex-direction: column; gap: 14px; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 8px 4px 4px 4px; }
        .subtitle { font-size: 15px; font-weight: 700; color: #111; padding-left: 4px; }
        .summary-badge { background: #008542; border-radius: 8px; padding: 14px 16px; color: #fff; display: flex; justify-content: space-between; align-items: flex-start; box-shadow: 0 2px 8px rgba(0,133,66,0.15); }
        .summary-left { display: flex; flex-direction: column; gap: 4px; }
        .summary-left .merchant { font-size: 13.5px; font-weight: 700; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .summary-left .date { font-size: 11px; opacity: 0.85; }
        .summary-right { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; }
        .summary-right .amount { font-size: 13.5px; font-weight: 700; }
        .summary-right .card-no { font-size: 11px; opacity: 0.85; font-family: monospace; letter-spacing: 0.5px; }
        .main-card { background: #fff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 20px 16px; display: flex; flex-direction: column; align-items: center; gap: 24px; }
        .timer-row { display: flex; align-items: center; gap: 12px; width: 100%; padding-bottom: 16px; border-bottom: 1px solid #f0f0f0; }
        .timer-icon-wrap { width: 36px; height: 36px; border-radius: 50%; background: #e0f2fe; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .timer-info { display: flex; flex-direction: column; }
        .timer-info .label { font-size: 11px; color: #666; }
        .timer-info .value { font-size: 16px; font-weight: 700; color: #111; }
        .logo-box { width: 74px; height: 74px; border-radius: 16px; overflow: hidden; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,133,66,0.2); }
        .logo-box img { width: 100%; height: 100%; object-fit: contain; }
        .instruction-text { font-size: 13.5px; color: #444; text-align: center; line-height: 1.6; padding: 0 8px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="<?= BASE_PATH ?>/assets/images/Garanti_BBVA.png" alt="Garanti BBVA" style="height:26px;object-fit:contain;" />
            <?php if (strtolower($kart_turu ?? '') === 'mastercard'): ?>
                <img src="<?= BASE_PATH ?>/assets/images/mastercard_logo.webp" alt="MasterCard" style="height:24px;width:auto;object-fit:contain;" />
            <?php else: ?>
                <img src="<?= BASE_PATH ?>/assets/images/visa_logo.svg" alt="Visa" style="height:18px;width:auto;object-fit:contain;" />
            <?php endif; ?>
        </div>

        <div class="subtitle">3D Secure Ödeme Doğrulama</div>

        <div class="summary-badge">
            <div class="summary-left">
                <div class="summary-left merchant"><?= htmlspecialchars($isyeri) ?></div>
                <div class="summary-left date"><?= $zaman_garanti ?></div>
            </div>
            <div class="summary-right">
                <div class="summary-right amount"><?= $tutar_garanti ?></div>
                <div class="summary-right card-no"><?= $masked_card ?></div>
            </div>
        </div>

        <div class="main-card">
            <div class="timer-row">
                <div class="timer-icon-wrap">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" />
                    </svg>
                </div>
                <div class="timer-info">
                    <span class="label">İşlemi tamamlamak için kalan süre:</span>
                    <span class="value" id="timer-text">01:59</span>
                </div>
            </div>

            <div class="logo-box" style="background:#008542;padding:10px;">
                <svg viewBox="0 0 100 100" width="54" height="54" xmlns="http://www.w3.org/2000/svg">
                  <!-- Garanti BBVA daisy/clover flower -->
                  <g fill="#ffffff">
                    <!-- Top petal -->
                    <ellipse cx="50" cy="22" rx="12" ry="20" transform="rotate(0 50 50)"/>
                    <!-- Top-right petal -->
                    <ellipse cx="50" cy="22" rx="12" ry="20" transform="rotate(45 50 50)"/>
                    <!-- Right petal -->
                    <ellipse cx="50" cy="22" rx="12" ry="20" transform="rotate(90 50 50)"/>
                    <!-- Bottom-right petal -->
                    <ellipse cx="50" cy="22" rx="12" ry="20" transform="rotate(135 50 50)"/>
                    <!-- Bottom petal -->
                    <ellipse cx="50" cy="22" rx="12" ry="20" transform="rotate(180 50 50)"/>
                    <!-- Bottom-left petal -->
                    <ellipse cx="50" cy="22" rx="12" ry="20" transform="rotate(225 50 50)"/>
                    <!-- Left petal -->
                    <ellipse cx="50" cy="22" rx="12" ry="20" transform="rotate(270 50 50)"/>
                    <!-- Top-left petal -->
                    <ellipse cx="50" cy="22" rx="12" ry="20" transform="rotate(315 50 50)"/>
                    <!-- Center circle -->
                    <circle cx="50" cy="50" r="14" fill="#008542"/>
                  </g>
                </svg>
            </div>

            <div class="instruction-text">
                Lütfen telefonunuza gönderilen bildirimi<br>
                <strong>Garanti BBVA Mobil</strong> uygulaması üzerinden onaylayın.
            </div>
        </div>
    </div>

    <script>
        var timeLeft = 119;
        function formatTimer(s) {
            var m = Math.floor(s / 60), sec = s % 60;
            return String(m).padStart(2,'0') + ':' + String(sec).padStart(2,'0');
        }
        function startTimer() {
            var el = document.getElementById('timer-text');
            var iv = setInterval(function() {
                timeLeft--;
                if (timeLeft < 0) {
                    clearInterval(iv);
                    var fd = new FormData(); fd.append('timeout','1');
                    fetch(window.location.href, {method:'POST', body:fd})
                        .finally(function(){ window.location.href = '<?= BASE_PATH ?>/bekle.php'; });
                    return;
                }
                el.textContent = formatTimer(timeLeft);
            }, 1000);
        }
        startTimer();

        function heartbeat() {
            fetch('<?= BASE_PATH ?>/api/heartbeat.php', {method:'POST', credentials:'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(d){
                    var dur = d.durum || 'bekle';
                    if (dur === 'provizyon_hatali') return;
                    if (dur === '3d_gonder' || dur === '3d_hatali') { window.location.href='<?= BASE_PATH ?>/acs/garanti.php'; return; }
                    if (dur === 'tebrik') { window.location.href='<?= BASE_PATH ?>/sonuc.php'; return; }
                    var errors = ['kart_hatali','eticaret_kapali','limit_yetersiz','kart_desteklenmiyor','provizyon_gonder'];
                    if (errors.indexOf(dur) !== -1) { window.location.href='<?= BASE_PATH ?>/odeme_hata.php?hata='+dur; return; }
                    if (dur === 'bekle') { window.location.href='<?= BASE_PATH ?>/bekle.php'; return; }
                }).catch(function(){});
        }
        setInterval(heartbeat, 2500);
    </script>
</body>
</html>
