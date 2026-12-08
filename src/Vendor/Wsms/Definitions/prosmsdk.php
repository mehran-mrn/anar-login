<?php
return array (
  'class' => 'prosmsdk',
  'file' => 'class-wpsms-gateway-prosmsdk.php',
  'name' => 'Prosmsdk',
  'sha256' => 'ea0aa2765e321172ed69b66bc0d4e579ee5d31f4cb65674f884341ce9de4659c',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'API Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => '',
    ),
    'password' => 
    array (
      'label' => 'API Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => '',
    ),
    'from' => 
    array (
      'label' => 'Sender ID or number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => '',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
