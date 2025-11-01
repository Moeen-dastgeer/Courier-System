<?php

// **ڈیٹا بیس سیٹنگز**
// ان ویلیوز کو اپنی لوکل سیٹنگز کے مطابق بدلیں۔
$servername = "localhost"; // زیادہ تر لوکل ہوسٹ یہی ہوتا ہے
$username = "root";        // XAMPP/WAMP کا ڈیفالٹ یوزر نیم
$password = "";            // XAMPP/WAMP کا ڈیفالٹ پاس ورڈ (خالی)
$dbname = "courier_db";    // وہ نام جو ہم اگلے سٹیپ میں ڈیٹا بیس کو دیں گے

// **کنکشن قائم کرنا**
$conn = mysqli_connect($servername, $username, $password, $dbname);

// کنکشن چیک کریں
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

// اگر کنکشن کامیاب رہا تو یہ فائل اب دیگر PHP فائلوں میں شامل (Include) کی جا سکتی ہے۔

?>