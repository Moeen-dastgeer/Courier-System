<?php
session_start();
require_once 'config.php';

// سیکیورٹی چیک: اگر لاگ ان نہیں ہے یا user_type 'customer' نہیں ہے تو لاگ ان پیج پر بھیج دیں
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    header("location: customer_login.php");
    exit;
}

$sender_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // فارم سے ڈیٹا حاصل کرنا اور صاف کرنا (Sanitize)
    $name = mysqli_real_escape_string($conn, $_POST['recipient_name']);
    $address = mysqli_real_escape_string($conn, $_POST['recipient_address']);
    $phone = mysqli_real_escape_string($conn, $_POST['recipient_phone']);
    $weight = mysqli_real_escape_string($conn, $_POST['parcel_weight']);
    $cod_amount = mysqli_real_escape_string($conn, $_POST['cod_amount']);
    
    // یونیک ٹریکنگ نمبر بنانا (مثلاً SCS + 6 ہندسے)
    $tracking_number = 'SCS' . mt_rand(100000, 999999); 

    // parcels ٹیبل میں ڈیٹا ڈالنا
    $sql = "INSERT INTO parcels (tracking_number, sender_id, recipient_name, recipient_address, recipient_phone, parcel_weight, cod_amount) 
            VALUES ('$tracking_number', '$sender_id', '$name', '$address', '$phone', '$weight', '$cod_amount')";

    if (mysqli_query($conn, $sql)) {
        $parcel_id = mysqli_insert_id($conn);
        $success_message = "Parcel booked successfully! Your Tracking Number is: **" . $tracking_number . "**";

        // tracking_history میں پہلی انٹری ڈالنا
        $history_sql = "INSERT INTO tracking_history (parcel_id, status_description, location) 
                        VALUES ('$parcel_id', 'Booking Confirmed', 'Origin Branch')";
        mysqli_query($conn, $history_sql);
        
    } else {
        $error_message = "Error booking parcel: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Swift Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .header-bg { background-color: #007bff; color: white; padding: 15px 0; margin-bottom: 20px; }
    </style>
</head>
<body>
<div class="header-bg">
    <div class="container d-flex justify-content-between align-items-center">
        <h2>Welcome, <?php echo $_SESSION['user_name']; ?>!</h2>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
</div>

<div class="container">
    <div class="row">
       <div class="col-md-6 mb-4">
            <div class="card p-4">
                <h4 class="card-title mb-4">My Bookings</h4>
                
                <?php
                // صرف لاگ ان کسٹمر کے پارسلز کو نکالیں
                $my_parcels_query = "SELECT * FROM parcels WHERE sender_id = '$sender_id' ORDER BY booking_date DESC";
                $my_parcels_result = mysqli_query($conn, $my_parcels_query);

                if (mysqli_num_rows($my_parcels_result) > 0) {
                    echo '<div class="table-responsive">';
                    echo '<table class="table table-sm table-striped table-hover">';
                    echo '<thead><tr><th>Tracking #</th><th>Receiver</th><th>COD</th><th>Status</th></tr></thead>';
                    echo '<tbody>';
                    
                    while ($parcel = mysqli_fetch_assoc($my_parcels_result)) {
                        $status_class = match ($parcel['current_status']) {
                            'Delivered' => 'bg-success',
                            'Out for Delivery' => 'bg-warning text-dark',
                            'Booked' => 'bg-info',
                            default => 'bg-primary',
                        };
                        
                        echo '<tr>';
                        echo '<td>' . $parcel['tracking_number'] . '</td>';
                        echo '<td>' . $parcel['recipient_name'] . '</td>';
                        echo '<td>' . number_format($parcel['cod_amount'], 2) . '</td>';
                        echo '<td><span class="badge ' . $status_class . '">' . $parcel['current_status'] . '</span></td>';
                        echo '</tr>';
                    }
                    
                    echo '</tbody>';
                    echo '</table>';
                    echo '</div>';
                } else {
                    echo '<div class="alert alert-info">You have not booked any parcels yet.</div>';
                }
                ?>
                
            </div>
        </div>

    </div>
</div>
</body>
</html>