<?php
/*
 * What this file does: Email list rules: sign-up checks and removal.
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

require_once __DIR__ . "/../classes/SubscriberClass.php";

/**
 * SubscriberController
 * The footer email list sign-up, and the team's list of subscribers.
 */
class SubscriberController
{
    private $model;

    public function __construct()
    {
        $this->model = new SubscriberClass();
    }

    public function subscribe($email, $customerId = null)
    {
        $email = mb_strtolower(trim((string) $email));
        if (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Enter an email address like you@example.com to join the list.'];
        }
        return $this->model->subscribe($email, $customerId ?: null)
            ? ['success' => true]
            : ['success' => false, 'error' => 'Unable to add you to the list. Try again.'];
    }

    public function getSubscribed($limit = null, $offset = 0)
    {
        return $this->model->getSubscribed($limit, $offset);
    }

    public function isSubscribed($email)
    {
        try {
            return $this->model->isSubscribed(mb_strtolower(trim((string) $email)));
        } catch (Exception $e) {
            return false; // the list table may not exist yet on this server
        }
    }

    public function countSubscribed()
    {
        return $this->model->countSubscribed();
    }

    public function unsubscribeEmail($email)
    {
        return $this->model->unsubscribeEmail(mb_strtolower(trim((string) $email)));
    }

    public function unsubscribe($subscriberId)
    {
        return $this->model->unsubscribe((int) $subscriberId);
    }
}
