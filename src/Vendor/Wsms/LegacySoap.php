<?php
/** Compatibility for legacy NuSOAP calls using the native PHP SOAP extension. */
namespace Anar\Login\Vendor\Wsms;
defined('ABSPATH') || exit;
#[\AllowDynamicProperties]
final class LegacySoap {
    private $client;
    private $error = '';
    public $fault = false;
    public $decode_utf8 = false;
    public $soap_defencoding = 'UTF-8';
    public function __construct($url, $wsdl = true) {
        $url = preg_replace('#^http:#i', 'https:', $url);
        $this->client = new SafeSoap($url, ['exceptions' => true, 'connection_timeout' => 15, 'cache_wsdl' => WSDL_CACHE_MEMORY, 'stream_context' => stream_context_create(['http' => ['timeout' => 15], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]])]);
    }
    public function call($method, $arguments = []) {
        try { return json_decode(json_encode($this->client->__soapCall($method, [$arguments])), true); }
        catch (\Throwable $error) { $this->fault = true; $this->error = 'SOAP request failed.'; return false; }
    }
    public function getError() { return $this->error; }
}
