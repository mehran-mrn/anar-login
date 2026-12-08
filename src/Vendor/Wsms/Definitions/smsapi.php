<?php
return array (
  'class' => 'smsapi',
  'file' => 'class-wpsms-gateway-smsapi.php',
  'name' => 'Smsapi',
  'sha256' => 'cb882e41bb699804aee77fa4746cc6fcb39a29b9d91ab61f0eac6f637ea4542a',
  'fields' => 
  array (
    'api_key' => 
    array (
      'label' => 'API Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please enter your API Token.',
    ),
    'from' => 
    array (
      'label' => 'Sender Name',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please enter your Sender Name or sender ID.',
    ),
  ),
  'required' => 
  array (
    0 => 'api_key',
    1 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
