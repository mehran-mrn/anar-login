<?php
return array (
  'class' => 'hostpinnacle',
  'file' => 'class-wpsms-gateway-hostpinnacle.php',
  'name' => 'Hostpinnacle',
  'sha256' => '02ebf4508470f1dd986e86d6ccf66c1b9598a599ad9d04d9912936d71c64bd81',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'Registered Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your username.',
    ),
    'password' => 
    array (
      'label' => 'Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your password.',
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
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter API key of gateway. You can avail it from your control panel.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'from',
    3 => 'api_key',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
