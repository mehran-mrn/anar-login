<?php
return array (
  'class' => 'liveall',
  'file' => 'class-wpsms-gateway-liveall.php',
  'name' => 'Liveall',
  'sha256' => '0b598b574bb692e92733da1e45f5819c3449c1a75ca75ce1359f5b604d76cdba',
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
      'help' => 'A unique hash code for each account that authorizes each web request. That code you can find it on your account’s page.',
    ),
    'from' => 
    array (
      'label' => 'Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'The sender name of the SMS. There is a limit to 11 characters (latin characters). Allowed characters are: [A-Za-z0-9\\-\\.\\!\\#\\%\\&\\(\\)\\]',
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
