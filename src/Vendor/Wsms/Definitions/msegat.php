<?php
return array (
  'class' => 'msegat',
  'file' => 'class-wpsms-gateway-msegat.php',
  'name' => 'Msegat',
  'sha256' => '65661738a968ef89f3c267c06635e8ce56ad6d706c449b44c8f4ffa430a5f19d',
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
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., +1 555 123 4567',
      'help' => 'This is the number or sender ID displayed on recipients’ devices.
It might be a phone number (e.g., +1 555 123 4567) or an alphanumeric ID if supported by your gateway.',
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
    0 => 'username',
    1 => 'from',
    2 => 'api_key',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
