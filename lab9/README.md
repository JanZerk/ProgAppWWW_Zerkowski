# Laboratorium 8: Kontakt i reset hasła w CMS

Wersja produktu: 1.8

## Uruchomienie projektu

1. Zainstaluj XAMPP.
2. Skopiuj folder projektu do katalogu `htdocs`, np. `C:\xampp\htdocs\lab6`.
3. W panelu XAMPP uruchom moduł **Apache**.
4. W panelu XAMPP uruchom moduł **MySQL**.
5. Otwórz w przeglądarce `http://localhost/lab8/`.
6. Pobierz Composera z oficjalnej strony i zainstaluj wpisując `composer install` w terminalu bedąc w katalogu projektu.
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




# Wyniki testów

| Próba | Kroki | Oczekiwany wynik | Rzeczywisty wynik |
|---|---|---|---|
| Widoki i katalog | Otwórz stronę główną i podstronę Filmy, sprawdź style i żądanie AJAX do `status.php`, wejdź pod nieznany alias, w katalogu przefiltruj produkty i odśwież stronę | Strona główna, Filmy, style i AJAX do `status.php` działają. Nieznany alias daje 404. Katalog filtruje produkty i zapamiętuje wybór. | Strona główna, Filmy, style i AJAX do `status.php` działają. Nieznany alias dał 404. Katalog filtruje produkty i zapamiętuje wybór. |
| Edycja i dostęp do CMS | Zapisz treść jako szkic, sprawdź menu, opublikuj stronę i ponownie sprawdź menu, wyloguj się i otwórz ten sam adres edycji | Zapisz treść szkicu. Strona pojawia się w menu dopiero po publikacji. Po wylogowaniu ten sam adres edycji nie pokazuje formularza. | Treść szkicu została zapisana. Strona pojawiła się w menu dopiero po publikacji. Po wylogowaniu ten sam adres edycji nie pokazał formularza. |
| Kontakt i poczta | Wyślij poprawne zgłoszenie, sprawdź kod odpowiedzi i Mailpit, odśwież stronę, wyłącz Mailpit i wyślij zgłoszenie po upływie limitu, następnie włącz pocztę | Poprawne zgłoszenie daje 303 i jedną wiadomość w Mailpit. Odświeżenie nie ponawia wysyłki. Przy wyłączonym Mailpit po upływie limitu widzisz 503. Włącz pocztę po próbie. | Poprawne zgłoszenie dało 303 i jedną wiadomość w Mailpit. Odświeżenie nie ponowiło wysyłki. Przy wyłączonym Mailpit po upływie limitu pojawił się 503. Poczta została włączona po próbie. |
| Reset hasła i sesja | W pierwszym profilu przeglądarki zaloguj się i zapisz wybór w katalogu, w drugim zresetuj hasło, użyj linku ponownie, zaloguj się nowym hasłem, odśwież pierwszy profil | Zaloguj się i zapisz wybór w katalogu w pierwszym profilu przeglądarki. W drugim zresetuj hasło. Użyty link daje 400, nowe hasło działa. W pierwszym profilu po odświeżeniu dostęp do panelu znika, wybór zostaje. | Z uwagi na błędne przypisanie linków niektóre czynności prowadziły do plików katalogu lab8, ścieżki zostały poprawione. Użyty link dał 400, nowe hasło działa. W pierwszym profilu po odświeżeniu dostęp do panelu zniknął, a wybór w katalogu został zachowany. |
| Błąd danych przy edycji | W zalogowanym panelu otwórz własny adres edycji z `id` równym 0, sprawdź kod odpowiedzi i zawartość bazy | W zalogowanym panelu otwórz własny adres edycji z `id` równym 0. Serwer odrzuca ten identyfikator kodem 400. Treści w bazie pozostają bez zmian. | Serwer odrzucił identyfikator `id` równy 0 kodem 400. Treści w bazie pozostały bez zmian. |
| Start z czystej kopii | W nowej kopii z Git wykonaj `composer install`, odtwórz bazę, konto, konfigurację i pocztę według README, sprawdź sklep, panel i wysyłkę | W nowej kopii z Git wykonaj `composer install`. Odtwórz bazę, konto, konfigurację i pocztę według README. Sklep, panel i wysyłka działają z tej kopii. | W README brakowało instrukcji zainstalowania composera, została dodana. Po `composer install` i odtworzeniu bazy, konta, konfiguracji i poczty według README sklep, panel i wysyłka działają z nowej kopii. |