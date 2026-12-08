<?php
return array (
  'class' => 'sendapp',
  'file' => 'class-wpsms-gateway-sendapp.php',
  'name' => 'Sendapp',
  'sha256' => 'be65e723578b954789f45624f9a2c5082253e858082208d49be4077f96c1b4e6',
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
      'help' => 'Get the API Key from your SendApp account in https://sms.sendapp.live/api.php',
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
