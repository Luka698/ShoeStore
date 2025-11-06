<?php
include 'db.php';

$labels = [];
$values = [];
$query = $pdo->query("SELECT date, amount FROM revenues WHERE MONTH(date) = 7");

while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
    $labels[] = $row['date'];
    $values[] = $row['amount'];
}

echo json_encode(['labels' => $labels, 'values' => $values]);
?>
