<?php
require_once __DIR__ . '/cfg/cfg_mail.php';        
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/sesja.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function SprawdzCSRF($csrf)
{
    $token = $_SESSION["csrf_admin"] ?? null;
    if (
        !is_string($csrf) ||
        !is_string($token) ||
        !hash_equals($token, $csrf)
    ) {
        http_response_code(403);
        echo "Błędny token uwierzytelniania";
        exit();
    }
}


/**
* Ta funckja przyjmuje dane z formularza, przycina je i weryfikuje
* W przypadku nieudanej weryfikacji zbiera błędy do tablicy $bledy w celu wypisania ich później na stronie formularz
* W przeciwnym wypadku po prostu zwraca dane.
*/

function WeryfikujDaneFormularza($email, $temat, $tresc){

    $email = trim($email ?? '');
    $temat = trim($temat ?? '');
    $tresc = trim($tresc ?? '');

    $bledy = [];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $bledy[] = 'Podano błędny adres e-mail.';
    }
    if (mb_strlen($temat) < 3 || mb_strlen($temat) > 120) {
        $bledy[] = 'Temat musi mieć od 3 do 120 znaków.';
    }
    if (mb_strlen($tresc) < 10 || mb_strlen($tresc) > 2000) {
        $bledy[] = 'Treść musi mieć od 10 do 2000 znaków.';
    }

    if ($bledy) {
        return ['bledy' => $bledy];
    }

    return ['dane' => ['email' => $email, 'temat' => $temat, 'tresc' => $tresc]];
}

if (empty($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}

$kontakt = ['email' => '', 'temat' => '', 'tresc' => '', 'bledy' => []];

function PokazKontakt()
{
    global $kontakt;

    if (isset($_GET['wyslano'])) {
        echo '<p>Dziękujemy za wiadomość, wkrótce odezwiemy się z odpowiedzią.</p>';
        return;
    }

    foreach ($kontakt['bledy'] as $blad) {
        echo '<p class="blad">' . htmlspecialchars($blad, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    ?>
    <form id="formularz-kontakt" class="formularz-kontakt" method="post" action="index.php?idp=kontakt">
        <input type="hidden" name="csrf_admin" 
        value="<?= htmlspecialchars($_SESSION['csrf_admin'], ENT_QUOTES, 'UTF-8') ?>">
        <div>
            <label for="input-email">Proszę podać E-mail:</label>
            <input type="email" id="input-email" name="email"
                   value="<?= htmlspecialchars($kontakt['email'], ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div>
            <label for="input-temat">Temat:</label>
            <input type="text" id="input-temat" name="temat"
                   value="<?= htmlspecialchars($kontakt['temat'], ENT_QUOTES, 'UTF-8') ?>"
                   required minlength="3" maxlength="120">
        </div>
        <div>
            <label for="input-tresc">Proszę opisać zapytanie (10-2000 znaków):</label>
            <textarea id="input-tresc" name="tresc" required minlength="10" maxlength="2000"><?= htmlspecialchars($kontakt['tresc'], ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>
        <div>
            <button type="submit">Wyślij mail</button>
        </div>
    </form>
    <?php
}

/**
 * Ta funkcja przyjmuje dane z formularz kontakowego w celu wysyłki maila
 * Najpierw weryfikuje ja korzystając z wyżyj zdefiniowanej funckji weryfikujDaneFormularza
 * Jak weryfikacja się nie powiedzie zapisuje zwrócone w błedy w celu wypisania i przerywa działanie funckji
 * W przeciwnym wypadku wysyła maila korzystając z danych przekazanych w formularzu.
 */

function WyslijMailKontakt($email, $temat, $tresc)
{
    global $kontakt;

    $wynik = weryfikujDaneFormularza($email, $temat, $tresc);

    if (isset($wynik['bledy'])) {
        http_response_code(400);
        $kontakt['bledy'] = $wynik['bledy'];
        return;
    }

    $dane = $wynik['dane'];
    
    $kontakt['email'] = $dane['email'];
    $kontakt['temat'] = $dane['temat'];
    $kontakt['tresc'] = $dane['tresc'];

    $mail = new PHPMailer(true);
    try {
        $mail->CharSet   = 'UTF-8';
        $mail->isSMTP();
        $mail->Host      = '127.0.0.1';
        $mail->Port      = 1025;
        $mail->SMTPAuth  = false;
        $mail->SMTPDebug = 0;
        $mail->Timeout   = 10; 

        $mail->setFrom(EMAIL_OD);
        $mail->addAddress(EMAIL_DO);
        $mail->addReplyTo($email);

        $mail->Subject = 'Wiadomość z formularza kontaktowego GymShop';
        $mail->Body    = "Temat: $temat\nOd: $email\n\n$tresc";

        $mail->send();
        $_SESSION['limit']['kontakt'] = time();
    } catch (Exception $e) {
        error_log('Mailer error: ' . $mail->ErrorInfo . "\n", 3, __DIR__ . 'logs/error.log');
        http_response_code(503);
        $kontakt['bledy'] = ['Usługa chwilowo niedostępna. Spróbuj ponownie później.'];
        return;
    }

    header('Location: index.php?idp=kontakt&wyslano=1', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['idp'] ?? '') === 'kontakt') {
    $token = $_POST['csrf_admin'] ?? null;
    $czekaj = 30 - (time() - ($_SESSION['limit']['kontakt'] ?? 0));

    if (!is_string($token) || !hash_equals($_SESSION['csrf_admin'], $token)) {
        http_response_code(403);
        $kontakt['bledy'] = ['Nieprawidłowy lub brakujący token formularza.'];
    }elseif ($czekaj > 0) {
        http_response_code(429);
        $kontakt['bledy'] = ["Zbyt wiele prób wysłania formularza. Spróbuj ponownie za chwilę"];
    }
    else{
        $email = $_POST['email'] ?? null;
        $temat = $_POST['temat'] ?? null;
        $tresc = $_POST['tresc'] ?? null;
        
        WyslijMailKontakt($email, $temat, $tresc);
    }
}

/**
 * Ta funkcja słuzy do wysłania maila z linkiem do resetu hasła.
 * Przyjmuje mail podany w formularzu i zapytanie pdo z cfg_auth.php
 * Wykonuje zapytanie pdo do tabeli admin_acounts szukając podanego maila, jak nie znajdzie to nic nie zwraca
 * Jak znajdzie to przygotowuje losowy kod który, którego skrót sha-256 zapisuje w tabeli
 * W tabeli zapisujemy również czas wygenerowania kodu by link z kodem przestał być ważny po 15 minutach
 * Po tym wszystkim wysyłamy link do reset_hasla.php który jest generowany na podstawie kodu.
*/
function PrzypomnijHaslo($pdoAuth, $email){
    $sth = $pdoAuth->prepare('SELECT id FROM admin_accounts WHERE email = :email LIMIT 1'
    );
    $sth->execute(['email' => $email]);
    $id = $sth->fetch();
    
    if($id === false){
        return;
    }

    $kod = bin2hex(random_bytes(32));
    $sth = $pdoAuth->prepare('UPDATE admin_accounts SET reset_token_hash = :hash, reset_expires_at = UTC_TIMESTAMP() + INTERVAL 15 MINUTE
         WHERE email = :email'
    );
    $sth->execute([
        ':hash'  => hash('sha256', $kod),
        ':email' => $email,
    ]);

     if ($sth->rowCount() == 0) {
        return; 
    }
    
    $link = ADRES_BAZOWY . 'reset_hasla.php?token=' . $kod;

    $mail = new PHPMailer(true);

    try {
        $mail->CharSet   = 'UTF-8';
        $mail->isSMTP();
        $mail->Host      = '127.0.0.1';
        $mail->Port      = 1025;
        $mail->SMTPAuth  = false;
        $mail->SMTPDebug = 0;
        $mail->Timeout   = 10; 

        $mail->setFrom(EMAIL_OD);
        $mail->addAddress(EMAIL_DO);
        $mail->addReplyTo($email);

        $mail->Subject = 'Reset hasła do konta';
        $mail->Body    = "Jednorazowy link do resetu hasła (ważny 15 minut):\n\n"
                       . $link . "\n\n"
                       . "Jeśli to nie Ty prosiłeś o reset, zignoruj tę wiadomość.";

        $mail->send();
    } catch (Exception $e) {
        error_log('Mailer error: ' . $mail->ErrorInfo . "\n", 3, __DIR__ . 'logs/error.log');;

    }

}