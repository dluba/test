<?php
session_start();

$_SESSION = [];
session_unset();

header("Location: login.html");
exit;

?>