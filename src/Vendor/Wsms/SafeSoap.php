<?php
/** HTTPS-only SOAP for isolated gateway transports. Loaded only with the SOAP extension. */
namespace Anar\Login\Vendor\Wsms;
defined('ABSPATH') || exit;
class SafeSoap extends \SoapClient {
    public function __construct($wsdl, $options = []) {
        $wsdl = preg_replace('#^http:#i', 'https:', $wsdl);
        if (!wp_http_validate_url($wsdl) || 'https' !== strtolower((string) wp_parse_url($wsdl, PHP_URL_SCHEME))) throw new \RuntimeException('A public HTTPS WSDL is required.');
        $options['connection_timeout'] = 15;
        $options['exceptions'] = true;
        $options['stream_context'] = stream_context_create(['http' => ['timeout' => 15, 'follow_location' => 0], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        parent::__construct($wsdl, $options);
    }
    public function __doRequest($request, $location, $action, $version, $oneWay = false): ?string {
        $location = preg_replace('#^http:#i', 'https:', $location);
        if (!wp_http_validate_url($location) || 'https' !== strtolower((string) wp_parse_url($location, PHP_URL_SCHEME))) throw new \RuntimeException('A public HTTPS endpoint is required.');
        return parent::__doRequest($request, $location, $action, $version, $oneWay);
    }
}
