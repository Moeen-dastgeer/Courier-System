<?php
session_start();
session_unset();  // سیشن ویری ایبلز کو ہٹانا
session_destroy(); // سیشن کو تباہ کرنا
header("location: customer_login.php"); // لاگ ان پیج پر ری ڈائریکٹ کرنا
exit;
?>