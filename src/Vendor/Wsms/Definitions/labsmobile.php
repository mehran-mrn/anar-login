<?php
return array (
  'class' => 'labsmobile',
  'file' => 'class-wpsms-gateway-labsmobile.php',
  'name' => 'Labsmobile',
  'sha256' => '5aad8f5982e5468c0e7b2ae97ed3e2411e5d69bcab95428ee33c154ce1819f7d',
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
    'api_key' => 
    array (
      'label' => 'API key',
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
    3 => 'api_key',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => true,
  'legacy_http' => true,
  'template' => false,
);
