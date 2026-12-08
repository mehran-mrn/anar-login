<?php
return array (
  'class' => '_textplode',
  'file' => 'class-wpsms-gateway-_textplode.php',
  'name' => ' Textplode',
  'sha256' => 'ee640e68337fd951d841c7aacf07ef8e94df16565dc978e0a2891ccc4193f2f9',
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
      'help' => 'Paste your Textplode API key here.',
    ),
    'sender' => 
    array (
      'label' => 'From Name',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Alphanumeric or phone number per Textplode rules.',
    ),
  ),
  'required' => 
  array (
    0 => 'api_key',
    1 => 'sender',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
