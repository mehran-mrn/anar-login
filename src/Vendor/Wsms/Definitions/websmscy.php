<?php
return array (
  'class' => 'websmscy',
  'file' => 'class-wpsms-gateway-websmscy.php',
  'name' => 'Websmscy',
  'sha256' => '2dc157352a4eb0a8a2ee73baf7c7247a8d2aeeade761167e7922620ba15c39cb',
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
  'phone_format' => 'cyprus',
  'region' => 'international',
  'soap' => true,
  'legacy_http' => false,
  'template' => false,
);
