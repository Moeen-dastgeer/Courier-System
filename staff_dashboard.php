<?php
session_start();
require_once 'config.php';

// سیکیورٹی چیک: صرف 'admin', 'rider', 'sales' کو رسائی
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['admin', 'rider', 'sales'])) {
    header("location: admin_login.php");
    exit;
}

$user_type = $_SESSION['user_type'];

// فلٹر ویلیوز حاصل کریں (اگر سیٹ ہیں)
$selected_branch = isset($_GET['branch_filter']) ? (int)$_GET['branch_filter'] : '';
$selected_payment = isset($_GET['payment_filter']) ? $_GET['payment_filter'] : '';


// ------------------------------------------
// 🚀 1. نیو بکنگ لاجک (صرف Admin اور Sales Officer کے لیے)
// ------------------------------------------
$new_booking_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'new_booking') {
    if ($user_type === 'admin' || $user_type === 'sales') {
        
        $sender_id = (int)$_POST['sender_id']; // کسٹمر کی ID جو ٹریکنگ کے لیے استعمال ہو گی
        $origin_branch_id = (int)$_POST['origin_branch_id'];
        $recipient_name = mysqli_real_escape_string($conn, $_POST['recipient_name']);
        $recipient_address = mysqli_real_escape_string($conn, $_POST['recipient_address']);
        $recipient_phone = mysqli_real_escape_string($conn, $_POST['recipient_phone']);
        $weight = mysqli_real_escape_string($conn, $_POST['parcel_weight']);
        $cod_amount = mysqli_real_escape_string($conn, $_POST['cod_amount']);
        
        // Tracking Number جنریٹ کریں
        $tracking_number = 'SCS' . mt_rand(100000, 999999); 
        
        // parcels ٹیبل میں ڈیٹا ڈالیں: is_confirmed = 1 اور current_status = 'Booked'
        $sql = "INSERT INTO parcels (tracking_number, sender_id, origin_branch_id, recipient_name, recipient_address, recipient_phone, parcel_weight, cod_amount, current_status, is_confirmed) 
                VALUES ('$tracking_number', '$sender_id', '$origin_branch_id', '$recipient_name', '$recipient_address', '$recipient_phone', '$weight', '$cod_amount', 'Booked', 1)";

        if (mysqli_query($conn, $sql)) {
            $parcel_id = mysqli_insert_id($conn);

            // tracking_history میں پہلی انٹری ڈالنا
            $history_sql = "INSERT INTO tracking_history (parcel_id, status_description, location) 
                            VALUES ('$parcel_id', 'Booking Confirmed at Branch', 'Origin Branch')";
            mysqli_query($conn, $history_sql);
            
            // کامیابی کا پیغام دکھانے کے لیے ری ڈائریکٹ
            header("Location: staff_dashboard.php?success_tn=$tracking_number");
            exit;

        } else {
            // ایرر میسج کو سیشن میں ڈال دیں یا یہاں پر ہی پرنٹ کریں
            // فی الحال سادگی کے لیے یہاں ختم کر رہے ہیں
            die("Error booking parcel: " . mysqli_error($conn));
        }
    }
}

// ------------------------------------------
// 🚀 2. سمری کارڈز اور پارسلز کو لوڈ کرنے کی لاجک
// ------------------------------------------

// پارسلز لوڈ کرنے کے لیے بنیادی استفسار (Query)
$base_query = "SELECT p.*, u.email as sender_email, u.name as sender_name, b.branch_name, b.city 
               FROM parcels p
               JOIN users u ON p.sender_id = u.id
               LEFT JOIN branches b ON p.origin_branch_id = b.id"; // برانچ کا نام لانے کے لیے JOIN

$where_clause = " WHERE 1=1 "; 
$summary = [];

if ($user_type === 'admin') {
    // ... (سمری کوڈ جیسا کہ آپ نے دیا) ...
    $total_parcels_q = "SELECT COUNT(id) AS total FROM parcels";
    $total_parcels_r = mysqli_query($conn, $total_parcels_q);
    $summary['total_parcels'] = mysqli_fetch_assoc($total_parcels_r)['total'];

    $delivered_parcels_q = "SELECT COUNT(id) AS delivered FROM parcels WHERE current_status = 'Delivered'";
    $delivered_parcels_r = mysqli_query($conn, $delivered_parcels_q);
    $summary['delivered_parcels'] = mysqli_fetch_assoc($delivered_parcels_r)['delivered'];

    $total_cod_q = "SELECT SUM(cod_amount) AS total_cod FROM parcels";
    $total_cod_r = mysqli_query($conn, $total_cod_q);
    $summary['total_cod'] = mysqli_fetch_assoc($total_cod_r)['total_cod'] ?? 0;

    $pending_cod_q = "SELECT SUM(cod_amount) AS pending_cod FROM parcels WHERE current_status = 'Delivered' AND is_paid = 0";
    $pending_cod_r = mysqli_query($conn, $pending_cod_q);
    $summary['pending_cod'] = mysqli_fetch_assoc($pending_cod_r)['pending_cod'] ?? 0;
}


// اگر یوزر ٹائپ 'sales' ہے تو اس کی رسائی کو محدود کریں (آپ کے پرانے کوڈ سے)
if ($user_type === 'sales') {
    $sales_officer_id = $_SESSION['user_id'];
    // ... (Sales Officer Filtering Code) ...
    $assigned_customers_sql = "SELECT customer_id FROM sales_assignments WHERE sales_officer_id = '$sales_officer_id'";
    $assigned_customers_result = mysqli_query($conn, $assigned_customers_sql);
    
    $customer_ids = [];
    while ($row = mysqli_fetch_assoc($assigned_customers_result)) {
        $customer_ids[] = $row['customer_id'];
    }

    if (!empty($customer_ids)) {
        $id_list = implode(',', $customer_ids); 
        $where_clause .= " AND p.sender_id IN ($id_list) ";
    } else {
        $where_clause .= " AND 1=0 ";
    }
} 

// اگر یوزر ٹائپ 'rider' ہے تو اس کی رسائی کو محدود کریں (آپ کے پرانے کوڈ سے)
if ($user_type === 'rider') {
    $rider_id = $_SESSION['user_id'];
    // ... (Rider Filtering Code) ...
    $assigned_parcels_sql = "SELECT parcel_id FROM rider_assignments WHERE rider_id = '$rider_id'";
    $assigned_parcels_result = mysqli_query($conn, $assigned_parcels_sql);
    
    $parcel_ids = [];
    while ($row = mysqli_fetch_assoc($assigned_parcels_result)) {
        $parcel_ids[] = $row['parcel_id'];
    }

    if (!empty($parcel_ids)) {
        $id_list = implode(',', $parcel_ids);
        $where_clause .= " AND p.id IN ($id_list) ";
    } else {
        $where_clause .= " AND 1=0 ";
    }
}

// فلٹرز کو لاگو کرنا (برانچ اور پیمنٹ)
if (!empty($selected_branch)) {
    $where_clause .= " AND p.origin_branch_id = '$selected_branch' ";
}
if (!empty($selected_payment)) {
    switch ($selected_payment) {
        case 'pending': $where_clause .= " AND p.current_status = 'Delivered' AND p.is_paid = 0 AND p.cod_amount > 0 "; break;
        case 'paid': $where_clause .= " AND p.is_paid = 1 "; break;
        case 'non_cod': $where_clause .= " AND p.cod_amount = 0 "; break;
    }
}

// حتمی استفسار کو نئے فلٹرز کے ساتھ اپ ڈیٹ کریں
$parcel_query = $base_query . $where_clause . " ORDER BY p.booking_date DESC";
$parcels_result = mysqli_query($conn, $parcel_query);


// برانچز اور کسٹمرز کو فارم کے لیے لوڈ کریں
$all_branches_q = "SELECT id, branch_name, city FROM branches WHERE is_active = 1";
$all_branches_r = mysqli_query($conn, $all_branches_q);

$all_customers_q = "SELECT id, name, email FROM users WHERE user_type = 'customer' ORDER BY name";
$all_customers_r = mysqli_query($conn, $all_customers_q);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($user_type); ?> Dashboard - Swift Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .header-bg { background-color: #dc3545; color: white; padding: 15px 0; margin-bottom: 20px; }
    </style>
</head>
<body>
<div class="header-bg">
    <div class="container d-flex justify-content-between align-items-center">
        <h2><?php echo ucfirst($user_type); ?> Portal - Welcome, <?php echo $_SESSION['user_name']; ?>!</h2>
        <a href="logout.php" class="btn btn-warning">Logout</a>
    </div>
</div>
<div class="container-fluid">
    
    <?php if ($user_type === 'admin' || $user_type === 'sales'): ?>
    <div class="card p-4 mb-4">
        <h4 class="card-title">**New Parcel Booking (Staff Entry)**</h4>
        <p class="text-muted">Fill this form to create a new shipment and link it to an existing customer account.</p>
        
        <?php 
        // اگر بکنگ کامیاب ہوئی ہے
        if (isset($_GET['success_tn'])) {
             echo '<div class="alert alert-success">Booking successful! Tracking Number: **' . htmlspecialchars($_GET['success_tn']) . '**</div>';
        }
        ?>

        <form method="POST" action="staff_dashboard.php">
            <input type="hidden" name="action" value="new_booking">
            
            <div class="row">
                <div class="col-md-6 border-end">
                    <h5>Sender Details (Assign to Account)</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Select Sender Account</label>
                        <select class="form-select" name="sender_id" required>
                            <option value="">-- Select Registered Customer --</option>
                            <?php 
                            // کسٹمرز کو ری سیٹ کریں کیونکہ لوپ پہلے استعمال ہو چکا ہو گا
                            mysqli_data_seek($all_customers_r, 0); 
                            while($customer = mysqli_fetch_assoc($all_customers_r)) {
                                echo '<option value="' . $customer['id'] . '">' . $customer['name'] . ' (' . $customer['email'] . ')</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Origin Branch (Your Location)</label>
                        <select class="form-select" name="origin_branch_id" required>
                            <option value="">-- Select Branch --</option>
                            <?php 
                            // برانچز کو ری سیٹ کریں
                            mysqli_data_seek($all_branches_r, 0); 
                            while($branch = mysqli_fetch_assoc($all_branches_r)) {
                                echo '<option value="' . $branch['id'] . '">' . $branch['branch_name'] . ' (' . $branch['city'] . ')</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h5>Recipient & Shipment Details</h5>
                    <div class="mb-3">
                        <label class="form-label">Recipient Name</label>
                        <input type="text" class="form-control" name="recipient_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="recipient_address" rows="2" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="recipient_phone" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Weight (Kgs)</label>
                            <input type="number" step="0.01" class="form-control" name="parcel_weight" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">COD Amount ($)</label>
                            <input type="number" step="0.01" class="form-control" name="cod_amount" value="0.00" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success w-100 mt-3">CONFIRM & BOOK PARCEL</button>
        </form>
    </div>
    <?php endif; ?>

<h4 class="mb-4">Shipments List (Total: <?php echo mysqli_num_rows($parcels_result); ?>)</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>Tracking #</th>
                    <th>Recipient</th>
                    <th>COD ($)</th>
                    <th>Status</th>
                    <th>Payment Status</th>
                    <th>Origin Branch</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($parcel = mysqli_fetch_assoc($parcels_result)): ?>
                <tr id="row-<?php echo $parcel['id']; ?>">
                    <td><?php echo $parcel['tracking_number']; ?></td>
                    <td><?php echo $parcel['recipient_name']; ?><br><small class="text-muted"><?php echo substr($parcel['recipient_address'], 0, 30); ?>...</small></td>
                    <td><?php echo number_format($parcel['cod_amount'], 2); ?></td>
                    <td id="status-<?php echo $parcel['id']; ?>">
                        <span class="badge bg-primary"><?php echo $parcel['current_status']; ?></span>
                    </td>
                   <td>
    <?php if ($parcel['is_paid']): ?>
        <span class="badge bg-success">Paid to Sender</span>
    <?php else: ?>
        <span class="badge bg-danger">COD Pending</span>
    <?php endif; ?>
</td>
<td><?php echo $parcel['branch_name']; ?></td>
<td>
    <?php if ($user_type === 'admin'): ?>
    <?php 
        // صرف رائیڈرز کو نکالیں
        $riders_q = "SELECT id, name FROM users WHERE user_type = 'rider'";
        $riders_r = mysqli_query($conn, $riders_q);
    ?>
    <form class="assign-rider-form d-flex mb-2" data-parcel-id="<?php echo $parcel['id']; ?>">
        <input type="hidden" name="parcel_id" value="<?php echo $parcel['id']; ?>">
        <select class="form-select form-select-sm me-2" name="rider_id" required>
            <option value="">Assign Rider...</option>
            <?php while($rider = mysqli_fetch_assoc($riders_r)): ?>
                <option value="<?php echo $rider['id']; ?>"><?php echo $rider['name']; ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-dark">Assign</button>
    </form>
<?php endif; ?>
    <form class="status-form" data-parcel-id="<?php echo $parcel['id']; ?>">
        <input type="hidden" name="parcel_id" value="<?php echo $parcel['id']; ?>">
        
        <select class="form-select form-select-sm mb-1" name="new_status" required>
            <option value="">Update Status...</option>
            <option value="In Transit">In Transit</option>
            <option value="Out for Delivery">Out for Delivery</option>
            <option value="Delivered">Delivered</option>
            <option value="Attempt Failed">Attempt Failed</option>
        </select>
        
        <?php if ($parcel['cod_amount'] > 0): ?>
            <input type="number" step="0.01" class="form-control form-control-sm mb-1" name="received_amount" placeholder="Received Amount (Optional)">
        <?php endif; ?>

        <input type="text" class="form-control form-control-sm mb-1" name="location" placeholder="Location" required>
        <button type="submit" class="btn btn-sm btn-info w-100">Update Shipment</button>
    </form>
    
    <?php if ($user_type === 'admin' || $user_type === 'sales'): ?>
        <?php if ($parcel['current_status'] === 'Delivered' && !$parcel['is_paid']): ?>
            <button class="btn btn-sm btn-success w-100 mt-2 mark-paid-btn" data-parcel-id="<?php echo $parcel['id']; ?>">
                Mark COD as Paid
            </button>
        <?php endif; ?>
    <?php endif; ?>
</td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.status-form').on('submit', function(e) {
        e.preventDefault(); // فارم کو ریفریش ہونے سے روکنا
        
        var form = $(this);
        var parcelId = form.data('parcel-id');
        var formData = form.serialize(); // فارم کے ڈیٹا کو سٹرنگ میں بدلنا

        $.ajax({
            type: 'POST',
            url: 'update_status_ajax.php', // وہ نئی فائل جسے ہم اگلے سٹیپ میں بنائیں گے
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // موجودہ سٹیٹس کو اپ ڈیٹ کرنا
                    $('#status-' + parcelId).html('<span class="badge bg-success">' + response.new_status + '</span>');
                    alert('Status updated successfully for #' + response.tracking_number);
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('An error occurred during AJAX call.');
            }
        });
    });
});

// New script for Mark as Paid button
$('.mark-paid-btn').on('click', function() {
    var parcelId = $(this).data('parcel-id');
    var button = $(this);

    if (confirm("Are you sure you want to mark this COD as Paid to Sender?")) {
        $.ajax({
            type: 'POST',
            url: 'mark_paid_ajax.php',
            data: { parcel_id: parcelId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    
                    // ٹیبل کو ریفریش کیے بغیر Payment Status کو اپ ڈیٹ کریں
                    var paymentStatusCell = button.closest('tr').find('td:eq(3)'); // Payment Status column ka index 
                    paymentStatusCell.html('<span class="badge bg-success">Paid to Sender</span>');
                    
                    // Mark Paid بٹن کو ہٹا دیں
                    button.remove();
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('An error occurred during payment AJAX call.');
            }
        });
    }
});

// New script for Rider Assignment button
$('.assign-rider-form').on('submit', function(e) {
    e.preventDefault(); 
    
    var form = $(this);
    var formData = form.serialize(); 

    $.ajax({
        type: 'POST',
        url: 'assign_rider_ajax.php',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert('Assigned to: ' + response.rider_name);
                // یہاں آپ تفویض شدہ رائیڈر کا نام ڈسپلے کرنے کے لیے مزید HTML شامل کر سکتے ہیں۔
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function() {
            alert('An error occurred during rider assignment.');
        }
    });
});
</script>

</body>
</html>