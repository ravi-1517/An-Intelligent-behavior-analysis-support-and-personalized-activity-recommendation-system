<?php
include 'database.php';
$tables = ['exam', 'examresult', 'subjects'];
foreach ($tables as $table) {
    echo "Table: $table\n";
    $res = $conn->query("DESCRIBE $table");
    while ($row = $res->fetch_assoc()) {
        print_r($row);
    }
    echo "\n";
}
?>
