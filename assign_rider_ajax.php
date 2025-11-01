<?php
session_start();
require_once 'config.php';

// صرف 'admin' کو اجازت
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access.']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['parcel_id'])) {
    $parcel_id = (int)$_POST['parcel_id'];
    $rider_id = (int)$_POST['rider_id'];
    
    // اگر پارسل پہلے ہی تفویض ہے تو اپ ڈیٹ کریں، ورنہ انسرٹ کریں
    $sql = "INSERT INTO rider_assignments (parcel_id, rider_id) 
            VALUES ('$parcel_id', '$rider_id') 
            ON DUPLICATE KEY UPDATE rider_id = '$rider_id', assignment_date = NOW()";
    
    if (mysqli_query($conn, $sql)) {
        // رائیڈر کا نام واپس لینا
        $rider_name_q = "SELECT name FROM users WHERE id = '$rider_id'";
        $rider_name_r = mysqli_query($conn, $rider_name_q);
        $rider_name = mysqli_fetch_assoc($rider_name_r)['name'];

        echo json_encode(['success' => true, 'message' => 'Rider assigned successfully!', 'rider_name' => $rider_name]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error on assignment: ' . mysqli_error($conn)]);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
}
?>