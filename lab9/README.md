# Laboratorium 8: Kontakt i reset hasła w CMS

Wersja produktu: 1.7

## Uruchomienie projektu

1. Zainstaluj XAMPP.
2. Skopiuj folder projektu do katalogu `htdocs`, np. `C:\xampp\htdocs\lab6`.
3. W panelu XAMPP uruchom moduł **Apache**.
4. W panelu XAMPP uruchom moduł **MySQL**.
5. Otwórz w przeglądarce `http://localhost/lab8/`.
6. Pobierz mailpit z oficjalnej strony i uruchom wpisując mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025 w terminalu.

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


## 1. Formularz kontaktowy

**Przebieg**

1. GET `index.php?idp=kontakt` pokazuje formularz z ukrytym polem `csrf_admin`.
2. POST sprawdza kolejno: CSRF, poprawność danych, limit czasu (30 s w sesji).
3. PHPMailer wysyła jedną wiadomość (UTF-8): `From` z konfiguracji, `To` właściciel, `Reply-To` nadawca.
4. Po sukcesie **303** i GET, więc odświeżenie nie wysyła wiadomości ponownie.

| Sytuacja | Kod |
|---|---|
| Błędny e-mail lub puste pole | 400 |
| Brak lub zły CSRF | 403 |
| Zbyt szybka ponowna wysyłka | 429 |
| Poczta niedostępna (szczegóły tylko w `error_log`) | 503 |


## 2. Reset hasła
**Krok 1: prośba o link**

1. Link „Nie pamiętam hasła” prowadzi do `reset_hasla.php`.
2. POST: CSRF, poprawność adresu, limit 30 s.
3. `PrzypomnijHaslo()` losuje kod `bin2hex(random_bytes(32))`, zapisuje **tylko jego SHA-256** oraz ważność `UTC_TIMESTAMP() + INTERVAL 15 MINUTE`. Nowa prośba nadpisuje poprzedni kod.
4. Link `ADRES_BAZOWY/reset_hasla.php?token=KOD` trafia wyłącznie na adres zapisany przy koncie.
5. Zawsze **303** i ten sam tekst: „Jeśli adres należy do konta, sprawdź skrzynkę”. Odpowiedź nie zdradza, czy konto istnieje.

**Krok 2: otwarcie linku**

GET z kodem tylko sprawdza jego ważność (nie zużywa go) i pokazuje dwa pola hasła. Kod trafia do ukrytego pola `token`. Nagłówki: `Cache-Control: no-store`, `Referrer-Policy: no-referrer`.

**Krok 3: nowe hasło**

POST (bez parametrów w URL) wykonuje jeden `UPDATE`: zapisuje `password_hash()`, zeruje pola resetu, zwiększa `session_version` o 1. W `WHERE` wymaga zgodnego skrótu kodu i `reset_expires_at > UTC_TIMESTAMP()`. Sukces to dokładnie jeden zmieniony wiersz, potem czyszczenie danych logowania w sesji i **303** do logowania.

**Błędy**

| Sytuacja | Kod |
|---|---|
| Brak lub zły CSRF | 403 |
| Zbyt szybka kolejna prośba | 429 |
| Nieznany adres lub błąd poczty (tylko log) | 303, jak przy sukcesie |
| Kod błędny, zużyty, zastąpiony lub wygasły | 400 |
| Hasła różne lub za krótkie (min. 12 znaków) | formularz z komunikatem, kod nadal ważny |






## Wyniki prób

| Próba | Kroki | Oczekiwany wynik | Rzeczywisty wynik |
|---|---|---|---|
| Kontakt i odświeżenie | Wyślij wiadomość z polskimi znakami, sprawdź Mailpit, odśwież stronę po wysłaniu | Jest jeden e-mail z poprawnymi From, To i Reply-To. Po POST 303 następuje GET; odświeżenie nie wysyła drugi raz. | Jest jeden e-mail z poprawnymi From, To i Reply-To. Po POST 303 następuje GET; odświeżenie nie wysyła drugi raz. |
| Błędy i awaria poczty | Wyślij błędny e-mail i puste pole, wyślij bez CSRF, wyślij ponownie zbyt szybko, wyłącz Mailpit i wyślij po upływie limitu | Błędny e-mail lub puste pole: 400. Brak CSRF: 403. Zbyt szybka ponowna wysyłka: 429. Przy wyłączonym Mailpit, po upływie limitu, kontakt daje 503. | Błędny e-mail lub puste pole dają 400. Brak CSRF daje 403. Zbyt szybka ponowna wysyłka daje 429. Przy wyłączonym Mailpit, po upływie limitu, kontakt daje 503. |
| Prośba o link | Poproś o reset dla znanego i nieznanego adresu, sprawdź Mailpit, treść wiadomości i bazę | Znany i nieznany adres dają ten sam komunikat i kod odpowiedzi. Mailpit odbiera link tylko dla istniejącego konta. W bazie jest skrót kodu; w wiadomości nie ma hasła. | Znany i nieznany adres dają ten sam komunikat i kod odpowiedzi. Mailpit odbiera link tylko dla istniejącego konta. W bazie jest skrót kodu; w wiadomości nie ma hasła. |
| Zmiana hasła i sesja | Otwórz link dwa razy przez GET, ustaw nowe hasło, spróbuj zalogować się starym i nowym hasłem, sprawdź sesję sprzed resetu | Dwa wejścia przez GET nie zużywają linku. Po zmianie stare hasło jest odrzucane, a nowe pozwala się zalogować. Sesja sprzed resetu traci dostęp do CMS, ale zachowuje wybór produktu. | Dwa wejścia przez GET nie zużywają linku. Po zmianie stare hasło jest odrzucane, a nowe pozwala się zalogować. Sesja sprzed resetu traci dostęp do CMS, ale zachowuje wybór produktu. |
| Ważność linku | Użyj linku ponownie po zmianie hasła, poproś o drugi link i użyj pierwszego, ustaw lokalnie termin ważności na czas przeszły i użyj linku | Użyty i zastąpiony link dają 400. Próba z wygasłym linkiem też daje 400 i nie zmienia hasła. | Użyty i zastąpiony link dają 400. Próba z wygasłym linkiem też daje 400 i nie zmienia hasła. |
| Funkcje z poprzednich zajęć | Zapisz podstronę w panelu, sprawdź ukrycie szkicu, katalog, filmy i AJAX, przywróć ustawienia i dane testowe | Panel nadal zapisuje podstrony, szkic jest ukryty, a katalog, filmy i AJAX działają. Ustawienia i dane testowe zostają przywrócone po próbach. | Panel nadal zapisuje podstrony, szkic jest ukryty, a katalog, filmy i AJAX działają. Ustawienia i dane testowe zostały przywrócone po próbach. |