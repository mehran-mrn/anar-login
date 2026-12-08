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

class prosms extends \Anar\Login\Vendor\Wsms\Gateway
{
    public $documentUrl = 'https://wsms.io/docs/prosms-gateway-setup';

    private $wsdl_link = 'https://api.prosms.se/v1';
    public $tariff = 'https://prosms.se/';
    public $flash = false;
    public $isflash = false;
    public $unitrial = true;
    public $unit;

    public function __construct()
    {
        parent::__construct();
        $this->validateNumber = esc_html__('46*********', 'anar-gateways');
        $this->has_key        = true;
        $this->help           = __('Note: that you need to get every \'Sender Name\' approved before you can use it as \'Sender Name\'. You can do it by going to your gateway account then go to this path : Account setting > SENDER NAME > Add', 'anar-gateways');
        $this->gatewayFields  = [
            'from'    => [
                'id'   => 'gateway_sender_name',
                'name' => esc_html__('Sender Name', 'anar-gateways'),
                'desc' => esc_html__('Sender Name', 'anar-gateways'),
            ],
            'has_key' => [
                'id'   => 'gateway_key',
                'name' => esc_html__('API Key', 'anar-gateways'),
                'desc' => esc_html__('Enter API key of gateway', 'anar-gateways')
            ]
        ];
    }

    public function SendSMS()
    {
        /**
         * Modify sender id
         */
        $this->from = apply_filters('anar_vendor_sms_from', $this->from);

        /**
         * Modify Receiver number
         */
        $this->to = apply_filters('anar_vendor_sms_to', $this->to);

        /**
         * Modify text message
         */
        $this->msg = apply_filters('anar_vendor_sms_msg', $this->msg);

        try {
            $args = [
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => "Bearer $this->has_key",
                ],
                'body'    => wp_json_encode([
                    'receiver'   => implode(',', $this->to),
                    'senderName' => $this->from,
                    'message'    => $this->msg,
                    'format'     => !empty($this->options['send_unicode']) ? 'UNICODE' : 'gsm',
                    'encoding'   => 'utf8'
                ])
            ];

            $response = $this->request('POST', "{$this->wsdl_link}/sms/send", [], $args, false);

            //check sender name
            if ($response->messageCode == '1017') {
                throw new Exception($response->errorResult);
            }

            if ($response->status == 'error') {
                if (isset($response->errorResult)) {
                    throw new Exception($this->buildErrorReportResult($response->errorResult));
                } else {
                    throw new Exception($response->message);
                }
            }


            $responseLog = [];
            foreach ($response->result->report->accepted as $item) {
                $responseLog[] = "{$response->status} Result <br>From {$item->receiver} - {$item->country}";
            }
            // Log the result
            $this->log($this->from, $this->msg, $this->to, implode(', ', $responseLog));

            /*
             * Run hook after send sms.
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
        try {
            // Check Api key
            if (!$this->has_key or !isset($this->has_key)) {
                throw new Exception(esc_html__('Api key for this gateway is required.', 'anar-gateways'));
            }

            $arguments = [
                'headers' => [
                    'Authorization' => "Bearer $this->has_key",
                ]
            ];

            $response = $this->request('GET', "{$this->wsdl_link}/user/getcreditvalue", [], $arguments, false);

            if ($response->status == 'error') {
                throw new Exception($response->message);
            }


            return $response->result;

        } catch (\Throwable $e) {
            return new \WP_Error('get-credit', $e->getMessage());
        }
    }

    private function buildErrorReportResult($response)
    {
        $errors = [];
        foreach ($response->report->rejected as $item) {
            $errors[] = "Number {$item->receiver} - {$item->message}";
        }

        return implode(', ', $errors);
    }
}

