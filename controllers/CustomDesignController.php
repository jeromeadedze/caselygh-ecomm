<?php
/*
 * What this file does: Custom design rules: saving studio uploads, approval, and who may view a
 *   design.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the rules from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../classes/CustomDesignClass.php";
require_once __DIR__ . "/../classes/ProductClass.php";
require_once __DIR__ . "/../functions/upload_functions.php";

/**
 * CustomDesignController
 * Saves designs from the custom case studio and handles the
 * team's approve / reject decisions.
 */
class CustomDesignController
{
    private $designModel;
    private $productModel;

    public function __construct()
    {
        $this->designModel = new CustomDesignClass();
        $this->productModel = new ProductClass();
    }

    /**
     * Save a studio design.
     * $designFile = the PNG the studio exported; $sourceFile = the customer's photo (optional).
     * Returns ['success' => bool, 'design_id' => int, 'error' => string]
     */
    public function saveDesign($cartKey, $customerId, $modelId, $caseType, $text, $settings, $designFile, $sourceFile)
    {
        if (!in_array($caseType, ['Standard', 'Tough'], true)) {
            return ['success' => false, 'error' => 'Choose a case type.'];
        }
        if (!$this->productModel->getModelById($modelId)) {
            return ['success' => false, 'error' => 'Choose your phone model.'];
        }

        // PNG normally; large collages arrive as high-quality JPEG to stay under upload limits.
        $design = save_uploaded_image($designFile, PRIVATE_UPLOAD_DIR . '/designs', ['image/png', 'image/jpeg']);
        if (!$design['success']) {
            return ['success' => false, 'error' => 'Your design could not be saved: ' . $design['error']];
        }

        $sourceName = null;
        if ($sourceFile && ($sourceFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $source = save_uploaded_image($sourceFile, PRIVATE_UPLOAD_DIR . '/sources');
            if (!$source['success']) {
                return ['success' => false, 'error' => 'Your photo could not be saved: ' . $source['error']];
            }
            $sourceName = $source['filename'];
        }

        $text = mb_substr(trim((string) $text), 0, 14);
        $price = price_for(CUSTOM_CASE_PRICE, $caseType);
        $settingsJson = json_encode(is_array($settings) ? $settings : []);

        $id = $this->designModel->createDesign($cartKey, $customerId, $modelId, $caseType, $design['filename'], $sourceName, $text, $settingsJson, $price);
        return $id ? ['success' => true, 'design_id' => $id] : ['success' => false, 'error' => 'Unable to save your design. Try again.'];
    }

    const MAX_PHOTOS = 36;

    // A design's original photos, in collage order. source_image holds "a.jpg,b.jpg,…".
    public static function sourceList($design)
    {
        return array_values(array_filter(explode(',', (string) ($design['source_image'] ?? ''))));
    }

    /**
     * Save one more original photo for a collage, straight after the design itself.
     * Only the person who made the design can add to it, and only within 30 minutes.
     * Returns ['success' => bool, 'error' => string]
     */
    public function addSourcePhoto($designId, $file, $cartKey, $customerId)
    {
        $design = $this->designModel->getDesign((int) $designId);
        if (!$design || !$this->canView($design, $cartKey, $customerId, false)
            || $this->designModel->secondsSinceCreated((int) $designId) > 1800) {
            return ['success' => false, 'error' => 'That design can no longer be changed.'];
        }
        if (count(self::sourceList($design)) >= self::MAX_PHOTOS) {
            return ['success' => false, 'error' => 'A design keeps up to ' . self::MAX_PHOTOS . ' photos.'];
        }
        $saved = save_uploaded_image($file, PRIVATE_UPLOAD_DIR . '/sources');
        if (!$saved['success']) {
            return $saved;
        }
        try {
            $this->designModel->addSourceImage((int) $designId, $saved['filename']);
        } catch (Exception $e) {
            // Usually the 2026_12_08_collage_originals migration hasn't been run, so the list is too long to store.
            error_log('Casely collage originals: ' . $e->getMessage());
            @unlink(PRIVATE_UPLOAD_DIR . '/sources/' . $saved['filename']);
            return ['success' => false, 'error' => 'Unable to keep this photo.'];
        }
        return ['success' => true];
    }

    public function getDesignsByCustomer($customerId, $limit = 50)
    {
        return $this->designModel->getDesignsByCustomer($customerId, $limit);
    }

    public function getDesign($designId)
    {
        return $this->designModel->getDesign($designId);
    }

    public function getDesignsForReview($status = 'pending')
    {
        return $this->designModel->getDesignsForReview($status);
    }

    public function countPendingPaid()
    {
        return $this->designModel->countPendingPaid();
    }

    public function review($designId, $decision, $note)
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return false;
        }
        if ($decision === 'rejected' && trim($note) === '') {
            return false;
        }
        $ok = $this->designModel->setStatus($designId, $decision, trim($note) ?: null);
        if ($ok && $decision === 'rejected') {
            $this->followUp($designId, 'waiting');
        }
        return $ok;
    }

    // ---------- After a rejection ----------
    // Each step the team can take, and the state it leads to.
    const FOLLOW_UPS = ['waiting', 'refund_due', 'refunded'];

    // Returns true, or an error message.
    public function followUp($designId, $state)
    {
        if (!in_array($state, self::FOLLOW_UPS, true)) {
            return 'Unable to save that. Try again.';
        }
        try {
            $this->designModel->setFollowUp((int) $designId, $state);
            return true;
        } catch (PDOException $e) {
            // The follow_up column comes from database/migrations/2026_12_12_design_follow_up.sql.
            error_log('Design follow-up failed: ' . $e->getMessage());
            return 'Unable to save that. Run the 2026_12_12_design_follow_up.sql migration in phpMyAdmin first.';
        }
    }

    // The team uploads the new design the customer sent; it is approved for printing.
    // Returns true, or an error message.
    public function replaceDesign($designId, $file)
    {
        $design = $this->designModel->getDesign((int) $designId);
        if (!$design || $design['status'] !== 'rejected') {
            return 'This design is no longer waiting for a new one.';
        }
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'Choose the new design file first.';
        }
        $saved = save_uploaded_image($file, PRIVATE_UPLOAD_DIR . '/designs', ['image/png', 'image/jpeg']);
        if (!$saved['success']) {
            return $saved['error'] === 'Use a JPG, PNG or WebP photo.' ? 'Use a PNG or JPG file.' : $saved['error'];
        }
        try {
            $this->designModel->replaceImage((int) $designId, $saved['filename']);
        } catch (PDOException $e) {
            @unlink(PRIVATE_UPLOAD_DIR . '/designs/' . $saved['filename']);
            error_log('Design replace failed: ' . $e->getMessage());
            return 'Unable to save that. Run the 2026_12_12_design_follow_up.sql migration in phpMyAdmin first.';
        }
        return true;
    }

    public function getOrderIdForDesign($designId)
    {
        return $this->designModel->getOrderIdForDesign((int) $designId);
    }

    // How many rejected designs still need the team (shown on the admin menu).
    public function countFollowUps()
    {
        try {
            return $this->designModel->countFollowUps();
        } catch (PDOException $e) {
            return 0; // migration not run yet
        }
    }

    // A Ghana number in the form WhatsApp links need (233XXXXXXXXX), or '' if it can't tell.
    public static function whatsappNumber($phone)
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (preg_match('/^0(\d{9})$/', $digits, $m)) {
            return '233' . $m[1];
        }
        return preg_match('/^\d{11,15}$/', $digits) ? $digits : '';
    }

    // Who may see a design image: its owner (same cart or account) or an admin.
    public function canView(array $design, $cartKey, $customerId, $isAdmin)
    {
        return $isAdmin
            || hash_equals($design['cart_key'], (string) $cartKey)
            || ($customerId && (int) $design['customer_id'] === (int) $customerId);
    }
}
