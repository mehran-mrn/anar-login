<?php
return array (
  'class' => 'gateway',
  'file' => 'class-wpsms-gateway-gateway.php',
  'name' => 'Gateway',
  'sha256' => 'f2045a19414ae093d96367448a41b701707456ebf97325586883cbbb8f56077b',
  'fields' => 
  array (
    'api_key' => 
    array (
      'label' => 'API ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please enter your API ID.',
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
      'help' => 'Please enter your sender ID.',
    ),
  ),
  'required' => 
  array (
    0 => 'api_key',
    1 => 'password',
    2 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
