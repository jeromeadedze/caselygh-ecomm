<?php
/*
 * What this file does: Checks cart requests (real case, in stock, sensible quantity) before CartClass
 *   changes the cart.
 *
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - The 'only N left' and 'up to 10' notes and clearer error messages.
 *
 * Independently developed:
 * - My lab work: add, list, update, remove, clear and merging the guest cart on login.
 * - Reviewing and testing every later change.
 */

require_once __DIR__ . "/../classes/CartClass.php";
require_once __DIR__ . "/../classes/ProductClass.php";

/**
 * CartController
 * Checks a request makes sense (real variant, in stock, sensible quantity)
 * before asking CartClass to change the cart.
 */
class CartController
{
    private $cartModel;
    private $productModel;

    public function __construct()
    {
        $this->cartModel = new CartClass();
        $this->productModel = new ProductClass();
    }

    /**
     * Add a ready-made case for a chosen phone model and case type.
     * Returns ['success' => bool, 'error' => string]
     */
    public function addProduct($cartKey, $customerId, $productId, $modelId, $caseType, $qty)
    {
        if (!in_array($caseType, ['Standard', 'Tough'], true)) {
            return ['success' => false, 'error' => 'Choose a case type.'];
        }
        $variant = $this->productModel->getVariant($productId, $modelId, $caseType);
        if (!$variant || !$variant['is_active']) {
            return ['success' => false, 'error' => 'This case is not made for that phone. Choose another phone or case.'];
        }
        if ((int) $variant['stock'] < 1) {
            return ['success' => false, 'error' => 'Sold out for ' . $variant['model_name'] . '. Choose another phone or case.'];
        }
        $wanted = max(1, (int) $qty);
        $qty = min($wanted, (int) $variant['stock'], 10);
        $ok = $this->cartModel->addVariant($cartKey, $customerId, $variant['variant_id'], $qty);
        if (!$ok) {
            return ['success' => false, 'error' => 'Could not add to cart. Try again.'];
        }
        // Say so when fewer were added than asked for, so the cart isn't a surprise.
        $note = null;
        if ($qty < $wanted) {
            $note = $qty === (int) $variant['stock']
                ? "Only $qty left for " . $variant['model_name'] . ", so $qty added to your cart."
                : "You can add up to 10 at a time, so 10 added to your cart.";
        }
        return ['success' => true, 'note' => $note];
    }

    public function addDesign($cartKey, $customerId, $designId)
    {
        return $this->cartModel->addDesign($cartKey, $customerId, $designId);
    }

    public function getCartItems($cartKey)
    {
        return $this->cartModel->getCartItems($cartKey);
    }

    public function getCartCount($cartKey)
    {
        return $this->cartModel->getCartCount($cartKey);
    }

    public function getCartTotal($cartKey)
    {
        return $this->cartModel->getCartTotal($cartKey);
    }

    public function updateQty($cartId, $qty, $cartKey)
    {
        return $this->cartModel->updateQty($cartId, (int) $qty, $cartKey);
    }

    public function removeItem($cartId, $cartKey)
    {
        return $this->cartModel->removeItem($cartId, $cartKey);
    }

    public function clearCart($cartKey)
    {
        return $this->cartModel->clearCart($cartKey);
    }

    public function attachCustomer($cartKey, $customerId)
    {
        return $this->cartModel->attachCustomer($cartKey, $customerId);
    }

    // Items whose stock dropped below the quantity in the cart.
    public function findStockProblems(array $items)
    {
        $problems = [];
        foreach ($items as $item) {
            if (!$item['is_custom'] && (int) $item['stock'] < (int) $item['qty']) {
                $problems[] = $item['item_name'] . ' (' . $item['model_name'] . ')';
            }
        }
        return $problems;
    }
}
