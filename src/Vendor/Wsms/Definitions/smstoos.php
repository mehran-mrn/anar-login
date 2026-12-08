<?php
return array (
  'class' => 'smstoos',
  'file' => 'class-wpsms-gateway-smstoos.php',
  'name' => 'Smstoos',
  'sha256' => '3ba051f89dbbe7880204d177f40218667200db6f2b30d6cfc00105da7cd899e5',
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
