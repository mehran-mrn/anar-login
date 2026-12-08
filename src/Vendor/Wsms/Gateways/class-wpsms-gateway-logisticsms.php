<?php
/**
 * Adapted for Anar Toolkit on 2026-12-08 from WSMS 7.2.15.
 * Upstream: VeronaLabs and contributors, GPL-2.0-or-later.
 * Changes: isolated namespace/hooks, safe HTTP/SOAP compatibility and dependency removal.
 * Original source hashes and license: ../manifest.json and ../LICENSE.txt.
 */

namespace Anar\Login\Vendor\Wsms\Gateway;

require_once dirname( __DIR__ ) . "/Runtime.php";

if (!defined('ABSPATH')) {
    exit;
} // Exit if accessed directly

use Exception;
use WP_Error;

/**
 * LogisticSMS gateway (https://logisticsms.ir).
 *
 * Iranian SMS infrastructure provider with a token-based REST API. The plugin
 * first calls /api/v1/login with the account username and API password to
 * obtain a token, then sends that token in the X-API-TOKEN header on every
 * request (send and account balance).
 *
 * @see http://logisticsms.ir/api-docs/
 */
class logisticsms extends \Anar\Login\Vendor\Wsms\Gateway
{
    /**
     * API base URL (including version).
     *
     * @var string
     */
    private $apiBase = "https://api.logisticsms.ir/api/v1";

    /**
     * Pricing page URL.
     *
     * @var string
     */
    public $tariff = "https://logisticsms.ir/";

    /**
     * @var bool
     */
    public $unitrial = false;

    /**
     * @var string
     */
    public $unit;

    /**
     * @var string
     */
    public $flash = "disabled";

    /**
     * @var bool
     */
    public $isflash = false;

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->bulk_send      = true;
        $this->has_key        = false;
        $this->validateNumber = "Enter the recipient mobile number in standard format, for example 09121234567.";
        $this->help           = __('LogisticSMS uses your account Username and API Password to obtain an access token automatically. Enter the Username and API Password from your LogisticSMS panel, and set one of your approved sender lines as the Sender ID.', 'anar-gateways');

        $this->gatewayFields = [
            'username' => [
                'id'   => 'gateway_username',
                'name' => __('API Username', 'anar-gateways'),
                'desc' => __('Your LogisticSMS account username.', 'anar-gateways'),
            ],
            'password' => [
                'id'   => 'gateway_password',
                'name' => __('API Password', 'anar-gateways'),
                'desc' => __('Your LogisticSMS account password. It is used to obtain the API token automatically.', 'anar-gateways'),
            ],
            'from'     => [
                'id'   => 'gateway_sender_id',
                'name' => __('Sender Number', 'anar-gateways'),
                'desc' => __('One of your approved LogisticSMS sender lines.', 'anar-gateways'),
            ],
        ];
    }

    /**
     * Send SMS message.
     *
     * @return array|WP_Error
     */
    public function SendSMS()
    {
        // Filters for customization.
        $this->from = apply_filters('anar_vendor_sms_from', $this->from);
        $this->to   = apply_filters('anar_vendor_sms_to', $this->to);
        $this->msg  = apply_filters('anar_vendor_sms_msg', $this->msg);

        if (empty($this->username) || empty($this->password)) {
            $error = __('Username and API Password are required.', 'anar-gateways');
            $this->log($this->from, $this->msg, $this->to, $error, 'error');

            return new WP_Error('account-credentials', $error);
        }

        try {
            $token      = $this->getToken();
            $recipients = array_filter(array_map('trim', (array) $this->to));
            $results    = [];

            foreach ($recipients as $recipient) {
                $params = [
                    'headers' => [
                        'X-API-TOKEN' => $token,
                        'Accept'      => 'application/json',
                    ],
                    'body'    => [
                        'receptor' => $recipient,
                        'message'  => $this->msg,
                        'sender'   => $this->from,
                    ],
                ];

                try {
                    $response = $this->request('POST', "{$this->apiBase}/sms/send", [], $params, false);

                    if (!is_object($response) || !isset($response->msg)) {
                        throw new Exception(esc_html__('Unexpected response from the LogisticSMS send endpoint.', 'anar-gateways'));
                    }

                    if ($response->msg !== 'success') {
                        throw new Exception(esc_html((string) $response->msg));
                    }

                    $results[] = $response;
                } catch (Exception $e) {
                    $error = new WP_Error('send-sms', $e->getMessage(), array('recipient' => $recipient));
                    $results[] = $error;

                    $this->log($this->from, $this->msg, array($recipient), $e->getMessage(), 'error');
                }
            }

            $this->log($this->from, $this->msg, $this->to, $results);

            /**
             * Fires after an SMS is sent.
             *
             * @param mixed $results API responses.
             */
            do_action('anar_vendor_sms_send', $results);

            return $results;
        } catch (Exception $e) {
            $this->log($this->from, $this->msg, $this->to, $e->getMessage(), 'error');

            return new WP_Error('send-sms', $e->getMessage());
        }
    }

    /**
     * Get the remaining SMS credit on the account.
     *
     * @return float|WP_Error
     */
    public function GetCredit()
    {
        try {
            if (empty($this->username) || empty($this->password)) {
                throw new Exception(esc_html__('Username and API Password are required.', 'anar-gateways'));
            }

            $token  = $this->getToken();
            $params = [
                'headers' => [
                    'X-API-TOKEN' => $token,
                    'Accept'      => 'application/json',
                ],
            ];

            $response = $this->request('GET', "{$this->apiBase}/account/info", [], $params, false);

            if (!is_object($response) || !isset($response->msg) || $response->msg !== 'success' || !isset($response->data->sms_charge)) {
                throw new Exception(esc_html__('Unexpected response from the LogisticSMS account endpoint.', 'anar-gateways'));
            }

            return (float) $response->data->sms_charge;
        } catch (Exception $e) {
            return new WP_Error('account-credit', $e->getMessage());
        }
    }

    /**
     * Authenticate with username and password and return the API token.
     *
     * @return string
     * @throws Exception When the login fails or the response is not parseable.
     */
    private function getToken()
    {
        $params = [
            'headers' => [
                'Accept' => 'application/json',
            ],
            'body'    => [
                'username' => $this->username,
                'password' => $this->password,
            ],
        ];

        $response = $this->request('POST', "{$this->apiBase}/login", [], $params, false);

        if (!is_object($response) || !isset($response->msg)) {
            throw new Exception(esc_html__('Unexpected response from the LogisticSMS login endpoint.', 'anar-gateways'));
        }

        if ($response->msg !== 'success' || empty($response->data->token)) {
            throw new Exception(esc_html((string) $response->msg));
        }

        return (string) $response->data->token;
    }
}
