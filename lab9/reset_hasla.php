<?php
require_once __DIR__ . "/includes/sesja.php";
require_once __DIR__ . "/cfg/cfg_auth.php";
require_once __DIR__ . "src/contact.php";

header("Cache-Control: no-store");
header("Referrer-Policy: no-referrer");

if (empty($_SESSION["csrf_admin"]) || !is_string($_SESSION["csrf_admin"])) {
    $_SESSION["csrf_admin"] = bin2hex(random_bytes(32));
}

function ZnajdzKontoPoKodzie(PDO $pdo, mixed $kod): ?int
{
    if (!is_string($kod) || !preg_match('/^[0-9a-f]{64}$/', $kod)) {
        return null;
    }
    $sth = $pdo->prepare('SELECT id FROM admin_accounts WHERE reset_token_hash = :hash AND reset_expires_at > UTC_TIMESTAMP() LIMIT 1'
    );
    $sth->execute([':hash' => hash('sha256', $kod)]);
    $id = $sth->fetchColumn();
    return $id === false ? null : $id;
}

$blad = "";
$email = "";
$kod = "";
$tryb  = "prosba";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrf = $_POST["csrf_admin"] ?? null;
    if (!is_string($csrf) || !hash_equals($_SESSION["csrf_admin"], $csrf)) {
        http_response_code(403);
        exit("Błędny token uwierzytelniania");
}


if (isset($_POST["token"])) {
        $kod = $_POST["token"];
        $id  = ZnajdzKontoPoKodzie($pdoAuth, $kod);

        if ($id === null) {
            http_response_code(400);
            $tryb = "nieprawidlowy";
        } else {
            $tryb = "nowe_haslo";
            $h1 = $_POST["haslo1"] ?? null;
            $h2 = $_POST["haslo2"] ?? null;

            if (!is_string($h1) || !is_string($h2)) {
                http_response_code(400);
                $blad = "Nieprawidłowe dane.";
            } elseif (!hash_equals($h1, $h2)) {
                $blad = "Hasła nie są takie same.";
            } elseif (mb_strlen($h1) < 12) {
                $blad = "Hasło musi mieć co najmniej 12 znaków.";
            } elseif (strlen($h1) > 72) {
                $blad = "Hasło może mieć maksymalnie 72 bajty.";
            } else {
                $sth = $pdoAuth->prepare(
                    'UPDATE admin_accounts
                     SET password_hash = :ph,
                         reset_token_hash = NULL,
                         reset_expires_at = NULL,
                         session_version = session_version + 1
                     WHERE id = :id
                       AND reset_token_hash = :hash
                       AND reset_expires_at > UTC_TIMESTAMP()'
                );
                $sth->execute([
                    ':ph'   => password_hash($h1, PASSWORD_DEFAULT),
                    ':id'   => $id,
                    ':hash' => hash('sha256', $kod),
                ]);

                if ($sth->rowCount() === 1) {

                unset($_SESSION["admin_zalogowany"]);
                $_SESSION["csrf_admin"] = bin2hex(random_bytes(32)); 
                session_regenerate_id(true);
                    
                header("Location: admin/admin.php", true, 303);
                exit();
                }
                
                http_response_code(400);
                $tryb = "nieprawidlowy";
            }
        }
    } else {
        $email = $_POST["email"] ?? "";
        if (!is_string($email)) {
            $email = "";
        }
        $email = trim($email);

        if (mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $blad = "Podaj poprawny adres e-mail.";
        } else {
            $czekaj = 30 - (time() - ($_SESSION["limit"]["reset"] ?? 0));
            if ($czekaj > 0) {
                http_response_code(429);
                $blad = "Wysłano niedawno prośbę o reset hasła. Spróbuj ponownie za chwilę.";
            } else {
                $_SESSION["limit"]["reset"] = time();
                PrzypomnijHaslo($pdoAuth, $email);

                header("Location: reset_hasla.php?wyslano=1", true, 303);
                exit();
            }
        }
    }
} elseif (isset($_GET["token"])) {
    if (ZnajdzKontoPoKodzie($pdoAuth, $_GET["token"]) !== null) {
        $tryb = "nowe_haslo";
        $kod  = $_GET["token"];
    } else {
        http_response_code(400);
        $tryb = "nieprawidlowy";
    }
} elseif (isset($_GET["wyslano"])) {
    $tryb = "wyslano";
}
?>

<?php if ($tryb === "wyslano"): ?>
    <p>Jeśli adres należy do konta, sprawdź skrzynkę</p>
    <a href="admin/admin.php">Wróć do logowania</a>

<?php elseif ($tryb === "nieprawidlowy"): ?>
    <p>Link jest nieprawidłowy lub wygasł.</p>
    <a href="reset_hasla.php">Poproś o nowy link</a>

<?php elseif ($tryb === "nowe_haslo"): ?>
    <?php if ($blad !== ""): ?>
        <p style="color: red;"><?= htmlspecialchars($blad, ENT_QUOTES, "UTF-8") ?></p>
    <?php endif; ?>

    <h1>Ustaw nowe hasło</h1>
    <form method="post" action="reset_hasla.php" class="admin-formularz">
        <input type="hidden" name="csrf_admin"
               value="<?= htmlspecialchars($_SESSION["csrf_admin"], ENT_QUOTES, "UTF-8") ?>">
        <input type="hidden" name="token"
               value="<?= htmlspecialchars($kod, ENT_QUOTES, "UTF-8") ?>">

        <label for="haslo1">Nowe hasło:</label>
        <input type="password" id="haslo1" name="haslo1" minlength="12"
               autocomplete="new-password" required><br>

        <label for="haslo2">Powtórz hasło:</label>
        <input type="password" id="haslo2" name="haslo2" minlength="12"
               autocomplete="new-password" required>

        <button type="submit">Ustaw hasło</button>
    </form>

<?php else: ?>
    <?php if ($blad !== ""): ?>
        <p style="color: red;"><?= htmlspecialchars($blad, ENT_QUOTES, "UTF-8") ?></p>
    <?php endif; ?>

    <h1>Formularz resetu hasła</h1>
    <form method="post" action="reset_hasla.php" class="admin-formularz">
        <input type="hidden" name="csrf_admin"
               value="<?= htmlspecialchars($_SESSION["csrf_admin"], ENT_QUOTES, "UTF-8") ?>">
        <label for="email">E-mail:</label>
        <input type="email" id="email" name="email" maxlength="254" required
               value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>">
        <button type="submit">Wyślij</button>
    </form>
    <a href=<?= ADRES_BAZOWY . "admin/admin.php" ?>>Wróć do logowania</a>
<?php endif; ?>