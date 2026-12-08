<?php
return array (
  'class' => 'octopush',
  'file' => 'class-wpsms-gateway-octopush.php',
  'name' => 'Octopush',
  'sha256' => '69b8b3beacadfca17e08ae57b68dc2dff1d6ebecd388d0e4a2db4cfb010137b4',
  'fields' => 
  array (
    'api_login' => 
    array (
      'label' => 'API Login',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your API Login - Username (Email address)',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your API KEY',
    ),
    'from' => 
    array (
      'label' => 'Sender',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter Sender Name',
    ),
  ),
  'required' => 
  array (
    0 => 'api_login',
    1 => 'api_key',
    2 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
