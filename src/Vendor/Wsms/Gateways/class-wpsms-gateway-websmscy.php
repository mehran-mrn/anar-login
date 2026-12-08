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

class websmscy extends \Anar\Login\Vendor\Wsms\Gateway
{
    private $wsdl_link = "https://www.websms.com.cy/webservices/websms.wsdl";
    public $tariff = "https://www.websms.com.cy/";
    public $unitrial = true;
    public $unit;
    public $flash = "disable";
    public $isflash = false;

    public function __construct()
    {
        parent::__construct();
        $this->validateNumber = "Phone numbers must be in the 9XXXXXXX format beginning with 99, 96 or 97";
        @ini_set("soap.wsdl_cache_enabled", "0");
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

        if (!class_exists('SoapClient')) {
            $this->log($this->from, $this->msg, $this->to, __('The Websmscy class could not be found. Please ensure the Websmscy library or plugin is properly loaded.', 'anar-gateways'), 'error');

            return new \WP_Error(
                'websmscy-missing',
                __('The Websmscy class could not be found. Please ensure the Websmscy library or plugin is properly loaded.', 'anar-gateways')
            );
        }

        // Get the credit.
        $credit = $this->GetCredit();

        // Check gateway credit
        if (is_wp_error($credit)) {
            // Log the result
            $this->log($this->from, $this->msg, $this->to, $credit->get_error_message(), 'error');

            return $credit;
        }

        $cfg = array(
            'wsdl_file' => $this->wsdl_link,
            'username' => $this->username,
            'password' => $this->password,
        );

        $ws = new \Anar\Login\Vendor\Wsms\WebsmsClient($cfg);

        try {
            $result = $ws->submitSM($this->from, $this->to, $this->msg, "GSM");

            if (isset($result->status) && $result->status == 'error') {
                throw new \Exception($result->error);
            }

            // Log the result
            $this->log($this->from, $this->msg, $this->to, $result);

            /**
             * Run hook after send sms.
             *
             * @param string $result result output.
             * @since 2.4
             *
             */
            do_action('anar_vendor_sms_send', $result);

            return $result;
        } catch (\Exception $e) {
            // Log th result
            $this->log($this->from, $this->msg, $this->to, $e->getMessage(), 'error');

            return new \WP_Error('send-sms', $e->getMessage());
        }
    }

    public function GetCredit()
    {
        if (!class_exists('SoapClient')) {
            return new \WP_Error(
                'websmscy-missing',
                __('The Websmscy class could not be found. Please ensure the Websmscy library or plugin is properly loaded.', 'anar-gateways')
            );
        }

        // Check username and password
        if (!$this->username && !$this->password) {
            return new \WP_Error('account-credit', __('API username or API password is not entered.', 'anar-gateways'));
        }

        if (!class_exists('SoapClient')) {
            return new \WP_Error('required-class', __('Class SoapClient not found. please enable php_soap in your php.', 'anar-gateways'));
        }

        $cfg = array(
            'wsdl_file' => $this->wsdl_link,
            'username' => $this->username,
            'password' => $this->password,
        );

        try {
            $ws = new \Anar\Login\Vendor\Wsms\WebsmsClient($cfg);
            $credits = $ws->getCredits();

            return $credits;

        } catch (\Exception $e) {
            return new \WP_Error('account-credit', $e->getMessage());
        }
    }
}