<?php
return array (
  'class' => 'sms',
  'file' => 'class-wpsms-gateway-sms.php',
  'name' => 'Sms',
  'sha256' => '96b5dca593092fd3256348c38968f2b533a3e23a594fea8a513033a2b0d3726f',
  'fields' => 
  array (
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
    0 => 'from',
    1 => 'api_key',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => true,
);
