<?php
return array (
  'class' => 'prosms',
  'file' => 'class-wpsms-gateway-prosms.php',
  'name' => 'Prosms',
  'sha256' => 'f574b8e36bd96977765d08b3f865473b3a92dfe7dfd41bc951e43eeeceb40b75',
  'fields' => 
  array (
    'from' => 
    array (
      'label' => 'Sender Name',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Sender Name',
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
    0 => 'from',
    1 => 'api_key',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
