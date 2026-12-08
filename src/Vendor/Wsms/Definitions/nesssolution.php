<?php
return array (
  'class' => 'nesssolution',
  'file' => 'class-wpsms-gateway-nesssolution.php',
  'name' => 'Nesssolution',
  'sha256' => '67982a96cfdd3f48a224bf956cfe5cbe8512abca843b3d6cacc19a9ce9e501bd',
  'fields' => 
  array (
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., +1 555 123 4567',
      'help' => 'Alphanumeric sender ID text, e.g. your brand name.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please enter your API Key, you can generate it by logging into your Settings.',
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
