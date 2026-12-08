<?php
return array (
  'class' => 'smsdk',
  'file' => 'class-wpsms-gateway-smsdk.php',
  'name' => 'Smsdk',
  'sha256' => '4e19af4a285c84ad50faa7593e482612d3453192b3e417323ba92598f51307e8',
  'fields' => 
  array (
    'from' => 
    array (
      'label' => 'Sender Name',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Sender Name',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter API key of gateway',
    ),
  ),
  'required' => 
  array (
    0 => 'from',
    1 => 'api_key',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
