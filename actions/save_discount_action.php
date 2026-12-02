<?php

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/DiscountController.php";

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/discounts.php');
}
verify_csrf();

$ctrl = new DiscountController();
if (isset($_POST['code_id'])) {
    // Turn a code on or off.
    $active = !empty($_POST['active']);
    $ctrl->setActive($_POST['code_id'], $active);
    $_SESSION['success'] = $active ? 'Code turned back on.' : 'Code turned off. Customers can no longer use it.';
    redirect('../views/admin/discounts.php#codes');
}

$result = $ctrl->add($_POST);
if ($result['success']) {
    $_SESSION['success'] = $result['code'] . ' is ready. Customers can enter it at checkout.';
    redirect('../views/admin/discounts.php#codes');
}
$_SESSION['error'] = $result['error'];
$_SESSION['discount_old'] = $_POST;
redirect('../views/admin/discounts.php#new-code');
