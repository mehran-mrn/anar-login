<?php
/**
 * Isolated compatibility contract for GPL WSMS transports; no WSMS runtime dependency.
 * Gateway metadata is compiled at build time. Instances exist only during sends.
 * Adapted from WP SMS 7.2.15, VeronaLabs, GPL-2.0-or-later. See LICENSE.txt.
 */
namespace Anar\Login\Vendor\Wsms;

defined('ABSPATH') || exit;

#[\AllowDynamicProperties]
class Gateway {
    public $username = '';
    public $password = '';
    public $has_key = false;
    public $from = '';
    public $to = [];
    public $msg = '';
    public $options = [];
    public $messageVariables = [];
    public $gatewayFields = [
        'username' => ['name' => 'API Username'],
        'password' => ['name' => 'API Password'],
        'from' => ['name' => 'Sender ID or number'],
        'has_key' => ['name' => 'API key'],
    ];
    public $media = [];
    public $isflash = false;
    public $sms_action = 'otp';
    public $payload = '';
    protected $db;
    protected $tb_prefix = '';

    public function __construct() {}

    /** OTP bodies, addresses, tokens and provider responses must never be logged. */
    public function log($sender, $message, $to, $response, $status = 'success', $media = []) {}

    protected function request($method, $url, $arguments = [], $params = [], $throwFailedHttpCodeResponse = true) {
        if ($arguments) $url = add_query_arg($arguments, $url);
        $url = preg_replace('#^http:#i', 'https:', $url);
        $result = (new \Anar\Login\Messaging\HttpClient())->request($method, $url, $params);
        if (is_wp_error($result)) throw new \RuntimeException('Gateway request failed.');
        $json = json_decode($result['body']);
        return null === $json ? $result['body'] : $json;
    }

    protected function getTemplateIdAndMessageBody() {
        $parts = explode('|', $this->msg, 2);
        return isset($parts[1]) && '' !== trim($parts[1]) ? ['template_id' => trim($parts[1]), 'message' => trim($parts[0])] : null;
    }

    public function getArgsFromPatternedMessages($separator = ':') {
        return explode($separator, $this->msg);
    }

    protected function convertToUnicode($message) {
        return strtoupper(bin2hex(mb_convert_encoding($message, 'UTF-16BE', 'UTF-8')));
    }
}
