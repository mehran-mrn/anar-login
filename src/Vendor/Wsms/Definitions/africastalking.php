<?php
return array (
  'class' => 'africastalking',
  'file' => 'class-wpsms-gateway-africastalking.php',
  'name' => 'Africastalking',
  'sha256' => '5e43928e5c607b86f9526266b86dd20da2fecbb3777c9fb89a48669ff8b59d37',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your Africa’s Talking application username.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Africa’s Talking application apiKey.',
    ),
    'from' => 
    array (
      'label' => 'Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your registered short code or alphanumeric, defaults to AFRICASTKNG.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'api_key',
    2 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
