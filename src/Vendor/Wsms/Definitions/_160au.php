<?php
return array (
  'class' => '_160au',
  'file' => 'class-wpsms-gateway-_160au.php',
  'name' => ' 160Au',
  'sha256' => '0da3f51a122b353aa40902d5d7394c09b93ef38ec7833faa44d36868fd279293',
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
