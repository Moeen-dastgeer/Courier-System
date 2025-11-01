<?php
session_start();
require_once 'config.php';

// صرف سٹاف کو اجازت
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['admin', 'rider', 'sales'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access.']);
    exit;
}

header('Content-Type: application/json'); // براؤزر کو بتانا کہ رسپانس JSON میں ہے

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $parcel_id = (int)$_POST['parcel_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    

    $received_amount = 0;
    if (isset($_POST['received_amount']) && !empty($_POST['received_amount'])) {
        $received_amount = (float)$_POST['received_amount'];
    }

    // 1. parcels ٹیبل میں موجودہ سٹیٹس کو اپ ڈیٹ کرنا
    $update_parcel_sql = "UPDATE parcels SET current_status = '$new_status'";
    
    if ($new_status === 'Delivered' && $received_amount > 0) {
     
        $update_parcel_sql .= ", received_amount = '$received_amount'";
    }

    $update_parcel_sql .= " WHERE id = '$parcel_id'";
    
  if (mysqli_query($conn, $update_parcel_sql)) {
        
        // 2. tracking_history ٹیبل میں نئی انٹری ڈالنا
      $insert_history_sql = "INSERT INTO tracking_history (parcel_id, status_description, location) 
                               VALUES ('$parcel_id', '$new_status', '$location')";
        mysqli_query($conn, $insert_history_sql);

        // اپ ڈیٹ کے بعد ٹریکنگ نمبر واپس لینا
        $get_tn_sql = "SELECT tracking_number FROM parcels WHERE id = '$parcel_id'";
        $tn_result = mysqli_query($conn, $get_tn_sql);
        $tn_row = mysqli_fetch_assoc($tn_result);
        
        // کامیابی کا JSON رسپانس
        echo json_encode([
            'success' => true, 
            'new_status' => $new_status, 
            'tracking_number' => $tn_row['tracking_number']
        ]);
        
    } else {
        // ناکامی کا JSON رسپانس
        echo json_encode(['success' => false, 'message' => 'Database error on parcel update.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}


?>