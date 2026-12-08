<?php
return array (
  'class' => 'smartsmsgateway',
  'file' => 'class-wpsms-gateway-smartsmsgateway.php',
  'name' => 'Smartsmsgateway',
  'sha256' => 'c55c69fba16acf0648bd83e2f7d13765efc6903ee609873c2a7b0d7ca9ad9dd9',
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
    'password' => 
    array (
      'label' => 'API Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., YourGatewayPassword456',
      'help' => 'Enter the password associated with your SMS gateway account.',
    ),
    'from' => 
    array (
      'label' => 'Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your approved sender ID.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
