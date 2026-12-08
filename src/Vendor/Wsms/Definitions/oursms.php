<?php
return array (
  'class' => 'oursms',
  'file' => 'class-wpsms-gateway-oursms.php',
  'name' => 'Oursms',
  'sha256' => '7ca6a5337cd93e1e88bacee0b6859472080b93d5914983a80a513a8ca5384765',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'API Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., YourGatewayUsername123',
      'help' => 'Enter the username provided by your SMS gateway.',
    ),
    'api_key' => 
    array (
      'label' => 'API Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please enter API token of gateway. You can avail it from your control panel.',
    ),
    'from' => 
    array (
      'label' => 'Sender Name',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please enter your Sender Name or sender ID.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'api_key',
    2 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
