<?php
return array (
  'class' => 'revesms',
  'file' => 'class-wpsms-gateway-revesms.php',
  'name' => 'Revesms',
  'sha256' => '9872e967321f1a0563b18e08819d4c0dc9f3a620502346c3a8c22a957bd898e9',
  'fields' => 
  array (
    'gateway_ip' => 
    array (
      'label' => 'IP',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Gateway IP without \'port\', \'http\', \'https\', \'/\', \':\', etc. For example: 192.168.1.1',
    ),
    'gateway_port' => 
    array (
      'label' => 'Port',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Gateway port. For example: 8888',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'API key provided by termination.',
    ),
    'password' => 
    array (
      'label' => 'Secret Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Secret key provided by termination.',
    ),
    'from' => 
    array (
      'label' => 'Caller ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Sender Identification Number.',
    ),
  ),
  'required' => 
  array (
    0 => 'gateway_ip',
    1 => 'gateway_port',
    2 => 'api_key',
    3 => 'password',
    4 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
