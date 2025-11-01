<?php
session_start();
require_once 'config.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password']; // پاس ورڈ انکرپٹ نہیں ہے، مگر بعد میں ضرور کرنا چاہیے!

    // کسٹمر لاگ ان چیک کریں
    $sql = "SELECT * FROM users WHERE email = '$email' AND user_type = 'customer'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
     // ہیشڈ پاس ورڈ کی تصدیق
        if (password_verify($password, $user['password'])) { 
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_type'] = $user['user_type'];
            
            // کامیاب لاگ ان کے بعد ڈیش بورڈ پر ری ڈائریکٹ
            header("location: customer_dashboard.php");
            exit;
        } else {
            $error = "Invalid Password.";
        }
    } else {
        $error = "Email not found or you are not a Customer.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Swift Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .login-container { max-width: 400px; margin: 100px auto; padding: 20px; box-shadow: 0 0 15px rgba(0,0,0,0.1); border-radius: 8px; }
        .header-bg { background-color: #007bff; color: white; padding: 15px 0; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>
<div class="header-bg">
    <h2>Customer Portal Login</h2>
</div>
<div class="container">
    <div class="login-container bg-white">
        <h4 class="text-center mb-4">Sign In to Book Parcels</h4>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Login</button>
            <div class="text-center mt-3">
                <a href="index.php" class="btn btn-sm btn-outline-secondary">Back to Tracking</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>