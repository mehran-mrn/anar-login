<?php
return array (
  'class' => 'ippanel',
  'file' => 'class-wpsms-gateway-ippanel.php',
  'name' => 'Ippanel',
  'sha256' => 'f58c8a4778d11cdadc54b22fc7f5309307b25c83d9ba68d0865a0a6be9e3359e',
  'fields' => 
  array (
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., +983000505',
      'help' => 'A line from your IPPanel account, for example +983000505 or 3000505.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Make it in your panel under Developers → Access Keys. The API uses this key, not the username and password you sign in with.',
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
