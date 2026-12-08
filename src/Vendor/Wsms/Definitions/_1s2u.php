<?php
return array (
  'class' => '_1s2u',
  'file' => 'class-wpsms-gateway-_1s2u.php',
  'name' => ' 1S2U',
  'sha256' => 'faeb722a74fb522df171d1c8860e8d93e358c43ad92d4523a7188e76fdada689',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'Registered Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your username.',
    ),
    'password' => 
    array (
      'label' => 'Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your password.',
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
    1 => 'password',
    2 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
