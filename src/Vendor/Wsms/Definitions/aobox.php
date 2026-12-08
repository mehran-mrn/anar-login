<?php
return array (
  'class' => 'aobox',
  'file' => 'class-wpsms-gateway-aobox.php',
  'name' => 'Aobox',
  'sha256' => '9a5bd248bee2489b96f2edc738d8b16656d1ea23ae098d29e407e8c8d411080f',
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
      'label' => 'Sender',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'The SMS sender, maximum 11 characters. If not set “AObox” will be used as sender. Note: some routes do not allow a free sender and some routes only allow a fixed sender. ',
    ),
    'route' => 
    array (
      'label' => 'Route',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'The gateway route via which the SMS is sent. Different routes have different features and quality. Route numbers you can use are supplied by your sales account.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'from',
    3 => 'route',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
