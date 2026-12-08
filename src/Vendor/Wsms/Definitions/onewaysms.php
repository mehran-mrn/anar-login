<?php
return array (
  'class' => 'onewaysms',
  'file' => 'class-wpsms-gateway-onewaysms.php',
  'name' => 'Onewaysms',
  'sha256' => 'c887ccd557c1bd27683c04680da2cb335b8b5cff1f819a1f305a179d4a7fcee1',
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
    'gatewayMtApiUrl' => 
    array (
      'label' => 'MT URL',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter the MT (Mobile Terminating) API URL',
    ),
    'gatewayBalanceApiUrl' => 
    array (
      'label' => 'Credit Balance URL',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter the credit balance API URL',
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
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'gatewayMtApiUrl',
    3 => 'gatewayBalanceApiUrl',
    4 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
