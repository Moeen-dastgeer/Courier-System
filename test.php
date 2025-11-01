<?php
$plain_password = '12345';
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
echo $hashed_password;
// output: $2y$10$XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX (A long hash string)
?>