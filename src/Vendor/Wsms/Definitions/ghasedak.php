<?php
return array (
  'class' => 'ghasedak',
  'file' => 'class-wpsms-gateway-ghasedak.php',
  'name' => 'Ghasedak',
  'sha256' => '6c4ad22c0f6586c82abcc2584a8a61850da69f4a8b425c71faf32c18cd228e6d',
  'fields' => 
  array (
    'api_type' => 
    array (
      'label' => 'API Type',
      'type' => 'select',
      'options' => 
      array (
        'ghasedak.me' => 'سامانه جدید',
        'ghasedaksms.com' => 'سامانه قدیم',
      ),
      'placeholder' => '',
      'help' => '',
    ),
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., 50002178584000',
      'help' => 'Number or sender ID shown on recipient’s device.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your gateway API key.',
    ),
  ),
  'required' => 
  array (
    0 => 'api_type',
    1 => 'from',
    2 => 'api_key',
  ),
  'phone_format' => 'iran',
  'region' => 'iran',
  'soap' => false,
  'legacy_http' => false,
  'template' => true,
);
