<?php

header("Content-Type: application/json");

require "db.php";

$data = json_decode(file_get_contents("php://input"), true);

if(!$data){

    echo json_encode([
        "success"=>false,
        "message"=>"Invalid request."
    ]);
    exit;
}

$name = trim($data['name']);
$country = trim($data['countryCode']);
$phone = trim($data['phone']);
$email = trim($data['email']);
$attend = trim($data['attend']);
$guests = intval($data['guests']);
$message = trim($data['message']);

$sql = "INSERT INTO rsvps
(full_name,country_code,phone,email,attend,guests,message)
VALUES
(:name,:country,:phone,:email,:attend,:guests,:message)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':name'=>$name,
    ':country'=>$country,
    ':phone'=>$phone,
    ':email'=>$email,
    ':attend'=>$attend,
    ':guests'=>$guests,
    ':message'=>$message
]);

echo json_encode([
    "success"=>true,
    "message"=>"RSVP submitted successfully."
]);