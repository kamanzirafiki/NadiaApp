<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
require_once __DIR__ . '/db.php';

try {
    $stmt = $pdo->query("SELECT * FROM rsvps ORDER BY id DESC");
    $rsvps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total = count($rsvps);
    $yes = 0;
    $no = 0;
    foreach ($rsvps as $r) {
        if ($r['attend'] === 'yes') $yes++;
        elseif ($r['attend'] === 'no') $no++;
    }
    echo json_encode([
        "success" => true,
        "data" => $rsvps,
        "stats" => ["total" => $total, "yes" => $yes, "no" => $no]
    ]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>