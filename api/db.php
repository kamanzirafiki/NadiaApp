<?php

$host = "127.0.0.1";
$port = "3406";
$dbname = "wedding_db";
$user = "root";
$password = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {

    die(json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]));

}