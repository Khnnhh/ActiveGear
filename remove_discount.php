<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
unset($_SESSION['discount_id'], $_SESSION['discount_code'], $_SESSION['discount_percent'], $_SESSION['discount_fixed'], $_SESSION['max_discount_amount']);
header("Location: ../index.php?page=cart");
exit;
