<?php
/**
 * Standalone native SOAP client for the published WebSMS Cyprus WSDL.
 * https://www.websms.com.cy/webservices/websms.wsdl
 */
namespace Anar\Login\Vendor\Wsms;
defined('ABSPATH') || exit;
final class WebsmsClient {
    private $soap;
    private $session;
    public function __construct($config) {
        $this->soap = new SafeSoap($config['wsdl_file']);
        $result = $this->soap->__soapCall('Authenticate', [['username' => $config['username'], 'password' => $config['password']]]);
        if (empty($result->success) || empty($result->session_id)) throw new \RuntimeException('WebSMS authentication failed.');
        $this->session = $result->session_id;
    }
    public function getCredits() {
        return $this->soap->__soapCall('getCredits', [$this->session]);
    }
    public function submitSM($from, $to, $message, $encoding = 'UCS2') {
        return $this->soap->__soapCall('sendSM', [['session_id' => $this->session, 'from' => $from, 'message' => $message, 'data_coding' => 'UCS2', 'to' => array_values((array) $to)]]);
    }
}
