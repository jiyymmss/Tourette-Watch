<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
include 'db.php';

// Get logged-in user ID
$user_id = $_SESSION['user_id'];

// Fetch existing settings (if any)
$stmt = $conn->prepare("SELECT mobile_number, api_key FROM mobile_api_settings WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mobile_number = trim($_POST['mobile_number']);
    $api_key = trim($_POST['api_key']);

    if ($data) {
        // Update existing
        $stmt = $conn->prepare("UPDATE mobile_api_settings SET mobile_number = ?, api_key = ? WHERE user_id = ?");
        $stmt->bind_param("ssi", $mobile_number, $api_key, $user_id);
    } else {
        // Insert new
        $stmt = $conn->prepare("INSERT INTO mobile_api_settings (user_id, mobile_number, api_key) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $mobile_number, $api_key);
    }

    if ($stmt->execute()) {
        $msg = "Settings saved successfully!";
        // Refresh the page to update the form state
        header("Location: manage_mobile_api.php?success=1");
        exit;
    } else {
        $msg = "Error: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Mobile # & API Key</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 500px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        input { width: 100%; padding: 10px; margin: 10px 0; }
        button { background: #4CAF50; color: white; padding: 10px; border: none; cursor: pointer; width: 100%; }
        button:hover { background: #45a049; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="container">
    <h2>Manage Mobile # & API Key</h2>
    <?php if (isset($_GET['success'])): ?>
        <p class="success">Settings saved successfully!</p>
    <?php endif; ?>
    <form method="POST">
        <label>Mobile Number</label>
        <input type="text" name="mobile_number" value="<?= htmlspecialchars($data['mobile_number'] ?? '') ?>" required>
        
        <label>API Key</label>
        <input type="text" name="api_key" value="<?= htmlspecialchars($data['api_key'] ?? '') ?>" required>
        
        <button type="submit"><?= $data ? 'Update' : 'Add' ?> Settings</button>
    </form>
</div>

</body>
</html>
