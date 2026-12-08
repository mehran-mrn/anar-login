<?php
return array (
  'class' => 'rayo',
  'file' => 'class-wpsms-gateway-rayo.php',
  'name' => 'Rayo',
  'sha256' => '653c438f2aa35a38e9df13dd906cf0c4f93068e1f1273038640ab91ba2226ee9',
  'fields' => 
  array (
    'platform' => 
    array (
      'label' => 'Rayo account',
      'type' => 'select',
      'options' => 
      array (
        'rayo.gr' => 'Rayo.gr',
        'rayosms.com' => 'RayoSMS.com',
      ),
      'placeholder' => '',
      'help' => 'The site where you created your Rayo account.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your Rayo API key (Advanced > Settings in your Rayo account).',
    ),
    'from' => 
    array (
      'label' => 'Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., MYSHOP',
      'help' => 'A sender ID registered in your Rayo account.',
    ),
    'simulate' => 
    array (
      'label' => 'Test mode',
      'type' => 'select',
      'options' => 
      array (
        'off' => 'Off',
        'on' => 'On',
      ),
      'placeholder' => '',
      'help' => 'When on, Rayo accepts messages without sending them or using credits. Turn it off before going live.',
    ),
  ),
  'required' => 
  array (
    0 => 'platform',
    1 => 'api_key',
    2 => 'from',
    3 => 'simulate',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
