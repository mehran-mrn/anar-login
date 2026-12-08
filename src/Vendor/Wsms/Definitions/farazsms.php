<?php
return array (
  'class' => 'farazsms',
  'file' => 'class-wpsms-gateway-farazsms.php',
  'name' => 'Farazsms',
  'sha256' => '5ad8d51ab47ef50a2dc275ada231d9ceb225e5d75915c4a870d61cbcb33ad523',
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
