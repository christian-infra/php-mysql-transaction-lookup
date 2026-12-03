<?php

$db = require dirname(__DIR__, 3) . '/private/pmiproject-db.php';
$num_entries = 122;
$trans_status = array("Approved", "Declined", "Pending", "Refunded", "Do Not Honor");
$min = strtotime("2020-01-01");
$max = strtotime("2026-12-1");
$format = "Y-m-d H:i:s";
$sql = "INSERT INTO sales (trans_date, trans_amnt, trans_status, store_num, cashier_id) VALUES (?, ?, ?, ?, ?)";
$conn = new mysqli($db['host'], $db['username'], $db['password'], $db['database'], $db['port']);
$stmt = $conn->prepare($sql);

function generate_entries() {
    global $min, $max, $format, $trans_status;
    $rand_timestamp = mt_rand($min, $max);
    $rand_date = date($format, $rand_timestamp);
    $trans_amnt = mt_rand(1, 99999999);
    $t_amnt = $trans_amnt/100;
    $ts_key = array_rand($trans_status);
    $t_status = $trans_status[$ts_key];
    $store_num = mt_rand(10000, 99999);
    $cashier_id = mt_rand(1000, 9999);

    return array("rand_date"=>$rand_date, "trans_amnt"=>$t_amnt, "trans_status"=>$t_status, "store_num"=>$store_num, "cashier_id"=>$cashier_id);
};



for ($i = 0; $i < $num_entries; $i++) {
    $table_data = generate_entries(); 
    $stmt->bind_param("sdsss", $table_data["rand_date"], $table_data["trans_amnt"], $table_data["trans_status"], $table_data["store_num"], $table_data["cashier_id"]);
    $stmt->execute();
};





?>