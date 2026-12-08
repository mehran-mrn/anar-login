<?php
return array (
  'class' => 'hellosms',
  'file' => 'class-wpsms-gateway-hellosms.php',
  'name' => 'Hellosms',
  'sha256' => '984061287b82793cfb0ce8b9721512080a2a5217621566d58d61bfbb422b6540',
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
