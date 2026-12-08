<?php
return array (
  'class' => 'melipayamak',
  'file' => 'class-wpsms-gateway-melipayamak.php',
  'name' => 'Melipayamak',
  'sha256' => 'f2580f4efc1b193a81d0747c76ae3a35590eb1a283ebacb329bf131affee8c09',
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
      'help' => 'The username you use to log in to the Melipayamak panel.',
    ),
    'password' => 
    array (
      'label' => 'Password or API key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your Melipayamak panel password, or the API key from Developers → Web service settings in the panel.',
    ),
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter the sender number or sender ID registered with your SMS gateway.',
    ),
    'from_support_one' => 
    array (
      'label' => 'Backup sender 1 (optional)',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Optional: support sender number used with Smart SMS.',
    ),
    'from_support_two' => 
    array (
      'label' => 'Backup sender 2 (optional)',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Optional: secondary support sender used with Smart SMS.',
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
  'soap' => false,
  'legacy_http' => false,
  'template' => true,
);
