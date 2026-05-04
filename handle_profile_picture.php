<?php
session_start();
include 'config.php';

// Security check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    http_response_code(403);
    die(json_encode(['error' => 'Unauthorized']));
}

$user_id = (int)$_SESSION['user_id'];

// Handle file upload or camera capture
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uploadDir = __DIR__ . '/profile_pictures/';
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Check if image data is from camera (base64) or file upload
    if (isset($_POST['camera_image'])) {
        // Handle camera capture (base64 data URL)
        $imageData = $_POST['camera_image'];
        
        // Remove data:image/jpeg;base64, prefix
        if (strpos($imageData, 'data:image') === 0) {
            $imageData = substr($imageData, strpos($imageData, ',') + 1);
            $imageData = base64_decode($imageData);
            
            $fileName = 'profile_' . $user_id . '_' . time() . '.jpg';
            $filePath = $uploadDir . $fileName;
            
            if (file_put_contents($filePath, $imageData)) {
                // Delete old picture if exists
                $update_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
                $update_stmt->bind_param("i", $user_id);
                $update_stmt->execute();
                $old = $update_stmt->get_result()->fetch_assoc();
                $update_stmt->close();
                
                if ($old['profile_picture'] && file_exists($uploadDir . $old['profile_picture'])) {
                    unlink($uploadDir . $old['profile_picture']);
                }
                
                // Update database
                $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
                $stmt->bind_param("si", $fileName, $user_id);
                $stmt->execute();
                $stmt->close();
                
                echo json_encode(['success' => true, 'message' => 'Photo saved from camera!']);
                exit;
            } else {
                echo json_encode(['error' => 'Failed to save image']);
                exit;
            }
        }
    } elseif (isset($_FILES['profile_image'])) {
        // Handle file upload
        $file = $_FILES['profile_image'];
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if ($file['size'] > $maxSize) {
            echo json_encode(['error' => 'File too large (max 5MB)']);
            exit;
        }
        
        if (!in_array($file['type'], $allowed)) {
            echo json_encode(['error' => 'Invalid image format. Use JPG, PNG, GIF, or WebP']);
            exit;
        }
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['error' => 'Upload error: ' . $file['error']]);
            exit;
        }
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = 'profile_' . $user_id . '_' . time() . '.' . $ext;
        $filePath = $uploadDir . $fileName;
        
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            // Delete old picture if exists
            $update_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
            $update_stmt->bind_param("i", $user_id);
            $update_stmt->execute();
            $old = $update_stmt->get_result()->fetch_assoc();
            $update_stmt->close();
            
            if ($old['profile_picture'] && file_exists($uploadDir . $old['profile_picture'])) {
                unlink($uploadDir . $old['profile_picture']);
            }
            
            // Update database
            $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
            $stmt->bind_param("si", $fileName, $user_id);
            $stmt->execute();
            $stmt->close();
            
            echo json_encode(['success' => true, 'message' => 'Photo uploaded successfully!', 'picture' => $fileName]);
            exit;
        } else {
            echo json_encode(['error' => 'Failed to move uploaded file']);
            exit;
        }
    }
}

echo json_encode(['error' => 'No image data received']);
?>
