<?php
return array (
  'class' => 'kavenegar',
  'file' => 'class-wpsms-gateway-kavenegar.php',
  'name' => 'Kavenegar',
  'sha256' => '636d4e1a94361fca7bf8b784352ade43d9f25e2f2fb766a5b34bb02b6164efc0',
  'fields' => 
  array (
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., 10001234567890',
      'help' => 'Your line number from the Kavenegar panel.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your gateway API key.',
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
  'template' => true,
);
