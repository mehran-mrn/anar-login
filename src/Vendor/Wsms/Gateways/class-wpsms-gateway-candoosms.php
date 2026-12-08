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

class candoosms extends \Anar\Login\Vendor\Wsms\Gateway
{
    private $wsdl_link = "http://my.candoosms.com/services/?wsdl";
    public $tariff = "http://candoosms.com/";
    public $unitrial = true;
    public $unit;
    public $flash = "disable";
    public $isflash = false;

    public function __construct()
    {
        parent::__construct();
        $this->validateNumber = "09xxxxxxxx";
    }

    public function SendSMS()
    {
        // Check if nusoap_client class exists
        if (!class_exists('SoapClient')) {
            return new \WP_Error('send-sms', esc_html__('nusoap_client class does not exist. Please enable it in your server configuration.', 'anar-gateways'));
        }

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

        $client                   = new \Anar\Login\Vendor\Wsms\LegacySoap($this->wsdl_link, true);
        $client->soap_defencoding = 'UTF-8';
        $client->decode_utf8      = false;

        $result = $client->call('Send', array(
            'username'  => $this->username,
            'password'  => $this->password,
            'srcNumber' => $this->from,
            'body'      => $this->msg,
            'destNo'    => $this->to,
            'flash'     => '0'
        ));

        if ($client->fault) {
            // Log the result
            $this->log($this->from, $this->msg, $this->to, $result, 'error');

            return new \WP_Error('send-sms', $result);
        } else {
            if ($client->getError()) {
                // Log the result
                $this->log($this->from, $this->msg, $this->to, $client->getError(), 'error');

                return new \WP_Error('send-sms', $client->getError());
            } else {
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
            }
        }
    }

    public function GetCredit()
    {
        // Check if nusoap_client class exists
        if (!class_exists('SoapClient')) {
            return new \WP_Error('account-credit', esc_html__('nusoap_client class does not exist. Please enable it in your server configuration.', 'anar-gateways'));
        }

        // Check username and password
        if (!$this->username && !$this->password) {
            return new \WP_Error('account-credit', esc_html__('API username or API password is not entered.', 'anar-gateways'));
        }

        $client = new \Anar\Login\Vendor\Wsms\LegacySoap($this->wsdl_link, true);

        if ($client->getError()) {
            return new \WP_Error('account-credit', $client->getError());
        }

        $result = $client->call('Balance', array('username' => $this->username, 'password' => $this->password));

        if ($result) {
            return $result;
        } else {
            return new \WP_Error('account-credit', $result);
        }
    }
}