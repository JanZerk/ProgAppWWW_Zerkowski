<?php
$dsn = 'mysql:host=exampleHost;port=examplePort;dbname=exampleDataBase;charset=utf8mb4';
$user = 'your admin user';
$password= 'your admin password';
const ADMIN_LOGIN = 'your admin user';
const ADMIN_HASH = 'your admin hash' ; 


try{
	$pdo = new PDO($dsn, $user, $password);
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
	$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
}catch(PDOException $e) {
	error_log($e->getMessage() . "\n", 3 , __DIR__ . "/../logs/error.log");
    http_response_code(500);
    echo "Błąd po stronie serwera";
    exit;
}
