<?php
return array (
  'class' => 'smsglobal',
  'file' => 'class-wpsms-gateway-smsglobal.php',
  'name' => 'Smsglobal',
  'sha256' => '55cacef8f771a1e528ce893134f6d065af5bb46e3ecfe6f4a96c6d1424ad2c3a',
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
      'help' => 'Enter your API key that is issued by SMSGlobal.',
    ),
    'password' => 
    array (
      'label' => 'API Secret',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter the API secret that is issued with your API key.',
    ),
    'from' => 
    array (
      'label' => 'Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your registered and approved sender name. More info?',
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
  'legacy_http' => false,
  'template' => false,
);
