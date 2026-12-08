<?php
return array (
  'class' => 'experttexting',
  'file' => 'class-wpsms-gateway-experttexting.php',
  'name' => 'Experttexting',
  'sha256' => 'b661b5e1a101fa5f500e3e85ebc4bb2a35b98e8e7bff25493c43573da89c3e4e',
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
      'help' => 'Your ET username. Ex: username=starcity',
    ),
    'password' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your API key (can be found in account settings). Ex: api_key=sswmp8r7l63y',
    ),
    'api_key' => 
    array (
      'label' => 'API secret',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your API secret (can be found in account settings). Ex: api_secret=5fq8vn07iyoqu3j',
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
    2 => 'api_key',
    3 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
