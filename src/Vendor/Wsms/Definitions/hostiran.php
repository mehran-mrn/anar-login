<?php
return array (
  'class' => 'hostiran',
  'file' => 'class-wpsms-gateway-hostiran.php',
  'name' => 'Hostiran',
  'sha256' => 'fb3e3ecd93cd21f1384b759b1ac2c93abe29ef2f34d43d9668a3f17b44d389fa',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your username',
    ),
    'password' => 
    array (
      'label' => 'Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your password',
    ),
    'api_key' => 
    array (
      'label' => 'API Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your API token.',
    ),
    'from' => 
    array (
      'label' => 'Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your sender ID',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'api_key',
    3 => 'from',
  ),
  'phone_format' => 'iran',
  'region' => 'iran',
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
