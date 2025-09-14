<?php
// show errors while debugging (remove or disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// always return JSON
header('Content-Type: application/json; charset=utf-8');

// DB settings - update if different
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'waste_mgmt'; // change to your DB name if different

// connect
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed: ' . $conn->connect_error]);
    exit;
}

// determine action (POST uses form data, GET will use query string)
$method = $_SERVER['REQUEST_METHOD'];
$action = '';
if ($method === 'POST') {
    $action = $_POST['action'] ?? '';
} else {
    $action = $_GET['action'] ?? '';
}

// CREATE request
if ($action === 'create') {
    $user_name   = trim($_POST['user'] ?? '');
    $waste_type  = trim($_POST['wasteType'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($user_name === '' || $waste_type === '' || $location === '') {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        $conn->close();
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO requests (user_name, waste_type, location, description, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
        $conn->close();
        exit;
    }

    $status = 'Pending';
    $stmt->bind_param('sssss', $user_name, $waste_type, $location, $description, $status);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Request created', 'id' => $stmt->insert_id]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Execute failed: ' . $stmt->error]);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// CANCEL request
if ($action === 'cancel') {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid id']);
        $conn->close();
        exit;
    }

    $stmt = $conn->prepare("UPDATE requests SET status='Cancelled' WHERE id=?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
        $conn->close();
        exit;
    }

    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Request cancelled']);
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// LOAD requests (default when no action or unknown action)
// optionally filter by ?user=Name
$user_filter = trim($_GET['user'] ?? '');
if ($user_filter !== '') {
    $stmt = $conn->prepare("SELECT id, user_name, waste_type, location, description, status, created_at FROM requests WHERE user_name=? ORDER BY id DESC");
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
        $conn->close();
        exit;
    }
    $stmt->bind_param('s', $user_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode($rows);
    $stmt->close();
    $conn->close();
    exit;
} else {
    $result = $conn->query("SELECT id, user_name, waste_type, location, description, status, created_at FROM requests ORDER BY id DESC");
    if (!$result) {
        echo json_encode(['success' => false, 'error' => 'Query failed: ' . $conn->error]);
        $conn->close();
        exit;
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode($rows);
    $conn->close();
    exit;
}
