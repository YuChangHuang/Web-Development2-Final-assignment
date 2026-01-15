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
        
        // Enrich my_bikes with bike details
        foreach ($myBikes as $myBike) {
            if ($myBike->bike_id) {
                $myBike->bike = $this->bikeService->findById($myBike->bike_id);
            }
        }
        
        require __DIR__ . '/../Views/my_bikes/index.php';
    }

    public function create($vars = [])
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                $bikes = $this->bikeService->getAll();
                require __DIR__ . '/../Views/my_bikes/form.php';
                return;
            }

            $bikeId = !empty($_POST['bike_id']) ? (int)$_POST['bike_id'] : null;
            $nickname = trim($_POST['nickname'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            $userId = Session::getUserId();
            $this->myBikeService->create($userId, $bikeId, $nickname ?: null, $notes ?: null);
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

            $this->myBikeService->update($id, $bikeId, $nickname ?: null, $notes ?: null);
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
                $this->myBikeService->delete($id);
                Session::flash('success', 'Bike deleted successfully');
            } else {
                Session::flash('error', 'Bike not found');
            }
        }

        header('Location: /my-bikes');
        exit;
    }
}
