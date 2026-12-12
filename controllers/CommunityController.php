<?php
/*
 * What this file does: Community photo rules: upload checks, approval, and the reward discount code.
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

require_once __DIR__ . "/../classes/CommunityClass.php";
require_once __DIR__ . "/../classes/DiscountClass.php";
require_once __DIR__ . "/../functions/upload_functions.php";

// The thank-you code for an approved community photo. Change these in core/app_config.php.
if (!defined('COMMUNITY_REWARD_PERCENT')) define('COMMUNITY_REWARD_PERCENT', 10); // % off the cases
if (!defined('COMMUNITY_REWARD_DAYS')) define('COMMUNITY_REWARD_DAYS', 90);       // days it can be used for

/**
 * CommunityController
 * Customer photo posts and their moderation.
 */
class CommunityController
{
    private $communityModel;

    public function __construct()
    {
        $this->communityModel = new CommunityClass();
    }

    public function submitPost($customerId, $productId, $file, $caption, $handle)
    {
        $upload = save_uploaded_image($file, PUBLIC_UPLOAD_DIR . '/community');
        if (!$upload['success']) {
            return ['success' => false, 'error' => $upload['error']];
        }
        $handle = trim((string) $handle);
        if ($handle !== '' && $handle[0] !== '@') {
            $handle = '@' . $handle;
        }
        $ok = $this->communityModel->addPost(
            $customerId,
            (int) $productId,
            $upload['filename'],
            mb_substr(trim((string) $caption), 0, 150),
            mb_substr($handle, 0, 40)
        );
        return $ok ? ['success' => true] : ['success' => false, 'error' => 'Unable to post your photo. Try again.'];
    }

    public function getApprovedPosts($limit = 24, $productId = null)
    {
        return $this->communityModel->getApprovedPosts($limit, $productId);
    }

    public function getPostsByStatus($status)
    {
        return $this->communityModel->getPostsByStatus($status);
    }

    public function getPostsByCustomer($customerId)
    {
        return $this->communityModel->getPostsByCustomer($customerId);
    }

    public function countPending()
    {
        return $this->communityModel->countPending();
    }

    /**
     * Approve or reject a post. Approving gives the customer a one-use discount
     * code for their next order. It goes into the discount codes list, so it
     * works at checkout and shows in Admin > Discounts.
     */
    public function moderate($postId, $decision)
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return false;
        }
        $post = $this->communityModel->getPost((int) $postId);
        if (!$post) {
            return false;
        }
        $code = null;
        if ($decision === 'approved') {
            // A post approved again keeps its first code.
            $code = $post['reward_code'] ?: 'COMMUNITY-' . strtoupper(bin2hex(random_bytes(3)));
            if (!$this->createRewardCode($code)) {
                return false;
            }
        }
        return $this->communityModel->setStatus($postId, $decision, $code);
    }

    // Adds the code to the discount codes list, unless it's already there.
    private function createRewardCode($code)
    {
        $discounts = new DiscountClass();
        try {
            if ($discounts->getByCode($code)) {
                return true;
            }
            return $discounts->add([
                'code' => $code, 'kind' => 'percent', 'value' => COMMUNITY_REWARD_PERCENT,
                'min_subtotal' => null, 'starts_on' => null, 'max_uses' => 1,
                'ends_on' => date('Y-m-d', strtotime('+' . COMMUNITY_REWARD_DAYS . ' days')),
            ]);
        } catch (Exception $e) {
            error_log('Casely community reward: ' . $e->getMessage());
            return false;
        }
    }

    // The customer's community codes that can still be used, with what each gives.
    public function getUsableRewardCodes($customerId)
    {
        try {
            return $this->communityModel->getUsableRewardCodes($customerId);
        } catch (Exception $e) {
            error_log('Casely community reward: ' . $e->getMessage());
            return [];
        }
    }
}
