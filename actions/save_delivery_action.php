<?php

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/DeliveryController.php";

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/delivery.php');
}
verify_csrf();

$id = (int) ($_POST['option_id'] ?? 0);
$result = (new DeliveryController())->saveOption($id, $_POST);
if ($result['success']) {
    $_SESSION['success'] = $id ? 'Delivery area saved. New orders use the new price and days.' : 'Delivery area added.';
} else {
    $_SESSION['error'] = $result['error'];
    $_SESSION['delivery_old'] = ['id' => $id] + $_POST;
}
redirect('../views/admin/delivery.php' . ($id ? '#area-' . $id : '#add-area'));
