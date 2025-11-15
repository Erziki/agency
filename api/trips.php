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
        if ($request === 'all') {
            getAllTrips();
        } elseif ($request === 'single' && isset($_GET['id'])) {
            getTripById($_GET['id']);
        } else {
            getAllTrips();
        }
        break;

    case 'POST':
        createTrip();
        break;

    case 'PUT':
        updateTrip();
        break;

    case 'DELETE':
        deleteTrip();
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

// GET all trips
function getAllTrips() {
    global $conn;
    
    try {
        $query = "SELECT * FROM trips WHERE status = 'active' ORDER BY createdAt DESC";
        $result = $conn->query($query);
        
        $trips = [];
        while ($row = $result->fetch_assoc()) {
            $row['includes'] = json_decode($row['includes'], true) ?? [];
            $row['highlights'] = json_decode($row['highlights'], true) ?? [];
            $row['photos'] = json_decode($row['photos'], true) ?? [];
            $row['itinerary'] = json_decode($row['itinerary'], true) ?? [];
            $row['availableSpots'] = $row['maxParticipants'] - $row['currentBookings'];
            $trips[] = $row;
        }
        
        http_response_code(200);
        echo json_encode($trips);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// GET single trip by ID
function getTripById($id) {
    global $conn;
    
    try {
        $id = intval($id);
        $query = "SELECT * FROM trips WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Trip not found']);
            return;
        }
        
        $trip = $result->fetch_assoc();
        $trip['includes'] = json_decode($trip['includes'], true) ?? [];
        $trip['highlights'] = json_decode($trip['highlights'], true) ?? [];
        $trip['photos'] = json_decode($trip['photos'], true) ?? [];
        $trip['itinerary'] = json_decode($trip['itinerary'], true) ?? [];
        $trip['availableSpots'] = $trip['maxParticipants'] - $trip['currentBookings'];
        
        http_response_code(200);
        echo json_encode($trip);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// CREATE new trip
function createTrip() {
    global $conn;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        if (empty($data['title']) || empty($data['destination']) || empty($data['price'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            return;
        }
        
        $includes = json_encode($data['includes'] ?? []);
        $highlights = json_encode($data['highlights'] ?? []);
        $photos = json_encode($data['photos'] ?? []);
        $itinerary = json_encode($data['itinerary'] ?? []);
        
        $query = "INSERT INTO trips (
            title, destination, description, price, originalPrice, duration,
            startDate, endDate, image, maxParticipants, location, status,
            includes, highlights, accommodation, accommodationDetails,
            whatToBring, language, currency, visa, itinerary, photos
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param(
            'sssddiississsssssssss',
            $data['title'],
            $data['destination'],
            $data['description'],
            $data['price'],
            $data['originalPrice'],
            $data['duration'],
            $data['startDate'],
            $data['endDate'],
            $data['image'],
            $data['maxParticipants'],
            $data['location'],
            $data['status'],
            $includes,
            $highlights,
            $data['accommodation'],
            $data['accommodationDetails'],
            $data['whatToBring'],
            $data['language'],
            $data['currency'],
            $data['visa'],
            $itinerary,
            $photos
        );
        
        if ($stmt->execute()) {
            $tripId = $conn->insert_id;
            http_response_code(201);
            echo json_encode(['id' => $tripId, 'message' => 'Trip created successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create trip: ' . $stmt->error]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// UPDATE trip
function updateTrip() {
    global $conn;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Trip ID is required']);
            return;
        }
        
        $includes = json_encode($data['includes'] ?? []);
        $highlights = json_encode($data['highlights'] ?? []);
        $photos = json_encode($data['photos'] ?? []);
        $itinerary = json_encode($data['itinerary'] ?? []);
        
        $query = "UPDATE trips SET
            title = ?, destination = ?, description = ?, price = ?,
            originalPrice = ?, duration = ?, startDate = ?, endDate = ?,
            image = ?, maxParticipants = ?, location = ?, status = ?,
            includes = ?, highlights = ?, accommodation = ?,
            accommodationDetails = ?, whatToBring = ?, language = ?,
            currency = ?, visa = ?, itinerary = ?, photos = ?
            WHERE id = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param(
            'sssddiississssssssssi',
            $data['title'],
            $data['destination'],
            $data['description'],
            $data['price'],
            $data['originalPrice'],
            $data['duration'],
            $data['startDate'],
            $data['endDate'],
            $data['image'],
            $data['maxParticipants'],
            $data['location'],
            $data['status'],
            $includes,
            $highlights,
            $data['accommodation'],
            $data['accommodationDetails'],
            $data['whatToBring'],
            $data['language'],
            $data['currency'],
            $data['visa'],
            $itinerary,
            $photos,
            $data['id']
        );
        
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(['message' => 'Trip updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update trip: ' . $stmt->error]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// DELETE trip
function deleteTrip() {
    global $conn;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Trip ID is required']);
            return;
        }
        
        $id = intval($data['id']);
        $query = "DELETE FROM trips WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $id);
        
        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(['message' => 'Trip deleted successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete trip']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>