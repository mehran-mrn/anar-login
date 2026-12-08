<?php
return array (
  'class' => 'smsto',
  'file' => 'class-wpsms-gateway-smsto.php',
  'name' => 'Smsto',
  'sha256' => '7beee2ac11c8102472036632a610837162d1517b439ba31df45643135595a483',
  'fields' => 
  array (
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your sms.to API key from the API Clients tab in your sms.to dashboard.',
    ),
    'from' => 
    array (
      'label' => 'Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your approved sender ID registered in sms.to.',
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
