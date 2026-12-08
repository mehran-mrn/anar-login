<?php
return array (
  'class' => 'smses',
  'file' => 'class-wpsms-gateway-smses.php',
  'name' => 'Smses',
  'sha256' => '40d6e8f1869259f91acf96cebf38a2f27cee713d6a75648a8b8d5b4aec8f1445',
  'fields' => 
  array (
    'gateway_api_base_url' => 
    array (
      'label' => 'API Base URL',
      'type' => 'select',
      'options' => 
      array (
        'https://194.0.137.110:42161/' => 'https://194.0.137.110:42161',
      ),
      'placeholder' => '',
      'help' => 'Select the base URL for the SMS Gateway API.',
    ),
    'username' => 
    array (
      'label' => 'Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'sms.es API username (System ID).',
    ),
    'password' => 
    array (
      'label' => 'Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'sms.es API password.',
    ),
    'from' => 
    array (
      'label' => 'Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Alphanumeric or numeric sender (subject to local regulations).',
    ),
  ),
  'required' => 
  array (
    0 => 'gateway_api_base_url',
    1 => 'username',
    2 => 'password',
    3 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
