<?php

namespace App\Controllers;

use App\Services\IMyBikeService;
use App\Services\MyBikeService;
use App\Services\IBikeService;
use App\Services\BikeService;
use App\Framework\Session;

class MyBikeController extends BaseController
{
    private IMyBikeService $myBikeService;
    private IBikeService $bikeService;

    public function __construct()
    {
        $this->myBikeService = new MyBikeService();
        $this->bikeService = new BikeService();
        $this->requireAuth();
    }

    public function index($vars = [])
    {
        $userId = Session::getUserId();
        $myBikes = $this->myBikeService->getByUserId($userId);
        $bikes = $this->bikeService->getAll();
        
        foreach ($myBikes as $myBike) {
            if ($myBike->bike_id) {
                $myBike->bike = $this->bikeService->findById($myBike->bike_id);
            }
        }
        
        require __DIR__ . '/../Views/my_bikes/index.php';
    }

    public function create($vars = [])
    {
        $myBike = null;
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                $bikes = $this->bikeService->getAll();
                require __DIR__ . '/../Views/my_bikes/form.php';
                return;
            }

            $bikeId = !empty($_POST['bike_id']) ? (int)$_POST['bike_id'] : null;
            $nickname = trim($_POST['nickname'] ?? '');
            $notes = trim($_POST['notes'] ?? '');
            $imageUrl = $this->handleImageUpload();

            $userId = Session::getUserId();
            $this->myBikeService->create($userId, $bikeId, $nickname ?: null, $notes ?: null, $imageUrl);
            Session::flash('success', 'Bike added successfully');
            header('Location: /my-bikes');
            exit;
        }

        $bikes = $this->bikeService->getAll();
        require __DIR__ . '/../Views/my_bikes/form.php';
    }

    public function update($vars = [])
    {
        $id = (int)($vars['id'] ?? 0);
        $userId = Session::getUserId();
        $myBike = $this->myBikeService->findById($id);

        if (!$myBike || $myBike->user_id !== $userId) {
            Session::flash('error', 'Bike not found');
            header('Location: /my-bikes');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                $bikes = $this->bikeService->getAll();
                require __DIR__ . '/../Views/my_bikes/form.php';
                return;
            }

            $bikeId = !empty($_POST['bike_id']) ? (int)$_POST['bike_id'] : null;
            $nickname = trim($_POST['nickname'] ?? '');
            $notes = trim($_POST['notes'] ?? '');
            
            $existingBike = $this->myBikeService->findById($id);
            $imageUrl = $this->handleImageUpload($existingBike ? $existingBike->image_url : null);

            $this->myBikeService->update($id, $bikeId, $nickname ?: null, $notes ?: null, $imageUrl);
            Session::flash('success', 'Bike updated successfully');
            header('Location: /my-bikes');
            exit;
        }

        $bikes = $this->bikeService->getAll();
        require __DIR__ . '/../Views/my_bikes/form.php';
    }

    public function delete($vars = [])
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                header('Location: /my-bikes');
                exit;
            }

            $id = (int)($vars['id'] ?? 0);
            $userId = Session::getUserId();
            $myBike = $this->myBikeService->findById($id);

            if ($myBike && $myBike->user_id === $userId) {
                if ($myBike->image_url && strpos($myBike->image_url, '/uploads/bikes/') !== false) {
                    $imagePath = __DIR__ . '/../../public' . $myBike->image_url;
                    if (file_exists($imagePath)) {
                        @unlink($imagePath);
                    }
                }
                
                $this->myBikeService->delete($id);
                Session::flash('success', 'Bike deleted successfully');
            } else {
                Session::flash('error', 'Bike not found');
            }
        }

        header('Location: /my-bikes');
        exit;
    }

    private function handleImageUpload(?string $existingImageUrl = null): ?string
    {
        // If no file uploaded, keep existing image
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return $existingImageUrl;
        }

        $file = $_FILES['image'];
        
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        // finfo_close() is deprecated in PHP 8.5+, objects are freed automatically

        if (!in_array($mimeType, $allowedTypes)) {
            Session::flash('error', 'Invalid file type. Only JPEG, PNG, GIF and WebP images are allowed.');
            return $existingImageUrl;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            Session::flash('error', 'File size too large. Maximum size is 5MB.');
            return $existingImageUrl;
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('bike_', true) . '.' . $extension;
        $uploadDir = __DIR__ . '/../../public/uploads/bikes/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $uploadPath = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            if ($existingImageUrl && strpos($existingImageUrl, '/uploads/bikes/') !== false) {
                $oldImagePath = __DIR__ . '/../../public' . $existingImageUrl;
                if (file_exists($oldImagePath)) {
                    @unlink($oldImagePath);
                }
            }
            
            return '/uploads/bikes/' . $filename;
        } else {
            Session::flash('error', 'Failed to upload image.');
            return $existingImageUrl;
        }
    }
}
