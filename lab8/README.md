# Laboratorium 7: PHP i panel administracyjny CMS

Wersja produktu: 1.7

## Uruchomienie projektu

1. Zainstaluj XAMPP.
2. Skopiuj folder projektu do katalogu `htdocs`, np. `C:\xampp\htdocs\lab6`.
3. W panelu XAMPP uruchom moduł **Apache**.
4. W panelu XAMPP uruchom moduł **MySQL**.
5. Otwórz w przeglądarce `http://localhost/lab7/`.

Jeśli Apache działa na innym porcie, dopisz go do adresu, np. `http://localhost:8080/lab7/`.

## Odtworzenie bazy danych

1. Otwórz w przeglądarce `http://localhost/phpmyadmin`
2. Utwórz bazę danych **moja_strona** za pomocą kodu w `sql\schema.sql`
3. W bazie moja_strona utwórz tabele **page_list** za pomocą kodu w `sql\seed.sql.
4. Utwórz lokalnego użytkownika z dostępem SELECT do page_list.
5. Utwórz lokalnego admina z dostępem SELECT, UPDATE, INSERt i DELETE do page_list
6. ADMIN_HASH wygeneruj wpisując do terminal php -r "echo password_hash('twoje_hasło', PASSWORD_DEFAULT);"
7. Utwórz plik konfiguracyjny cfg.php i admin.cfg.php na podstawie schematu z cfg.example.php i admin.cfg.example.php, podstaw swoje dane.

## Pseudokod obsługi zapisu

```
$akcja = POBIERZ akcja z url, jeżeli brak, ustaw na 'lista'

JEŻELI brak csrf_admin w sesji LUB nie jest tekstem
    $_SESSION['csrf_admin'] = losowy token (bin2hex(random_bytes(32)))

JEŻELI metoda żądania = POST
    $csrf = POBIERZ csrf_admin z $_POST, jeżeli brak, ustaw na null
    $token = POBIERZ csrf_admin z sesji, jeżeli brak, ustaw na null
    JEŻELI $csrf nie jest tekstem LUB $token nie jest tekstem LUB hash_equals($token, $csrf) = fałsz
        Odpowiedź http 403
        Podaj komunikat
        ZAKOŃCZ PROGRAM

JEŻELI w $_POST istnieje wyloguj
    Usuń z sesji admin_zalogowany i csrf_admin
    Zmień id sesji
    Przekieruj na admin.php (http 303)
    ZAKOŃCZ PROGRAM


SPRAWDŹ UPRAWNIENIA

JEŻELI $_SESSION['admin_zalogowany'] = true

    JEŻELI $akcja = 'edytuj' ORAZ metoda żądania = POST
        $id = POBIERZ id z $_POST, jeżeli brak, ustaw na null
        JEŻELI $id nie jest dodatnią liczbą całkowitą
            Odpowiedź http 400
            Podaj komunikat
            ZAKOŃCZ PROGRAM

        $tytul = POBIERZ tytul z $_POST, jeżeli brak, ustaw na '' i usuń białe znaki
        JEŻELI długość $tytul < 1 LUB długość $tytul > 255
            Odpowiedź http 400
            Podaj komunikat
            ZAKOŃCZ PROGRAM

        $tresc = POBIERZ tresc z $_POST, jeżeli brak, ustaw na ''
        $status = JEŻELI publikacja istnieje w $_POST, to 1, w przeciwnym razie 0

        JEŻELI $id = 1 ORAZ $status = 0
            Odpowiedź http 409
            Podaj komunikat
            ZAKOŃCZ PROGRAM

        $zapisz = zapytanie sql UPDATE page_list ustaw page_title = :tytul, page_content = :tresc, status = :status gdzie id = :id (placeholdery, bez aliasu)
        Wykonaj $zapisz z wartościami $tytul, $tresc, $status, $id

        Przekieruj na admin.php (http 303)
        ZAKOŃCZ PROGRAM


    JEŻELI $akcja = 'nowa' ORAZ metoda żądania = POST
        $alias = POBIERZ alias z $_POST, jeżeli brak, ustaw na '' i usuń białe znaki
        JEŻELI długość $alias < 1 LUB długość $alias > 20
            Odpowiedź http 400
            Podaj komunikat
            ZAKOŃCZ PROGRAM

        $tytul = POBIERZ tytul z $_POST, jeżeli brak, ustaw na '' i usuń białe znaki
        JEŻELI długość $tytul < 1 LUB długość $tytul > 255
            Odpowiedź http 400
            Podaj komunikat
            ZAKOŃCZ PROGRAM

        $tresc = POBIERZ tresc z $_POST, jeżeli brak, ustaw na ''
        JEŻELI $tresc nie jest tekstem
            Odpowiedź http 400
            Podaj komunikat
            ZAKOŃCZ PROGRAM
        $tresc = oczyść $tresc przez HTML Purifier
        JEŻELI $tresc jest pusta LUB rozmiar $tresc > 60000 bajtów
            Odpowiedź http 400
            Podaj komunikat
            ZAKOŃCZ PROGRAM

        $status = JEŻELI publikacja istnieje w $_POST, to 1, w przeciwnym razie 0

        $sprawdzAlias = zapytanie sql o 1 z page_list gdzie alias = :alias(placeholder)
        JEŻELI alias już istnieje
            Odpowiedź http 409
            Podaj komunikat
            ZAKOŃCZ PROGRAM

        $zapisz = zapytanie sql INSERT do page_list (alias, page_title, page_content, status) wartości (:alias, :tytul, :tresc, :status)
        Wykonaj $zapisz z wartościami $alias, $tytul, $tresc, $status

        Przekieruj na admin.php (http 303)
        ZAKOŃCZ PROGRAM


    JEŻELI $akcja = 'usun' ORAZ metoda żądania = POST ORAZ istnieje potwierdz
        $id = POBIERZ id z $_POST, jeżeli brak, ustaw na null
        JEŻELI $id nie jest dodatnią liczbą całkowitą
            Odpowiedź http 400
            Podaj komunikat
            ZAKOŃCZ PROGRAM
        JEŻELI $id = 1
            Odpowiedź http 409
            Podaj komunikat
            ZAKOŃCZ PROGRAM

        $usun = zapytanie sql DELETE z page_list gdzie id = :id(placeholder)
        Wykonaj $usun z wartością $id

        Przekieruj na admin.php (http 303)
        ZAKOŃCZ PROGRAM

    Pokaż widok zależny od $akcja (lista, edytuj, nowa, usun)
    ZAKOŃCZ PROGRAM


JEŻELI w $_POST istnieją login i haslo
    JEŻELI login lub haslo nie jest tekstem
        Pokaż formularz logowania z komunikatem
        ZAKOŃCZ PROGRAM
    JEŻELI login = ADMIN_LOGIN ORAZ password_verify(haslo, ADMIN_HASH)
        Zmień id sesji
        $_SESSION['admin_zalogowany'] = true
        $_SESSION['csrf_admin'] = nowy losowy token
        Przekieruj na admin.php
        ZAKOŃCZ PROGRAM
    Pokaż formularz logowania z komunikatem
    ZAKOŃCZ PROGRAM

Pokaż formularz logowania
```

Uprawnienia serwer sprawdza w bloku SPRAWDŹ UPRAWNIENIA, po tokenie CSRF i przed jakimkolwiek zapisem.

## Wyniki prób

| Próba | Kroki | Oczekiwany wynik | Rzeczywisty wynik |
|---|---|---|---|
| Dostęp do panelu | Otwórz `admin.php` bez logowania, a następnie wyślij bezpośrednio POST dodania, edycji i usunięcia | Bez logowania widać formularz, a nie listę ani edytor. Bezpośredni POST dodania, edycji i usunięcia daje 403, baza pozostaje bez zmian. | Bez logowania widać formularz logowania, a nie listę ani edytor. Bezpośredni POST dodania, edycji i usunięcia daje 403, baza pozostaje bez zmian. |
| Logowanie i sesja | Zaloguj się błędnym hasłem, następnie poprawnym (porównaj id sesji), wyloguj się i spróbuj zapisu | Błędne hasło ponownie pokazuje formularz i nie ustawia flagi. Poprawne logowanie zmienia id sesji i otwiera panel. Po wylogowaniu zapis jest zablokowany, a wcześniejszy wybór w katalogu pozostaje. | Błędne hasło ponownie pokazuje formularz i nie ustawia flagi. Poprawne logowanie zmienia id sesji i otwiera panel. Po wylogowaniu zapis jest zablokowany, a wcześniejszy wybór w katalogu pozostaje. |
| Dodanie i publikacja | Dodaj szkic, opublikuj go, sprawdź menu i adres publiczny, spróbuj dodać powtórzony alias | Dodaj szkic, potem go opublikuj. Zmieniają się menu i dostępność adresu publicznego. Powtórzony alias daje 409 bez utworzenia rekordu. | Szkic zostaje dodany, a po publikacji zmieniają się menu i dostępność adresu publicznego. Powtórzony alias daje 409 bez utworzenia rekordu. |
| Edycja i odświeżenie | Zmień tytuł i treść, zapisz, odśwież stronę, zapisz bez zmian | Zmień tytuł i treść. Id i alias pozostają te same. Widać POST 303, potem GET 200; odświeżenie nie ponawia operacji. Zapis niezmienionych pól też kończy się sukcesem. | Tytuł i treść się zmieniają, id i alias pozostają te same. Widać POST 303, potem GET 200; odświeżenie nie ponawia operacji. Zapis niezmienionych pól też kończy się sukcesem. |
| Usuwanie i strona główna | Otwórz ekran usuwania przez GET, anuluj, potwierdź usunięcie rekordu, spróbuj usunąć i wyłączyć `glowna` | GET i anulowanie nie usuwają. Potwierdzony POST usuwa tylko wskazany rekord. Usunięcie lub wyłączenie głównej daje 409. Inne strony działają. | GET i anulowanie nie usuwają. Potwierdzony POST usuwa tylko wskazany rekord. Usunięcie lub wyłączenie głównej daje 409. Inne strony działają. |
| Walidacja i token CSRF | Wyślij pusty tytuł, id równe 0, tablicę zamiast id, niepoprawny alias, nieistniejące id, brak tokenu i zmieniony token | Pusty tytuł, id równe 0, tablica zamiast id i niepoprawny alias: 400. Nieistniejące dodatnie id: 404. Brak lub zmiana tokenu: 403. Dane nie zmieniają się. | Pusty tytuł, id równe 0, tablica zamiast id i niepoprawny alias dają 400. Nieistniejące dodatnie id daje 404. Brak lub zmiana tokenu daje 403. Dane nie zmieniają się. |
| Treść HTML i stare funkcje | Wstaw skrypt, zdarzenie `onclick` i zamknięcie textarea, sprawdź panel i sklep, a potem polskie znaki, filmy, AJAX i katalog z sesją | Próba wstawienia skryptu, zdarzenia onclick i zamknięcia textarea nie uruchamia kodu w panelu ani sklepie. Zachowane są polskie znaki, trzy filmy, AJAX i katalog z sesją. | Skrypt, zdarzenie onclick i zamknięcie textarea nie uruchamiają kodu w panelu ani sklepie. Polskie znaki, trzy filmy, AJAX i katalog z sesją działają jak wcześniej. |
| Awaria połączenia panelu | Ustaw błędny port w `cfg_admin.php`, otwórz panel, sprawdź publiczny odczyt, przywróć port | Błędny port w `cfg_admin.php` daje 500 bez szczegółów technicznych. Publiczny odczyt przez `cfg.php` nadal działa. Przywróć port po próbie. | Błędny port w `cfg_admin.php` daje 500 bez szczegółów technicznych. Publiczny odczyt przez `cfg.php` nadal działa. Po próbie port został przywrócony. |
