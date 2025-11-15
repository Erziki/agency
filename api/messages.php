<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db-config.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getAllMessages();
        break;

    case 'POST':
        createMessage();
        break;

    case 'DELETE':
        deleteMessage();
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

// GET all messages
function getAllMessages() {
    global $conn;
    
    try {
        $query = "SELECT * FROM messages ORDER BY createdAt DESC";
        $result = $conn->query($query);
        
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
        
        http_response_code(200);
        echo json_encode($messages);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// CREATE new message
function createMessage() {
    global $conn;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        if (empty($data['fullName']) || empty($data['email']) || empty($data['subject']) || empty($data['message'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            return;
        }
        
        $query = "INSERT INTO messages (
            fullName, email, phone, subject, message, status
        ) VALUES (?, ?, ?, ?, ?, 'unread')";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param(
            'sssss',
            $data['fullName'],
            $data['email'],
            $data['phone'],
            $data['subject'],
            $data['message']
        );
        
        if ($stmt->execute()) {
            $messageId = $conn->insert_id;
            
            // Send confirmation email (optional)
            $to = $data['email'];
            $subject = 'تم استقبال رسالتك - الرائد للسياحة';
            $message = "شكراً على تواصلك معنا. سيتم الرد على رسالتك قريباً.";
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type: text/plain; charset=UTF-8" . "\r\n";
            
            // Uncomment to send email
            // mail($to, $subject, $message, $headers);
            
            http_response_code(201);
            echo json_encode(['id' => $messageId, 'message' => 'Message received successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to save message']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// DELETE message
function deleteMessage() {
    global $conn;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Message ID is required']);
            return;
        }
        
        $id = intval($data['id']);
        $query = "DELETE FROM messages WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $id);
        
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(['message' => 'Message deleted successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete message']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>