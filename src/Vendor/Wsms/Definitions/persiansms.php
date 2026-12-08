<?php
return array (
  'class' => 'persianSMS',
  'file' => 'class-wpsms-gateway-persiansms.php',
  'name' => 'Persiansms',
  'sha256' => 'e7fdfb0aaca628ac59978bdbeb5e25a7badc95fc21de412938b12342b6051c5a',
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
