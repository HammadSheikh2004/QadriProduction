<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simulate a POST request
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['zoneId'] = 'Zone-0001';
$_POST['zoneName'] = 'Test Zone';

// Include the save_zone.php script
require_once 'save_zone.php';
?>
