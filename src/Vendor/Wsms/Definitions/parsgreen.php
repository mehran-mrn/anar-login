<?php
return array (
  'class' => 'parsgreen',
  'file' => 'class-wpsms-gateway-parsgreen.php',
  'name' => 'Parsgreen',
  'sha256' => 'feef467e6434af0a99acf4b292c43264351959a7b2feeb91be79ba000a4b2dcd',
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
