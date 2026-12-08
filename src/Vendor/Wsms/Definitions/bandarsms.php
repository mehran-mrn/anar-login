<?php
return array (
  'class' => 'bandarsms',
  'file' => 'class-wpsms-gateway-bandarsms.php',
  'name' => 'Bandarsms',
  'sha256' => 'c023c846b1a6b0eab1e5ab238d20ae963165da67d41d53e649a40f60234d19a4',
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
  'phone_format' => 'iran',
  'region' => 'iran',
  'soap' => true,
  'legacy_http' => true,
  'template' => false,
);
