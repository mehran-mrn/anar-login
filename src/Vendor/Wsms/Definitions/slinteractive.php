<?php
return array (
  'class' => 'slinteractive',
  'file' => 'class-wpsms-gateway-slinteractive.php',
  'name' => 'Slinteractive',
  'sha256' => '2165d3821b7e96a0ef83bed59ec17501630a0a3f224d85016329c998b3348107',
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
  'legacy_http' => true,
  'template' => false,
);
