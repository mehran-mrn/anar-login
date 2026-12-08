<?php
return array (
  'class' => 'sendappWhatsApp',
  'file' => 'class-wpsms-gateway-sendappWhatsApp.php',
  'name' => 'Sendappwhatsapp',
  'sha256' => '6fde7fc121ccd9984f572a596ea9e09e0f1a79b371a417c1667bcefab3d71ede',
  'fields' => 
  array (
    'api_key' => 
    array (
      'label' => 'Access Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Get the Access Token from your SendApp account in https://sendapp.cloud/dashboard/index/whatsapp',
    ),
    'from' => 
    array (
      'label' => 'Instance ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Instance ID',
    ),
  ),
  'required' => 
  array (
    0 => 'api_key',
    1 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
