<?php
return array (
  'class' => 'smssolutions',
  'file' => 'class-wpsms-gateway-smssolutions.php',
  'name' => 'Smssolutions',
  'sha256' => '77b1b690de325ea0f6a12418080a9cedbae9c935dfff3120fc9ff5c27f5b1a0d',
  'fields' => 
  array (
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please enter you API key. You can avail it from your control panel.',
    ),
  ),
  'required' => 
  array (
    0 => 'api_key',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
