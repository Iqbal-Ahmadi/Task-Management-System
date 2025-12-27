<?php
session_start();
unset($_SESSION['name']);
unset($_SESSION['employeeid']);
unset($_SESSION['email']);
unset($_SESSION['title']);
unset($_SESSION['department']);
unset($_SESSION['userid']);
unset($_SESSION['userenabled']);
unset($_SESSION['samaccount']);
session_destroy();
header('Location: index.php');
?>