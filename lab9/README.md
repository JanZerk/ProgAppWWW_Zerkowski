# Laboratorium 8: Kontakt i reset hasła w CMS

Wersja produktu: 1.8

## Uruchomienie projektu

1. Zainstaluj XAMPP.
2. Skopiuj folder projektu do katalogu `htdocs`, np. `C:\xampp\htdocs\lab6`.
3. W panelu XAMPP uruchom moduł **Apache**.
4. W panelu XAMPP uruchom moduł **MySQL**.
5. Otwórz w przeglądarce `http://localhost/lab8/`.
6. Pobierz Composera z oficjalnej strony i zainstaluj wpisując `composer install` w terminalu bedąc w katalogu projektu.
7. Pobierz mailpit z oficjalnej strony i uruchom wpisując mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025 w terminalu.
8. Utwórz plik na logi błędów w logs/error.log


Jeśli Apache działa na innym porcie, dopisz go do adresu, np. `http://localhost:8080/lab7/`.

## Odtworzenie bazy danych

1. Otwórz w przeglądarce `http://localhost/phpmyadmin`
2. Utwórz bazę danych **moja_strona** za pomocą kodu w `sql\schema.sql`
3. W bazie danych moja_strona utwórz tabele **page_list** za pomocą kodu w `sql\seed.sql.
4. W bazie danych moja_strona utwórz tabele **admin_accounts** za pomocą kodu w `sql\08_admin.sql.
4. Utwórz lokalnego użytkownika z dostępem SELECT do page_list (Do odczytu strony)
5. Utwórz lokalnego użytkownika z dostępem SELECT, UPDATE, INSERt i DELETE do page_list (Do edycji danych na stronie)
6. Utwórz lokalnego użytkowika z dostępem SELECT i UPDATE do admin_accounts (Do logowania i resetu hasła)
7. ADMIN_HASH wygeneruj wpisując do terminal php -r "echo password_hash('twoje_hasło', PASSWORD_DEFAULT);"
8. Utwórz plik konfiguracyjny cfg.php i admin.cfg.php i cfg_auth.php, schematy plików znajdują się na repo.
## Pliki według odpowiedzialności

- **Widok:** `index.php`, `src/showpage.php`, `src/contact.php`
- **Dostęp do bazy:** `admin/cfg_admin.php`, `cfg/cfg_auth.php`, `cfg/cfg.php`
- **Panel:** `admin/admin.php`, `reset_hasla.php`, `src/contact.php`
- **Wysyłka:** `src/contact.php`, `reset_hasla.php`, `cfg/cfg_mail.php`


# Wyniki testów przed

| Próba | Kroki | Oczekiwany wynik | Rzeczywisty wynik |
|---|---|---|---|
| Widoki i katalog | Otwórz stronę główną i podstronę Filmy, sprawdź style i żądanie AJAX do `status.php`, wejdź pod nieznany alias, w katalogu przefiltruj produkty i odśwież stronę | Strona główna, Filmy, style i AJAX do `status.php` działają. Nieznany alias daje 404. Katalog filtruje produkty i zapamiętuje wybór. | Strona główna, Filmy, style i AJAX do `status.php` działają. Nieznany alias dał 404. Katalog filtruje produkty i zapamiętuje wybór. |
| Edycja i dostęp do CMS | Zapisz treść jako szkic, sprawdź menu, opublikuj stronę i ponownie sprawdź menu, wyloguj się i otwórz ten sam adres edycji | Zapisz treść szkicu. Strona pojawia się w menu dopiero po publikacji. Po wylogowaniu ten sam adres edycji nie pokazuje formularza. | Treść szkicu została zapisana. Strona pojawiła się w menu dopiero po publikacji. Po wylogowaniu ten sam adres edycji nie pokazał formularza. |
| Kontakt i poczta | Wyślij poprawne zgłoszenie, sprawdź kod odpowiedzi i Mailpit, odśwież stronę, wyłącz Mailpit i wyślij zgłoszenie po upływie limitu, następnie włącz pocztę | Poprawne zgłoszenie daje 303 i jedną wiadomość w Mailpit. Odświeżenie nie ponawia wysyłki. Przy wyłączonym Mailpit po upływie limitu widzisz 503. Włącz pocztę po próbie. | Poprawne zgłoszenie dało 303 i jedną wiadomość w Mailpit. Odświeżenie nie ponowiło wysyłki. Przy wyłączonym Mailpit po upływie limitu pojawił się 503. Poczta została włączona po próbie. |
| Reset hasła i sesja | W pierwszym profilu przeglądarki zaloguj się i zapisz wybór w katalogu, w drugim zresetuj hasło, użyj linku ponownie, zaloguj się nowym hasłem, odśwież pierwszy profil | Zaloguj się i zapisz wybór w katalogu w pierwszym profilu przeglądarki. W drugim zresetuj hasło. Użyty link daje 400, nowe hasło działa. W pierwszym profilu po odświeżeniu dostęp do panelu znika, wybór zostaje. | Z uwagi na błędne przypisanie linków niektóre czynności prowadziły do plików katalogu lab8, ścieżki zostały poprawione. Użyty link dał 400, nowe hasło działa. W pierwszym profilu po odświeżeniu dostęp do panelu zniknął, a wybór w katalogu został zachowany. |
| Błąd danych przy edycji | W zalogowanym panelu otwórz własny adres edycji z `id` równym 0, sprawdź kod odpowiedzi i zawartość bazy | W zalogowanym panelu otwórz własny adres edycji z `id` równym 0. Serwer odrzuca ten identyfikator kodem 400. Treści w bazie pozostają bez zmian. | Serwer odrzucił identyfikator `id` równy 0 kodem 400. Treści w bazie pozostały bez zmian. |
| Start z czystej kopii | W nowej kopii z Git wykonaj `composer install`, odtwórz bazę, konto, konfigurację i pocztę według README, sprawdź sklep, panel i wysyłkę | W nowej kopii z Git wykonaj `composer install`. Odtwórz bazę, konto, konfigurację i pocztę według README. Sklep, panel i wysyłka działają z tej kopii. | W README brakowało instrukcji zainstalowania composera, została dodana. Po `composer install` i odtworzeniu bazy, konta, konfiguracji i poczty według README sklep, panel i wysyłka działają z nowej kopii. |

# Żądania aplikacji

## 1. Odczyt podstrony

| Element | Opis |
|---|---|
| **Metoda i adres** | `GET index.php?idp={alias}` (np. `index.php?idp=filmy`) |
| **Pola wejściowe** | `idp` (`$_GET`): alias podstrony, tekst identyfikujący rekord w `page_list` |
| **Funkcja sprawdzająca dane** | `[nazwa funkcji walidującej alias]`: sprawdza obecność pola, typ, format i zakres wartości przed wywołaniem `PokazPodstrone()` |
| **Operacja na bazie** | `PokazPodstrone($pdo, $alias)`: `SELECT id, page_title, page_content FROM page_list WHERE alias = :alias AND status = 1 LIMIT 1` (`prepare()` + `execute()`) |
| **Sukces** | Rekord znaleziony: funkcja zwraca tablicę z `id`, `page_title`, `page_content`, a serwer zwraca stronę z treścią (**200**) |
| **Błąd** | Nieprawidłowy alias: `[kod, np. 400/404]`. Brak rekordu lub status inny niż 1: funkcja zwraca `null`, serwer odpowiada **404**. Wyjątek `PDOException`: zapis do `logs/error.log`, komunikat „Błąd po stronie serwera” i **500** |

## 2. Zapis edycji w CMS

| Element | Opis |
|---|---|
| **Metoda i adres** | `POST admin.php?akcja=edytuj` (formularz wyświetla `EdytujPodstrone($pdo, $id)`) |
| **Pola wejściowe** | `csrf_admin`: token CSRF z formularza, porównywany z `$_SESSION["csrf_admin"]`<br>`id`: identyfikator podstrony (liczba całkowita)<br>`tytul`: tytuł, wymagany, od 1 do 255 znaków (po `trim()`)<br>`tresc`: treść HTML podstrony<br>`publikacja`: pole wyboru, obecność pola oznacza `status = 1` (opublikowana), brak pola oznacza `status = 0`<br>Alias nie podlega edycji |
| **Funkcje sprawdzające dane** | `SprawdzCSRF($_POST["csrf_admin"] ?? null)`: wywoływana dla każdego żądania POST, sprawdza zgodność tokenu z sesją `[zachowanie przy błędzie]`<br>`weryfikujSesjeZalogowanego($pdoAuth)`: sprawdza, czy administrator jest zalogowany `[zachowanie przy braku sesji]`<br>`SprawdzID($_POST["id"] ?? null)`: sprawdza obecność i poprawność `id` `[zachowanie przy błędzie]`<br>Walidacja tytułu: długość 1–255 znaków (`mb_strlen`)<br>Reguła biznesowa: strona główna (`id = 1`) nie może zostać wyłączona |
| **Operacja na bazie** | `UPDATE page_list SET page_title = :tytul, page_content = :tresc, status = :status WHERE id = :id` (`prepare()` + `execute()`, wszystkie dane wiązane parametrami) |
| **Sukces** | Przekierowanie `303 See Other` do `admin.php` |
| **Błąd** | Nieprawidłowy token CSRF, brak sesji, nieprawidłowe `id`: `[kody i komunikaty]`<br>Tytuł krótszy niż 1 lub dłuższy niż 255 znaków: **400** i komunikat „Tytuł musi mieć od 1 do 255 znaków”<br>Próba wyłączenia strony głównej (`id = 1`, brak `publikacja`): **409** i komunikat „Niedozowlona operacja (Próba wyłączenia strony głównej)”<br>Nieistniejąca podstrona przy wyświetlaniu formularza (`EdytujPodstrone()`): **404** i link powrotu do `admin.php` |

## 3. Wysyłka formularza kontaktowego

| Element | Opis |
|---|---|
| **Metoda i adres** | `POST index.php?idp=kontakt` (formularz wyświetla `PokazKontakt()`) |
| **Pola wejściowe** | `csrf_admin`: token CSRF z formularza, porównywany z `$_SESSION["csrf_admin"]`<br>`email`: adres e-mail klienta<br>`temat`: 3–120 znaków<br>`tresc`: 10–2000 znaków |
| **Funkcje sprawdzające dane** | Weryfikacja tokenu CSRF (`hash_equals`) i limit prób: jedno wysłanie na 30 s w sesji (`$_SESSION["limit"]["kontakt"]`)<br>`WeryfikujDaneFormularza($email, $temat, $tresc)`: po `trim()` sprawdza format e-maila (`FILTER_VALIDATE_EMAIL`) oraz długość tematu i treści (`mb_strlen`). Zwraca `['dane' => ...]` albo `['bledy' => [...]]` |
| **Operacja na poczcie** | `WyslijMailKontakt($email, $temat, $tresc)`: PHPMailer przez SMTP (`127.0.0.1:1025`), nadawca `EMAIL_OD` i odbiorca `EMAIL_DO` z konfiguracji (`cfg_mail.php`), e-mail klienta wyłącznie jako `Reply-To`. Temat wiadomości jest stały, a temat i treść od klienta trafiają do ciała maila |
| **Sukces** | Przekierowanie `303 See Other` na `index.php?idp=kontakt&wyslano=1` i komunikat z podziękowaniem |
| **Błąd** | Nieprawidłowy lub brakujący token: **403** i komunikat „Nieprawidłowy lub brakujący token formularza.”<br>Przekroczony limit prób: **429** i komunikat o zbyt wielu próbach<br>Błędy walidacji: **400** i lista komunikatów nad formularzem (wszystkie ujęte w `htmlspecialchars`)<br>Błąd wysyłki (wyjątek PHPMailera): szczegóły w `error_log`, **503** i komunikat „Usługa chwilowo niedostępna. Spróbuj ponownie później.” |

## 4. Ustawienie nowego hasła

Poprzedza je prośba o link: formularz `POST reset_hasla.php` z polami `csrf_admin` i `email`, limit jednej prośby na 30 s w sesji (**429** po przekroczeniu), potem `PrzypomnijHaslo($pdoAuth, $email)`. Odpowiedź jest zawsze taka sama (**303** na `reset_hasla.php?wyslano=1`), niezależnie od tego, czy konto istnieje.

| Element | Opis |
|---|---|
| **Metoda i adres** | `GET reset_hasla.php?token={kod}`: wyświetla formularz, nie zużywa kodu<br>`POST reset_hasla.php`: zapis nowego hasła |
| **Pola wejściowe** | `csrf_admin`: token CSRF z formularza, porównywany z `$_SESSION["csrf_admin"]`<br>`token`: jednorazowy kod z linku (64 znaki szesnastkowe)<br>`haslo1`, `haslo2`: nowe hasło i jego powtórzenie |
| **Funkcje sprawdzające dane** | Weryfikacja tokenu CSRF (`hash_equals`) dla każdego POST<br>`ZnajdzKontoPoKodzie($pdoAuth, $kod)`: sprawdza format kodu (`/^[0-9a-f]{64}$/`) i szuka konta po skrócie SHA-256, z ważnym czasem (`reset_expires_at > UTC_TIMESTAMP()`). Zwraca `id` konta albo `null`<br>Walidacja hasła: oba pola są tekstem, są identyczne (`hash_equals`), mają co najmniej 12 znaków (`mb_strlen`) i najwyżej 72 bajty (`strlen`) |
| **Operacja na bazie** | Jeden `UPDATE admin_accounts SET password_hash, reset_token_hash = NULL, reset_expires_at = NULL, session_version = session_version + 1 WHERE id = :id AND reset_token_hash = :hash AND reset_expires_at > UTC_TIMESTAMP()` (`prepare()` + `execute()`, hasło przez `password_hash()`) |
| **Sukces** | `rowCount() === 1`: usunięcie `admin_zalogowany` z sesji, nowy token CSRF, `session_regenerate_id(true)` i przekierowanie **303** do `admin/admin.php`. Kod jest zużyty, a inne sesje unieważnione przez `session_version` |
| **Błąd** | Nieprawidłowy token CSRF: **403** „Błędny token uwierzytelniania”<br>Kod błędny, wygasły lub zużyty (GET, POST albo `rowCount() !== 1`): **400** „Link jest nieprawidłowy lub wygasł.”<br>Pola hasła nie są tekstem: **400** „Nieprawidłowe dane.”<br>Hasła różne, za krótkie lub za długie: ponowne wyświetlenie formularza z komunikatem (kod odpowiedzi 200) |

### 1. Pobranie strony po aliasie

```sql
SELECT id, page_title, page_content
FROM page_list
WHERE alias = :alias AND status = 1
LIMIT 1
```

- **Ile wierszy:** najwyżej 1. Zero, gdy alias nie istnieje albo strona nie jest opublikowana (`status = 1`), a wtedy odpowiedzią jest 404.
- **Co to zapewnia:** warunek `alias = :alias` to porównanie przez równość, a kolumna `alias` ma `[klucz unikalny]`, więc pasuje najwyżej jeden wiersz. `LIMIT 1` dodatkowo ogranicza wynik po stronie zapytania. Filtr `status = 1` ukrywa wersje nieopublikowane.

### 2. Lista stron w menu

```sql
SELECT alias, page_title
FROM page_list
WHERE status = 1
ORDER BY id
```

- **Ile wierszy:** wszystkie opublikowane strony (`status = 1`), bez `LIMIT`. Liczba wierszy zależy od liczby opublikowanych podstron, a wynik trafia do tablicy `alias => page_title` (`PDO::FETCH_KEY_PAIR`).
- **Co to zapewnia:** warunek `status = 1` pomija strony nieopublikowane, więc menu nie zawiera linków do stron, które zwracają 404. `ORDER BY id` daje stałą kolejność pozycji w menu, zgodną z kolejnością dodawania stron. Zapytanie nie ma parametrów od użytkownika, więc nie ma ryzyka SQL Injection. Wybór dwóch kolumn zamiast `SELECT *` ogranicza przesyłane dane.
### 3. Zapis podstrony po `id`

```sql
UPDATE page_list
SET page_title = :tytul, page_content = :tresc, status = :status
WHERE id = :id
```

- **Ile wierszy:** najwyżej 1 zmieniony. Dla nieistniejącego `id` zero, bez błędu.
- **Co to zapewnia:** `WHERE id = :id` to porównanie przez równość z kluczem głównym, więc dotyczy jednego rekordu. Bez `WHERE` zmieniłoby się wszystko, dlatego warunek jest tu kluczowy. Dodatkowo kod blokuje wyłączenie strony głównej (`id = 1`).

### Wykonanie Explain dla zapytania

```sql
EXPLAIN SELECT id, page_title, page_content
FROM page_list
WHERE alias = 'filmy' AND status = 1
```

| id | select_type | table | type | possible_keys | key | key_len | ref | rows | Extra |
|---|---|---|---|---|---|---|---|---|---|
| 1 | SIMPLE | page_list | ALL | NULL | NULL | NULL | NULL | 5 | Using where |


- **Kolumna `key`:** `NULL`
- **Wniosek:** plan nie wskazuje użycia indeksu (`type = ALL`, `possible_keys = NULL`). Baza przegląda całą tabelę (`rows = 5`) i sprawdza warunek `alias = 'filmy' AND status = 1` w każdym wierszu (`Using where`). Kolumna `alias` nie ma indeksu, więc baza nie ma z czego wybrać.
# Wyniki testów po

| Próba | Kroki | Oczekiwany wynik | Rzeczywisty wynik |
|---|---|---|---|
| Widoki i katalog | Otwórz stronę główną i podstronę Filmy, sprawdź style i żądanie AJAX do `status.php`, wejdź pod nieznany alias, w katalogu przefiltruj produkty i odśwież stronę | Strona główna, Filmy, style i AJAX do `status.php` działają. Nieznany alias daje 404. Katalog filtruje produkty i zapamiętuje wybór. | Strona główna, Filmy, style i AJAX do `status.php` działają. Nieznany alias dał 404. Katalog filtruje produkty i zapamiętuje wybór. |
| Edycja i dostęp do CMS | Zapisz treść jako szkic, sprawdź menu, opublikuj stronę i ponownie sprawdź menu, wyloguj się i otwórz ten sam adres edycji | Zapisz treść szkicu. Strona pojawia się w menu dopiero po publikacji. Po wylogowaniu ten sam adres edycji nie pokazuje formularza. | Treść szkicu została zapisana. Strona pojawiła się w menu dopiero po publikacji. Po wylogowaniu ten sam adres edycji nie pokazał formularza. |
| Kontakt i poczta | Wyślij poprawne zgłoszenie, sprawdź kod odpowiedzi i Mailpit, odśwież stronę, wyłącz Mailpit i wyślij zgłoszenie po upływie limitu, następnie włącz pocztę | Poprawne zgłoszenie daje 303 i jedną wiadomość w Mailpit. Odświeżenie nie ponawia wysyłki. Przy wyłączonym Mailpit po upływie limitu widzisz 503. Włącz pocztę po próbie. | Poprawne zgłoszenie dało 303 i jedną wiadomość w Mailpit. Odświeżenie nie ponowiło wysyłki. Przy wyłączonym Mailpit po upływie limitu pojawił się 503. Poczta została włączona po próbie. |
| Reset hasła i sesja | W pierwszym profilu przeglądarki zaloguj się i zapisz wybór w katalogu, w drugim zresetuj hasło, użyj linku ponownie, zaloguj się nowym hasłem, odśwież pierwszy profil | Zaloguj się i zapisz wybór w katalogu w pierwszym profilu przeglądarki. W drugim zresetuj hasło. Użyty link daje 400, nowe hasło działa. W pierwszym profilu po odświeżeniu dostęp do panelu znika, wybór zostaje. | Użyty link dał 400, nowe hasło działa. W pierwszym profilu po odświeżeniu dostęp do panelu zniknął, a wybór w katalogu został zachowany. |
| Błąd danych przy edycji | W zalogowanym panelu otwórz własny adres edycji z `id` równym 0, sprawdź kod odpowiedzi i zawartość bazy | W zalogowanym panelu otwórz własny adres edycji z `id` równym 0. Serwer odrzuca ten identyfikator kodem 400. Treści w bazie pozostają bez zmian. | Serwer odrzucił identyfikator `id` równy 0 kodem 400. Treści w bazie pozostały bez zmian. |
| Start z czystej kopii | W nowej kopii z Git wykonaj `composer install`, odtwórz bazę, konto, konfigurację i pocztę według README, sprawdź sklep, panel i wysyłkę | W nowej kopii z Git wykonaj `composer install`. Odtwórz bazę, konto, konfigurację i pocztę według README. Sklep, panel i wysyłka działają z tej kopii. | Po `composer install` i odtworzeniu bazy, konta, konfiguracji i poczty według README sklep, panel i wysyłka działają z nowej kopii. |
