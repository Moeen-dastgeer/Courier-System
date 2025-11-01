<?php
// ڈیٹا بیس کنکشن فائل کو شامل کریں
require_once 'config.php';

// اگر صارف نے ٹریکنگ نمبر جمع کرایا ہے (GET طریقہ استعمال کرتے ہوئے)
if (isset($_GET['tracking_number']) && !empty($_GET['tracking_number'])) {
    $tracking_number = mysqli_real_escape_string($conn, $_GET['tracking_number']);
    
    // 1. parcels ٹیبل سے بنیادی معلومات حاصل کریں
   $parcel_query = "SELECT p.*, b.branch_name, b.city FROM parcels p 
                 LEFT JOIN branches b ON p.origin_branch_id = b.id
                 WHERE p.tracking_number = '$tracking_number'";
    $parcel_result = mysqli_query($conn, $parcel_query);
    
    // 2. نتائج پر کارروائی
    if (mysqli_num_rows($parcel_result) > 0) {
        $parcel = mysqli_fetch_assoc($parcel_result);
        $parcel_id = $parcel['id'];

        // 3. tracking_history ٹیبل سے تمام ہسٹری حاصل کریں
        $history_query = "SELECT * FROM tracking_history WHERE parcel_id = '$parcel_id' ORDER BY timestamp DESC";
        $history_result = mysqli_query($conn, $history_query);

        // **فرنٹ اینڈ ڈسپلے** (یہ HTML کوڈ کو tracking-results ڈیو کے اندر ظاہر کرے گا)

        $display_html = '
            <div class="alert alert-success mt-4" role="alert">
                **Current Status:** **' . $parcel['current_status'] . '**
            </div>
            <table class="table table-bordered table-striped">
                <thead>
                    <tr><th colspan="2" class="bg-light">Shipment Details</th></tr>
                </thead>
                <tbody>
                    <tr><td>Tracking Number</td><td>' . $parcel['tracking_number'] . '</td></tr>
                    <tr><td>Booked Date</td><td>' . date('M d, Y', strtotime($parcel['booking_date'])) . '</td></tr>
                    <tr><td>Receiver Name</td><td>' . $parcel['recipient_name'] . '</td></tr>
                    <tr><td>COD Amount</td><td>$' . number_format($parcel['cod_amount'], 2) . '</td></tr>
                    <tr><td>Payment Status</td><td>' . ($parcel['is_paid'] ? 'Paid to Sender' : 'Pending') . '</td></tr>
                    <tr><td>Origin Branch</td><td>' . $parcel['branch_name'] . ' (' . $parcel['city'] . ')</td></tr>
                    </tbody>
            </table>
            
            <h4 class="mt-4">Tracking History</h4>
            <div class="timeline">';
        
        while ($history = mysqli_fetch_assoc($history_result)) {
            $display_html .= '
                <div class="timeline-item d-flex mb-3">
                    <div class="me-3 text-muted" style="min-width: 150px;">' . date('M d, Y h:i A', strtotime($history['timestamp'])) . '</div>
                    <div class="flex-grow-1">
                        **' . $history['status_description'] . '** at ' . $history['location'] . '
                    </div>
                </div>';
        }

        $display_html .= '</div>';
        
        echo $display_html;

    } else {
        // اگر ٹریکنگ نمبر ڈیٹا بیس میں نہ ملے
        echo '<div class="alert alert-danger alert-dismissible fade show mt-4" role="alert">
                **Error:** Tracking number **' . htmlspecialchars($tracking_number) . '** not found. Please verify the number.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>';
    }
}
// mysqli_close($conn); // کنکشن بند کرنا اچھا عمل ہے، مگر فی الحال ضرورت نہیں کیونکہ اسکرپٹ یہاں ختم ہو رہی ہے۔

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Tracking System - Track Your Parcel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Custom Styles for a professional look */
        body {
            background-color: #f0f2f5;
        }
        .tracking-card {
            margin-top: 50px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-radius: 15px;
        }
        .header-bg {
            background-color: #007bff; /* Primary Courier Color */
            color: white;
            padding: 20px 0;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<header class="header-bg text-center">
    <h1>**Swift Courier Services**</h1>
    <p class="lead">Reliable Logistics Management</p>
</header>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="card tracking-card p-4">
                <h2 class="card-title text-center mb-4">Track Your Shipment</h2>
                
                <form method="GET" action="index.php">
                    <div class="input-group mb-3">
                        <input type="text" class="form-control form-control-lg" name="tracking_number" 
                               placeholder="Enter Tracking Number (e.g., SCS12345)" required>
                        <button class="btn btn-primary btn-lg" type="submit">
                            <i class="bi bi-search"></i> Track
                        </button>
                    </div>
                </form>

                <div id="tracking-results">
                    <?php 
                        // یہاں وہ PHP کوڈ آئے گا جو ٹریکنگ نمبر ملنے پر نتائج دکھائے گا۔
                        if (isset($_GET['tracking_number']) && !empty($_GET['tracking_number'])) {
                            echo '<hr>';
                            echo '<h3>Tracking Information for **' . htmlspecialchars($_GET['tracking_number']) . '**</h3>';
                            // یہیں پر ڈیٹا بیس کا کوڈ آئے گا
                        }
                    ?>
                </div>

                <hr>
                <div class="text-center mt-3">
                    <a href="customer_login.php" class="btn btn-outline-secondary me-2">Customer Login</a>
                    <a href="admin_login.php" class="btn btn-outline-dark">Staff Login</a>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>