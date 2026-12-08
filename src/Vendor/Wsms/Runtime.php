<?php
/** Safe WordPress HTTP functions for isolated GPL transports. */
namespace Anar\Login\Vendor\Wsms\Gateway;

defined('ABSPATH') || exit;

function wp_remote_request($url, $args = []) {
    $url = preg_replace('#^http:#i', 'https:', $url);
    $result = (new \Anar\Login\Messaging\HttpClient())->request($args['method'] ?? 'GET', $url, $args);
    if (is_wp_error($result)) return $result;
    return ['response' => ['code' => $result['status']], 'body' => $result['body'], 'headers' => []];
}
function wp_remote_post($url, $args = []) {
    $args['method'] = 'POST';
    return wp_remote_request($url, $args);
}
function wp_remote_get($url, $args = []) {
    $args['method'] = 'GET';
    return wp_remote_request($url, $args);
}

function file_get_contents($url) {
    $response = wp_remote_get($url);
    if (is_wp_error($response)) throw new \RuntimeException('Gateway request failed.');
    return $response['body'];
}
