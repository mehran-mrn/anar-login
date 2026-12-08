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

class spirius extends \Anar\Login\Vendor\Wsms\Gateway
{
    public $documentUrl = 'https://wsms.io/docs/spirius-gateway-setup';

    private $wsdl_link = "https://get.spiricom.spirius.com:55001/cgi-bin/";
    public $tariff = "http://www.spirius.com/";
    public $unitrial = false;
    public $unit;
    public $flash = "enable";
    public $isflash = false;

    public function __construct()
    {
        parent::__construct();
        $this->validateNumber = "+46701234567";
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

        // Get the credit.
        $credit = $this->GetCredit();

        // Check gateway credit
        if (is_wp_error($credit)) {
            // Log the result
            $this->log($this->from, $this->msg, $this->to, $credit->get_error_message(), 'error');

            return $credit;
        }

        // Implode numbers
        $to = implode(',', $this->to);

        // Unicode message
        $msg = urlencode($this->msg);

        $response = wp_remote_get($this->wsdl_link . "sendsms?User=" . $this->username . "&Pass=" . $this->password . "&To=" . $to . "&From=" . $this->from . "&Msg=" . $this->msg, array('timeout' => 30));

        // Check gateway credit
        if (is_wp_error($response)) {
            // Log the result
            $this->log($this->from, $this->msg, $this->to, $response->get_error_message(), 'error');

            return new \WP_Error('account-credit', $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);

        if ($response_code == '202') {
            // Log the result
            $this->log($this->from, $this->msg, $this->to, $response['body']);

            /**
             * Run hook after send sms.
             *
             * @param string $result result output.
             * @since 2.4
             *
             */
            do_action('anar_vendor_sms_send', $response['body']);

            return $response['body'];
        } else {
            // Log the result
            $this->log($this->from, $this->msg, $this->to, $response['body'], 'error');

            return new \WP_Error('send-sms', $response['body']);
        }
    }

    public function GetCredit()
    {
        // Check username and password
        if (!$this->username && !$this->password) {
            return new \WP_Error('account-credit', __('API username or API password is not entered.', 'anar-gateways'));
        }

        return 1;
    }
}