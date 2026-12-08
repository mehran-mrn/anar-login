<?php
return array (
  'class' => 'smsbox',
  'file' => 'class-wpsms-gateway-smsbox.php',
  'name' => 'Smsbox',
  'sha256' => '8da29e2356803ef0f358dbe93f768c8f308a03eb55309e2df316e5cf783c64d3',
  'fields' => 
  array (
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
    'api_key' => 
    array (
      'label' => 'API Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'SMSBOX apikey, you can create this apikey by logging into your SMSBOX account.',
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
  'template' => false,
);
