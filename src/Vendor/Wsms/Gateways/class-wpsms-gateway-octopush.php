<?php
/**
 * Adapted for Anar Toolkit on 2026-12-08 from WSMS 7.2.15.
 * Upstream: VeronaLabs and contributors, GPL-2.0-or-later.
 * Changes: isolated namespace/hooks, safe HTTP/SOAP compatibility and dependency removal.
 * Original source hashes and license: ../manifest.json and ../LICENSE.txt.
 */

namespace Anar\Login\Vendor\Wsms\Gateway;

require_once dirname( __DIR__ ) . "/Runtime.php";

if (!defined('ABSPATH')) exit; // Exit if accessed directly

use Exception;
use WP_Error;
use Anar\Login\Vendor\Wsms\Gateway;

class octopush extends Gateway
{
    private $wsdl_link = "https://api.octopush.com/v1/public";
    public $tariff = "https://www.octopush.com/";
    public $documentUrl = 'https://wsms.io/docs/octopush-gateway-setup';
    public $unitrial = true;
    public $unit;
    public $flash = "disable";
    public $isflash = false;
    public $api_login;
    public $api_key;
    public $from;

    public function __construct()
    {
        parent::__construct();
        $this->bulk_send       = true;
        $this->supportMedia    = false;
        $this->supportIncoming = true;
        $this->validateNumber  = "Mobile with + and country code";
        $this->help            = "The mobile number must include the <b>country code</b>. To automatically add the country code to the number, set the Country Code Prefix option from the Settings - General section. for <b>bulk send</b>, set Delivery Method to Batch SMS Queue.";
        $this->gatewayFields   = [
            'api_login' => [
                'id'   => 'api_login',
                'name' => __('API Login', 'anar-gateways'),
                'desc' => __('Enter your API Login - Username (Email address)', 'anar-gateways'),
            ],
            'api_key'   => [
                'id'   => 'api_key',
                'name' => __('API Key', 'anar-gateways'),
                'desc' => __('Enter your API KEY', 'anar-gateways'),
            ],
            'from'      => [
                'id'   => 'from',
                'name' => __('Sender', 'anar-gateways'),
                'desc' => __('Enter Sender Name', 'anar-gateways'),
            ],
        ];

    }

    public function SendSMS()
    {
        /**
         * Modify sender number
         *
         * @param string $this ->from sender number.
         * @since 3.4
         *
         */
        $this->from = apply_filters('anar_vendor_sms_from', $this->from);

        /**
         * Modify Receiver number
         *
         * @param array $this ->to receiver number
         * @since 3.4
         *
         */
        $this->to = apply_filters('anar_vendor_sms_to', $this->to);

        /**
         * Modify text message
         *
         * @param string $this ->msg text message.
         * @since 3.4
         *
         */
        $this->msg = apply_filters('anar_vendor_sms_msg', $this->msg);

        try {

            $recipients = array_map(function ($number) {
                return [
                    'phone_number' => $number,
                ];
            }, $this->to);

            $params = [
                'headers' => [
                    'api-login'    => $this->api_login,
                    'api-key'      => $this->api_key,
                    'Content-Type' => 'application/json',
                ],
                'body'    => wp_json_encode([
                    'text'       => $this->msg,
                    'sender'     => $this->from,
                    'recipients' => $recipients,
                ]),
            ];

            $response = $this->request('POST', $this->wsdl_link . '/sms-campaign/send', [], $params, false);

            if (isset($response->code)) {
                throw new Exception($response->message);
            }

            $this->log($this->from, $this->msg, $this->to, $response);

            /**
             * Run hook after send sms.
             *
             * @param string $response result output.
             * @since 2.4
             *
             */
            do_action('anar_vendor_sms_send', $response);

            return $response;

        } catch (Exception $e) {
            $this->log($this->from, $this->msg, $this->to, $e->getMessage(), 'error');
            return new WP_Error('send-sms', $e->getMessage());
        }
    }

    public function GetCredit()
    {
        // Check if the API login and API key is entered.
        if (!$this->api_login or !$this->api_key) {
            return new \WP_Error('account-credit', esc_html__('API Login or API Key is not set.', 'anar-gateways'));
        }

        try {
            $params = [
                'headers' => [
                    'api-login' => $this->api_login,
                    'api-key'   => $this->api_key,
                ]
            ];

            $response = $this->request('GET', $this->wsdl_link . '/wallet/check-balance', [], $params, false);

            if (isset($response->code)) {
                throw new Exception($response->message);
            }

            return $response->amount . ' ' . $response->unit;

        } catch (Exception $e) {
            return new WP_Error('account-credit', $e->getMessage());
        }
    }
}