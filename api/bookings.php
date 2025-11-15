<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db-config.php';

$method = $_SERVER['REQUEST_METHOD'];
$request = isset($_GET['action']) ? $_GET['action'] : '';

switch ($method) {
    case 'GET':
        getAllBookings();
        break;

    case 'POST':
        createBooking();
        break;

    case 'PUT':
        updateBookingStatus();
        break;

    case 'DELETE':
        deleteBooking();
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

// GET all bookings
function getAllBookings() {
    global $conn;
    
    try {
        $query = "SELECT * FROM bookings ORDER BY createdAt DESC";
        $result = $conn->query($query);
        
        $bookings = [];
        while ($row = $result->fetch_assoc()) {
            $bookings[] = $row;
        }
        
        http_response_code(200);
        echo json_encode($bookings);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// CREATE new booking
function createBooking() {
    global $conn;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        if (empty($data['tripId']) || empty($data['fullName']) || empty($data['email'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            return;
        }
        
        // Check available spots
        $tripId = intval($data['tripId']);
        $checkQuery = "SELECT maxParticipants, currentBookings FROM trips WHERE id = ?";
        $stmt = $conn->prepare($checkQuery);
        $stmt->bind_param('i', $tripId);
        $stmt->execute();
        $result = $stmt->get_result();
        $trip = $result->fetch_assoc();
        
        if (!$trip) {
            http_response_code(404);
            echo json_encode(['error' => 'Trip not found']);
            return;
        }
        
        $availableSpots = $trip['maxParticipants'] - $trip['currentBookings'];
        $guests = intval($data['guests']);
        
        if ($guests > $availableSpots) {
            http_response_code(400);
            echo json_encode(['error' => 'Not enough available spots']);
            return;
        }
        
        // Create booking
        $query = "INSERT INTO bookings (
            tripId, tripTitle, fullName, email, phone, guests, startDate, totalPrice, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($query);
        $status = 'pending';
        $stmt->bind_param(
            'ississdi',
            $tripId,
            $data['tripTitle'],
            $data['fullName'],
            $data['email'],
            $data['phone'],
            $guests,
            $data['startDate'],
            $data['totalPrice'],
            $status
        );
        
        if ($stmt->execute()) {
            $bookingId = $conn->insert_id;
            
            // Update trip current bookings
            $updateQuery = "UPDATE trips SET currentBookings = currentBookings + ? WHERE id = ?";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param('ii', $guests, $tripId);
            $updateStmt->execute();
            
            http_response_code(201);
            echo json_encode(['id' => $bookingId, 'message' => 'Booking created successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create booking']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// UPDATE booking status
function updateBookingStatus() {
    global $conn;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id']) || empty($data['status'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            return;
        }
        
        $id = intval($data['id']);
        $status = $data['status'];
        
        $query = "UPDATE bookings SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('si', $status, $id);
        
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(['message' => 'Booking updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update booking']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// DELETE booking
function deleteBooking() {
    global $conn;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Booking ID is required']);
            return;
        }
        
        $id = intval($data['id']);
        
        // Get booking details first
        $getQuery = "SELECT tripId, guests FROM bookings WHERE id = ?";
        $getStmt = $conn->prepare($getQuery);
        $getStmt->bind_param('i', $id);
        $getStmt->execute();
        $result = $getStmt->get_result();
        $booking = $result->fetch_assoc();
        
        if (!$booking) {
            http_response_code(404);
            echo json_encode(['error' => 'Booking not found']);
            return;
        }
        
        // Delete booking
        $query = "DELETE FROM bookings WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $id);
        
        if ($stmt->execute()) {
            // Update trip current bookings
            $tripId = intval($booking['tripId']);
            $guests = intval($booking['guests']);
            $updateQuery = "UPDATE trips SET currentBookings = GREATEST(0, currentBookings - ?) WHERE id = ?";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param('ii', $guests, $tripId);
            $updateStmt->execute();
            
            http_response_code(200);
            echo json_encode(['message' => 'Booking deleted successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete booking']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>