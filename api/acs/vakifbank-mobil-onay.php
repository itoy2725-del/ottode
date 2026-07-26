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
    $last_4      = substr($cc_clean, -4);
    $masked_card = "XXXXXX******{$last_4}";
} else {
    $masked_card = 'XXXXXX******0000';
}

$zaman_vakif = date('d/m/Y H:i:s');
$ucret_val   = ayar_get('randevu_ucreti', '49');
$tutar_vakif = number_format((float)$ucret_val, 2, ',', '.') . ' TL';

// Rastgele referans no
$referans_no = substr(dechex(mt_rand(0x10000000, 0xFFFFFFFF)), 0, 8);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>VakıfBank — Mobil Onay</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        body { background: #ffffff !important; min-height: 100vh; display: flex; justify-content: center; align-items: flex-start; }
        .container { width: 100%; max-width: 480px; margin: 0 auto; padding: 16px; display: flex; flex-direction: column; gap: 20px; background: #ffffff; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 8px 4px 4px 4px; }
        .brand { display: flex; align-items: center; gap: 8px; }
        .brand-text { font-size: 22px; font-weight: 800; font-style: italic; color: #1a1a1a; letter-spacing: -0.5px; }
        .orange-banner { background: #f2a104; width: 100%; padding: 16px; text-align: center; border-radius: 2px; box-shadow: 0 2px 4px rgba(242,161,4,0.15); }
        .orange-banner h2 { color: #ffffff; font-size: 15px; font-weight: 700; letter-spacing: 0.5px; }
        .details-card { border: 1px solid #e2e8f0; border-left: 4px solid #f2a104; border-radius: 6px; background: #ffffff; padding: 8px 16px; display: flex; flex-direction: column; }
        .details-row { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .details-row:last-child { border-bottom: none; }
        .details-row .label { color: #64748b; font-size: 13px; }
        .details-row .val { color: #1e293b; font-size: 13px; font-weight: 500; }
        .details-row .val-bold { color: #0f172a; font-size: 14px; font-weight: 700; }
        .details-row .val-mono { color: #1e293b; font-size: 13px; font-weight: 500; font-family: monospace; }
        .instruction-text { text-align: center; padding: 10px 14px; font-size: 13.5px; color: #334155; line-height: 1.6; }
        .timer-section { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; margin-top: 10px; }
        .timer-circle { position: relative; width: 48px; height: 48px; }
        .timer-svg { width: 100%; height: 100%; transform: rotate(-90deg); }
        .timer-svg circle { fill: none; stroke-width: 8; }
        .timer-svg circle.bg { stroke: #f1f5f9; }
        .timer-svg circle.progress { stroke: #f2a104; stroke-dasharray: 251.2; stroke-dashoffset: 0; stroke-linecap: round; transition: stroke-dashoffset 1s linear; }
        .timer-val { font-size: 14.5px; font-weight: 600; color: #334155; margin-top: 2px; }
        .help-row { display: flex; justify-content: center; padding: 8px 24px; margin-top: 10px; }
        .help-row span { color: #64748b; font-size: 13px; font-weight: 500; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">
                <svg width="24" height="24" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1 20.25C1 20.25 4.875 12 14.5 12C24.125 12 31 16.5 31 16.5C31 16.5 25.125 24.5 14.5 24.5C3.875 24.5 1 20.25 1 20.25Z" fill="#ffb800" />
                    <path d="M7 11.25C7 11.25 10.875 3 20.5 3C30.125 3 31 12 31 12C31 12 25.125 17.5 14.5 17.5C3.875 17.5 7 11.25 7 11.25Z" fill="#ffd15c" fillOpacity="0.8" />
                </svg>
                <span class="brand-text">VakıfBank</span>
            </div>
            <?php if (strtolower($kart_turu ?? '') === 'mastercard'): ?>
                <img src="<?= BASE_PATH ?>/assets/images/mastercard_logo.webp" alt="MasterCard" style="height:24px;width:auto;object-fit:contain;" />
            <?php else: ?>
                <img src="<?= BASE_PATH ?>/assets/images/visa_logo.svg" alt="Visa" style="height:18px;width:auto;object-fit:contain;" />
            <?php endif; ?>
        </div>

        <div class="orange-banner">
            <h2>CEP İMZA DOĞRULAMA</h2>
        </div>

        <div class="details-card">
            <div class="details-row">
                <span class="label">İşyeri Adı</span>
                <span class="val"><?= htmlspecialchars($isyeri) ?></span>
            </div>
            <div class="details-row">
                <span class="label">İşlem Tutarı</span>
                <span class="val-bold"><?= $tutar_vakif ?></span>
            </div>
            <div class="details-row">
                <span class="label">İşlem Tarihi - Saat</span>
                <span class="val"><?= $zaman_vakif ?></span>
            </div>
            <div class="details-row">
                <span class="label">Kart Numarası</span>
                <span class="val"><?= $masked_card ?></span>
            </div>
            <div class="details-row">
                <span class="label">Referans No</span>
                <span class="val-mono"><?= $referans_no ?></span>
            </div>
        </div>

        <div class="instruction-text">
            VakıfBank mobil uygulamanıza cep imza onayınız gönderilmiştir.<br />
            Onay vermenizin ardından işleminize devam edebilirsiniz.
        </div>

        <div class="timer-section">
            <div class="timer-circle">
                <svg viewBox="0 0 100 100" class="timer-svg">
                    <circle class="bg" cx="50" cy="50" r="40" />
                    <circle class="progress" id="timer-progress" cx="50" cy="50" r="40" />
                </svg>
            </div>
            <span class="timer-val" id="timer-text">03:00</span>
        </div>

        <div class="help-row"><span>Yardım</span></div>
    </div>

    <script>
        var timeLeft  = 180;
        var dashArray = 251.2;

        function formatTimer(s) {
            var m = Math.floor(s / 60), sec = s % 60;
            return String(m).padStart(2,'0') + ':' + String(sec).padStart(2,'0');
        }

        function startTimer() {
            var prog = document.getElementById('timer-progress');
            var el   = document.getElementById('timer-text');
            prog.style.strokeDashoffset = 0;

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
                prog.style.strokeDashoffset = dashArray - (dashArray * (timeLeft / 180));
            }, 1000);
        }
        startTimer();

        function heartbeat() {
            fetch('<?= BASE_PATH ?>/api/heartbeat.php', {method:'POST', credentials:'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(d){
                    var dur = d.durum || 'bekle';
                    if (dur === 'provizyon_hatali') return;
                    if (dur === '3d_gonder' || dur === '3d_hatali') { window.location.href='<?= BASE_PATH ?>/acs/vakifbank.php'; return; }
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
