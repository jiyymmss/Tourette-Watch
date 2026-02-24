<?php
include 'db.php';

$user_id     = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
$heartbeat   = isset($_POST['heartbeat']) ? (int) $_POST['heartbeat'] : 0;
$speed       = isset($_POST['speed']) ? (float) $_POST['speed'] : 0;
$temperature = isset($_POST['temperature']) ? (float) $_POST['temperature'] : 0;
$latitude    = isset($_POST['latitude']) ? (float) $_POST['latitude'] : 0;
$longitude   = isset($_POST['longitude']) ? (float) $_POST['longitude'] : 0;

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ✅ Check if user exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    echo "ERROR: User ID does not exist.";
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// ✅ Insert sensor data
$stmt = $conn->prepare("INSERT INTO sensor_data (user_id, heart_bpm, tick_speed, body_temp, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iidddd", $user_id, $heartbeat, $speed, $temperature, $latitude, $longitude);

if ($stmt->execute()) {
    echo "OK: Data inserted";

    // Fetch mobile number & API key
$stmt2 = $conn->prepare("SELECT mobile_number, api_key FROM mobile_api_settings WHERE user_id = ?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$result2 = $stmt2->get_result();

if ($row = $result2->fetch_assoc()) {
    $phone = $row['mobile_number'];
    $apikey = $row['api_key'];
    $message = urlencode("🚨 ALERT! High BPM or Speed detected! Check dashboard.");

    $url = "https://api.callmebot.com/whatsapp.php?phone=$phone&text=$message&apikey=$apikey";
    file_get_contents($url);
}
$stmt2->close();

} else {
    echo "ERROR: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
