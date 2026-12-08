<?php
return array (
  'class' => 'mediana',
  'file' => 'class-wpsms-gateway-mediana.php',
  'name' => 'Mediana',
  'sha256' => '3c5b968be681d852d22acd1102b62f3979d59f0d716f46a246082d8ec4807559',
  'fields' => 
  array (
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., 3000505',
      'help' => 'Your dedicated Mediana line. Leave empty to send from Mediana\'s shared line.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Find it in your Mediana panel. The API uses this key, not the username and password you sign in with.',
    ),
  ),
  'required' => 
  array (
    0 => 'from',
    1 => 'api_key',
  ),
  'phone_format' => 'iran',
  'region' => 'iran',
  'soap' => false,
  'legacy_http' => false,
  'template' => true,
);
