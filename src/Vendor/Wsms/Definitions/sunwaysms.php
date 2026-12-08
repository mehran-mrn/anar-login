<?php
return array (
  'class' => 'sunwaysms',
  'file' => 'class-wpsms-gateway-sunwaysms.php',
  'name' => 'Sunwaysms',
  'sha256' => 'bc7a67d0b57e792ad6ef93b86b508826c6f089c5ce1b42cb56528390de4070f6',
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
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
