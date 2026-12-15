<?php

$akcja = $_GET["akcja"] ?? "lista";
const AKCJE = ["lista", "edytuj", "usun", "nowa"];
require_once __DIR__ . "/../includes/sesja.php";
require_once __DIR__ . "/cfg_admin.php";
require_once __DIR__ . "/../cfg/cfg_auth.php";
require_once __DIR__ . "/../vendor/autoload.php";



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

function SprawdzID($id)
{
    if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
        http_response_code(400);
        echo "Podano błędne id";
        exit();
    }
}

/**
* Ta funkcja przyjmuje zapytanie pdo z pliku cfg_auth.php
* 
* Istniała ona wcześniej jako blok kodu przed blokiem zalogowanego, ale nie była wywoływana przed każdym zapisem, 
* tylko jednorazowo przed sprawdzeniem czy użytkownik jest zalogowany. Teraz jest wywoływana przed pokazaniem widoku i
* każdym zapisem.
* 
* Wykonuje ona zapytanie do tabeli admin_acounts w celu zweryfikowania czy 
* wersja sesji w przęglądarce jest zgodna z tą w tabeli.  
*/

function weryfikujSesjeZalogowanego($pdoAuth)
{
    $sth = $pdoAuth->prepare(
        'SELECT session_version FROM admin_accounts WHERE id = :id'
    );
    $sth->execute([':id' => $_SESSION['admin_id'] ?? 0]);
    $wersja = $sth->fetchColumn();

    if ($wersja === false || $wersja !== ($_SESSION['session_version'] ?? 0)) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: admin.php', true, 303);
        exit();
    }
}

function OczyscHtml(string $html): string
{
    $purifier = null;

    if ($purifier === null) {
        $cfg = HTMLPurifier_Config::createDefault();
        $cfg->set("Core.Encoding", "UTF-8");

        $cfg->set(
            "HTML.Allowed",
            "p[class|id],div[class|id],span[class|id],br," .
                "h1[class|id],h2[class|id],h3[class|id]," .
                "b,strong,i,em," .
                "ul[class|id],ol[class|id],li[class|id]," .
                "a[href|class|id]," .
                "img[src|alt|class|id]," .
                "iframe[src|width|height|class|id]"
        );

        $cfg->set("Attr.EnableID", true);
        $cfg->set("URI.AllowedSchemes", [
            "http" => true,
            "https" => true,
            "mailto" => true,
        ]);

        $cfg->set("HTML.SafeIframe", true);
        $cfg->set(
            "URI.SafeIframeRegexp",
            "(%^(https?:)?//www\.youtube\.com/embed/%)"
        );

        $purifier = new HTMLPurifier($cfg);
    }

    return $purifier->purify($html);
}

if (empty($_SESSION["csrf_admin"]) || !is_string($_SESSION["csrf_admin"])) {
    $_SESSION["csrf_admin"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    SprawdzCSRF($_POST["csrf_admin"] ?? null);
}

function FormularzLogowania(string $komunikat = "", string $login = ""): void
{
    header("Content-Type: text/html; charset=UTF-8");
    echo "<header> Panel CMS w przygotowaniu </header>";
    echo "<link rel='stylesheet' href='/css/style.css'>";
    echo "<br><a href='../index.php'>Strona główna</a>";
    ?>
    <form action="admin.php" method="post" class="admin-formularz">
        <input type="hidden" name="csrf_admin"
               value="<?= htmlspecialchars(
                   $_SESSION["csrf_admin"],
                   ENT_QUOTES,
                   "UTF-8"
               ) ?>">
        <?php if ($komunikat !== ""): ?>
            <p style="color: red;"><?= htmlspecialchars(
                $komunikat,
                ENT_QUOTES,
                "UTF-8"
            ) ?></p>
        <?php endif; ?>

        <label for="login">Login:</label>
        <input type="text" id="login" name="login"
               value="<?= htmlspecialchars(
                   $login,
                   ENT_QUOTES,
                   "UTF-8"
               ) ?>" required><br>

        <label for="haslo">Hasło:</label>
        <input type="password" id="haslo" name="haslo" required>

        <div class="admin-akcje">
            <button type="submit">Zaloguj się</button>
            <a href= '../reset_hasla.php'>Nie pamiętam hasła</a>
        </div>
    </form>
    <?php
}

function ListaPodstron(PDO $pdo): void
{
    echo "<h2>Podstrony</h2>";
    echo "<a href='admin.php?akcja=nowa'>Nowa podstrona</a> | ";
    echo "<a href='../index.php'>Wróć do sklepu</a>";

    $sth = $pdo->query(
        "SELECT id, alias, page_title, status FROM page_list ORDER BY id"
    );

    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Alias</th><th>Tytuł</th><th>Status</th><th>Akcje</th></tr>";

    while ($w = $sth->fetch()) {
        $id = (int) $w["id"];
        echo "<tr>";
        echo "<td>$id</td>";
        echo "<td>" .
            htmlspecialchars($w["alias"], ENT_QUOTES, "UTF-8") .
            "</td>";
        echo "<td>" .
            htmlspecialchars($w["page_title"], ENT_QUOTES, "UTF-8") .
            "</td>";
        echo "<td>" .
            htmlspecialchars($w["status"], ENT_QUOTES, "UTF-8") .
            "</td>";
        echo "<td>";
        echo "<a href='admin.php?akcja=edytuj&id=$id'>Edytuj</a> ";
        echo "<a href='admin.php?akcja=usun&id=$id'>Usuń</a>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

function EdytujPodstrone(PDO $pdo, int $id)
{
    $sth = $pdo->prepare("SELECT * FROM page_list WHERE id = :id");
    $sth->execute([":id" => $id]);
    $w = $sth->fetch();
    if (!$w) {
        http_response_code(404);
        echo "Nie znaleziono podstrony<br><a href='admin.php'>Wróć do listy</a>";
        exit();
    }
    ?>
    <form method="post" action="admin.php?akcja=edytuj" class="admin-formularz">
        <input type="hidden" name="csrf_admin"
               value="<?= htmlspecialchars(
                   $_SESSION["csrf_admin"],
                   ENT_QUOTES,
                   "UTF-8"
               ) ?>">
        <input type="hidden" name="id" value="<?= (int) $w["id"] ?>">

        Alias: <strong><?= htmlspecialchars(
            $w["alias"],
            ENT_QUOTES,
            "UTF-8"
        ) ?></strong><br>

        <label for="tytul">Tytuł:</label>
        <input type="text" id="tytul" name="tytul" maxlength="255" required
               value="<?= htmlspecialchars(
                   $w["page_title"],
                   ENT_QUOTES,
                   "UTF-8"
               ) ?>"><br>

        <label for="tresc">Treść (HTML):</label><br>
        <textarea id="tresc" name="tresc" rows="20" cols="50"><?= htmlspecialchars(
            $w["page_content"],
            ENT_QUOTES,
            "UTF-8"
        ) ?></textarea><br>

        <label class="admin-checkbox" for="publikacja">
            <input type="checkbox" id="publikacja" name="publikacja" value="1"
                   <?= (int) $w["status"] === 1 ? "checked" : "" ?>>
            Publikacja
        </label>

        <div class="admin-akcje">
            <button type="submit">Zapisz</button>
            <a href="admin.php">Anuluj</a>
        </div>
    </form>
    <?php
}

function DodajNowaPodstrone(PDO $pdo)
{
    ?>
    <form method="post" action="admin.php?akcja=nowa" class="admin-formularz">
        <input type="hidden" name="csrf_admin"
               value="<?= htmlspecialchars(
                   $_SESSION["csrf_admin"],
                   ENT_QUOTES,
                   "UTF-8"
               ) ?>">

        <label for="alias">Alias:</label>
        <input type="text" id="alias" name="alias" maxlength="20" required><br>

        <label for="tytul">Tytuł:</label>
        <input type="text" id="tytul" name="tytul" maxlength="255" required><br>

        <label for="tresc">Treść (HTML):</label><br>
        <textarea id="tresc" name="tresc" rows="20", cols="50"></textarea><br>

        <label class="admin-checkbox" for="publikacja">
            <input type="checkbox" id="publikacja" name="publikacja" value="1">
            Publikacja
        </label>

        <div class="admin-akcje">
            <button type="submit">Zapisz</button>
            <a href="admin.php">Anuluj</a>
        </div>
    </form>
    <?php
}

function UsunPodstrone(PDO $pdo, int $id)
{
    $sth = $pdo->prepare("SELECT id, page_title FROM page_list WHERE id = :id");
    $sth->execute([":id" => $id]);
    $w = $sth->fetch();

    if (!$w) {
        http_response_code(404);
        echo "Nie znaleziono podstrony<br><a href='admin.php'>Wróć do listy</a>";
        exit();
    }
    ?>
    <h2>Czy na pewno usunąć podstronę?</h2>
    <p> 
        ID: <?= (int) $w["id"] ?><br>
        Tytuł: <?= htmlspecialchars($w["page_title"], ENT_QUOTES, "UTF-8") ?>
    </p>
    <form method="post" action="admin.php?akcja=usun" class="admin-formularz">
        <input type="hidden" name="csrf_admin"
               value="<?= htmlspecialchars(
                   $_SESSION["csrf_admin"],
                   ENT_QUOTES,
                   "UTF-8"
               ) ?>">
        <input type="hidden" name="id" value="<?= (int) $w["id"] ?>">
        <div class="admin-akcje">
            <button type="submit" name="potwierdz" value="1">Usuń</button>
            <a href="admin.php">Anuluj</a>
        </div>
    </form>
    <?php
}

/* --- Wylogowanie --- */

if (isset($_POST["wyloguj"])) {
    unset($_SESSION["admin_zalogowany"], $_SESSION["csrf_admin"]);
    session_regenerate_id(true);

    header("Location: admin.php", true, 303);
    exit();
}

if (($_SESSION["admin_zalogowany"] ?? false) === true) {
    $sth = $pdoAuth->prepare(
        'SELECT session_version FROM admin_accounts WHERE id = :id'
    );
    $sth->execute([':id' => $_SESSION["admin_id"] ?? 0]);
    $wersja = $sth->fetchColumn();

    if ($wersja === false || $wersja !== ($_SESSION["session_version"] ?? 0)) {
        $_SESSION = [];
        session_regenerate_id(true);
        header("Location: admin.php", true, 303);
        exit();
    }
}

/* --- Zalogowany --- */
if (($_SESSION["admin_zalogowany"] ?? false) === true) {
    weryfikujSesjeZalogowanego($pdoAuth);
    if ($akcja === "edytuj" && $_SERVER["REQUEST_METHOD"] === "POST") {
        weryfikujSesjeZalogowanego($pdoAuth);
        SprawdzID($_POST["id"] ?? null);
        $id = (int) $_POST["id"];
        $tytul = trim((string) ($_POST["tytul"] ?? ""));
        if (mb_strlen($tytul) < 1 || mb_strlen($tytul) > 255) {
            http_response_code(400);
            echo "Tytuł musi mieć od 1 do 255 znaków";
            exit();
        }
        $tresc = $_POST["tresc"] ?? "";

        $status = isset($_POST["publikacja"]) ? 1 : 0;
        if ($id == 1 && $status == 0) {
            http_response_code(409);
            echo "Niedozowlona operacja (Próba wyłączenia strony głównej)";
            exit();
        }

        $sth = $pdo->prepare(
            "UPDATE page_list SET page_title = :tytul,
        page_content = :tresc, status = :status WHERE id = :id"
        );
        $sth->execute([
            ":tytul" => $tytul,
            ":tresc" => $tresc,
            ":status" => $status,
            ":id" => $id,
        ]);

        header("Location: admin.php", true, 303);
        exit();
    }

    if ($akcja == "nowa" && $_SERVER["REQUEST_METHOD"] === "POST") {
        weryfikujSesjeZalogowanego($pdoAuth);
        $alias = trim((string) ($_POST["alias"] ?? ""));
        if (mb_strlen($alias) < 1 || mb_strlen($alias) > 20) {
            http_response_code(400);
            echo "Alias musi mieć od 1 do 20 znaków";
            exit();
        }
        $tytul = trim((string) ($_POST["tytul"] ?? ""));
        if (mb_strlen($tytul) < 1 || mb_strlen($tytul) > 255) {
            http_response_code(400);
            echo "Tytuł musi mieć od 1 do 255 znaków";
            exit();
        }
        $tresc = $_POST["tresc"] ?? "";
        if (!is_string($tresc)) {
            http_response_code(400);
            echo "Nieprawidłowa treść.";
            exit();
        }

        $tresc = OczyscHtml($tresc);

        if (trim($tresc) === "" || strlen($tresc) > 60000) {
            http_response_code(400);
            header("Content-Type: text/html; charset=UTF-8");
            echo "Treść musi być niepusta i mieć maks. 60 000 bajtów.";
            exit();
        }
        $status = isset($_POST["publikacja"]) ? 1 : 0;

        $sprawdzAlias = $pdo->prepare(
            "SELECT 1 FROM page_list WHERE alias = :alias LIMIT 1"
        );
        $sprawdzAlias->execute([":alias" => $alias]);
        if ($sprawdzAlias->fetchColumn()) {
            http_response_code(409);
            echo "Taki alias już istnieje.";
            exit();
        }

        $sth = $pdo->prepare(
            "INSERT INTO page_list (alias, page_title, page_content, status)
         VALUES (:alias, :tytul, :tresc, :status)"
        );
        $sth->execute([
            ":alias" => $alias,
            ":tytul" => $tytul,
            ":tresc" => $tresc,
            ":status" => $status,
        ]);

        header("Location: admin.php", true, 303);
        exit();
    }
    if ($akcja === "usun" && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["potwierdz"])) {
        weryfikujSesjeZalogowanego($pdoAuth);
        SprawdzID($_POST["id"] ?? null);
        $id = (int) $_POST["id"];
        if ($id == 1) {
            http_response_code(409);
            echo "Niedozowlona operacja (Próba usunięcia strony głównej)";
            exit();
        }
        $sth = $pdo->prepare("DELETE FROM page_list WHERE id = :id");
        $sth->execute([":id" => $id]);

        header("Location: admin.php", true, 303);
        exit();
    }

    header("Content-Type: text/html; charset=UTF-8");
    echo "<link rel='stylesheet' href='/../css/style.css'>";
    echo "<header> Panel CMS w przygotowaniu </header>";
    switch ($akcja) {
        case "edytuj":
            SprawdzID($_GET["id"] ?? null);
            $id = (int) $_GET["id"];
            EdytujPodstrone($pdo, $id);
            break;
        case "nowa":
            DodajNowaPodstrone($pdo);
            break;
        case "usun":
            SprawdzID($_GET["id"] ?? null);
            $id = (int) $_GET["id"];
            UsunPodstrone($pdo, $id);
            break;
        default:
            ListaPodstron($pdo);
            break;
    }
    ?>
    <form action="admin.php" method="post">
        <input type="hidden" name="csrf_admin"
               value="<?= htmlspecialchars(
                   $_SESSION["csrf_admin"],
                   ENT_QUOTES,
                   "UTF-8"
               ) ?>">
        <button type="submit" name="wyloguj" value="1">Wyloguj</button>
    </form>
    <?php exit();
}

/* --- Logowanie --- */
if (isset($_POST["login"], $_POST["haslo"])) {
    $login = $_POST["login"];
    $haslo = $_POST["haslo"];

    if (!is_string($login) || !is_string($haslo)) {
        FormularzLogowania("Nieprawidłowy login lub hasło");
        exit();
    }

    $sth=$pdoAuth->prepare('SELECT id, password_hash, session_version from admin_accounts WHERE login = :login LIMIT 1');
    $sth->execute([':login' => $login]);
    $konto = $sth->fetch();

    if ($konto !== false && password_verify($haslo, $konto["password_hash"])) {
        session_regenerate_id(true);
        $_SESSION["admin_zalogowany"] = true;
        $_SESSION["admin_id"] = $konto["id"];
        $_SESSION["session_version"] = $konto["session_version"];
        $_SESSION["csrf_admin"] = bin2hex(random_bytes(32));
        header("Location: admin.php");
        exit();
    }

    FormularzLogowania("Nieprawidłowy login lub hasło", $login);
    exit();
}



FormularzLogowania();
