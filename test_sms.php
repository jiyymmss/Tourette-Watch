<?php
session_start();
include 'db.php';

// Make sure user is logged in
if (!isset($_SESSION['user_id'])) {
    die("You must be logged in to send a test SMS.");
}

$user_id = $_SESSION['user_id'];

// Get mobile & API key from database
$stmt = $conn->prepare("SELECT mobile_number, api_key FROM mobile_api_settings WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($phone, $apikey);
$stmt->fetch();
$stmt->close();

if (empty($phone) || empty($apikey)) {
    die("No mobile number or API key found. Please set it in Manage Mobile # & API Key page.");
}

$message = urlencode("✅ Test Message: Your CallMeBot SMS setup is working!");

// Call API
$url = "https://api.callmebot.com/whatsapp.php?phone=$phone&text=$message&apikey=$apikey";

$response = file_get_contents($url);

if ($response === FALSE) {
    echo "❌ Error sending SMS";
} else {
    echo "✅ SMS Sent successfully to $phone";
}
?>
