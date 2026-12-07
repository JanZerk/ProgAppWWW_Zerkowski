<?php
require_once __DIR__ . "/cfg_mail.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

//Create an instance; passing `true` enables exceptions
$mail = new PHPMailer(true);

try {
    //Server settings
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;                      
    $mail->isSMTP();                                            
    $mail->Host       = '127.0.0.1';                     
    $mail->SMTPAuth   = false;                                        
    $mail->Port       = 1025;                                    

    //Recipients
    $mail->setFrom($emailOd);
    $mail->addAddress($emailDo);   



    $mail->isHTML(true);                                  //Set email format to HTML
    $mail->Subject = 'Here is the subject';
    $mail->Body    = 'This is the HTML message body <b>in bold!</b>';
    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

    $mail->send();
    echo 'Message has been sent';
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}

function PokazKontakt(){
    ?>
    <form id="formularz-kontakt" method="post" action="kontakt.html">
    <div>
        <label for="input-email">Proszę podać E-mail :</label>
        <input type="email" id="input-email" name="email" required>
    </div>
    <div>
        <label for="input-produkt">Którego produktu dotyczy zapytanie? :</label>
        <select id="input-produkt" name="produkt" required>
            <option value="">Wybierz produkt</option>
            <option value="produkt1">Kettlebell</option>
            <option value="produkt2">Shaker</option>
            <option value="produkt3">Tanktop</option>
        </select>
    </div>
    <div>
        <label for="input-ilosc">Liczba sztuk produktu (1-5):</label>
        <input type="number" id="input-ilosc" name="ilosc" required min="1" max="5" step="1">
        <p id="wartosc-zapytania"></p>
    </div>
    <div>
        <label for="input-wiadomosc">Proszę opisać zapytanie (10-500 znaków):</label>
        <textarea id="input-wiadomosc" name="wiadomosc" required minlength="10" maxlength="500"></textarea>
    </div>
    <p id="blad-wiadomosc" hidden>Proszę podać wiadomość z minimum 10 znaków</p>
    <div>
        <button type="submit">Sprawdź zapytanie</button>
    </div>
    <div id="podglad" hidden>
        <h2>Podgląd zapytania</h2>
        <p>Produkt: <span id="podglad-produkt"></span></p>
        <p>Liczba sztuk: <span id="podglad-ilosc"></span></p>
        <p>Wartość zapytania: <span id="podglad-wartosc"></span></p>
        <p>Wiadomość: <span id="podglad-wiadomosc"></span></p>
    </div>
</form>
<?php
}







