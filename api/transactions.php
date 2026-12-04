<?php

// Variable Assignments
$db = require dirname(__DIR__, 3) . '/private/pmiproject-db.php';
$sql = "SELECT * FROM sales WHERE trans_num = ?";
$conn = new mysqli($db['host'], $db['username'], $db['password'], $db['database'], $db['port']);



// FUNCTIONS

function retrieve_trans(array $db){
    global $conn, $sql;

    if (empty($_GET['trans_num'])) {
        $sql = "SELECT * FROM sales ORDER BY trans_date DESC LIMIT 50"; // Added query limit to restrict number of rows returned. 11/30/26
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);

        return $rows;     

      //     (preg_match("/\D/", $_GET['trans_num'])
    } elseif (preg_match('/^\d+$/', $_GET['trans_num'])) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $transNum);
        $transNum = $_GET['trans_num'] ?? null;
        $stmt->execute(); // Runs the query and reports whether it succeeded.
        $result = $stmt->get_result(); // Get the result set.
        $rows = $result->fetch_all(MYSQLI_ASSOC); // Makes each row an associative array keyed by column name.  

        return $rows;
    }

}

function main(){
    global $db;
    header('Content-Type: application/json; charset=utf-8');
    
    if (!isset($_GET['trans_num']) && (!preg_match('/^\d+$/', $_GET['trans_num']))) {
    //if (!preg_match('/^\d+$/', $_GET['trans_num']))
        $errorData = [
            'success' => false,
            'code' => 400,
            'Message' => 'Invalid input'
        ];    
        http_response_code(400);
        echo json_encode($errorData);


    } else {
        try {
            $rows = retrieve_trans($db);
            echo json_encode([
                'success' => true,
                'transactions' => $rows,
            ], JSON_THROW_ON_ERROR);
        } catch (mysqli_sql_exception | JsonException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Unable to retrieve transactions.',
            ]);
        }

    }
}

main();

?>