<?php
session_start();
require_once 'config.php';

// صرف 'admin' یا 'sales' کو اجازت
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['admin', 'sales'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access.']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['parcel_id'])) {
    $parcel_id = (int)$_POST['parcel_id'];
    
    // is_paid کو 1 پر سیٹ کرنا
    $sql = "UPDATE parcels SET is_paid = 1 WHERE id = '$parcel_id'";
    
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true, 'message' => 'Payment status updated to Paid.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error on payment update.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
}
?>