<?php
return array (
  'class' => 'deewan',
  'file' => 'class-wpsms-gateway-deewan.php',
  'name' => 'Deewan',
  'sha256' => '1e58095522311fd960381553044fae750de0db5be6ce915886bf64973a7a66bb',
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
      'help' => 'Enter your username.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your API Key.',
    ),
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., +1 555 123 4567',
      'help' => 'This is the number or sender ID displayed on recipients’ devices.
It might be a phone number (e.g., +1 555 123 4567) or an alphanumeric ID if supported by your gateway.',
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
  'legacy_http' => true,
  'template' => false,
);
