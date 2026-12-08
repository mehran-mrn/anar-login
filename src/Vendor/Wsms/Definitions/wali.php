<?php
return array (
  'class' => 'wali',
  'file' => 'class-wpsms-gateway-wali.php',
  'name' => 'Wali',
  'sha256' => '7de004eadc76329fa0db2e616f7d1b9a21f438e83e363c3379e156a75fffb6cc',
  'fields' => 
  array (
    'token' => 
    array (
      'label' => 'Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please enter your API key token. Obtain it here.',
    ),
    'device_id' => 
    array (
      'label' => 'WhatsApp Device ID (Optional)',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Optional target WhatsApp device ID (24 hexadecimal characters) to be used for message delivery. If not defined, the first created WhatsApp number will be used by default. You can arbitrarily send messages across multiple devices connected to your account. Obtain the WhatsApp device ID from the Web Dashboard > Click on the desired WhatsApp number > Copy ID field.',
    ),
  ),
  'required' => 
  array (
    0 => 'token',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
