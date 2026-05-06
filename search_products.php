<?php
include "db.php";

$q = $_GET['q'];

$sql = "SELECT product_name, sku, cost_price, selling_price 
        FROM products 
        WHERE product_name LIKE '%$q%' 
        LIMIT 10";

$result = $conn->query($sql);

$data = [];

while($row = $result->fetch_assoc()){
    $data[] = $row;
}

echo json_encode($data);