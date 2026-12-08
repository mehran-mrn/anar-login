<?php
return array (
  'class' => 'gunisms',
  'file' => 'class-wpsms-gateway-gunisms.php',
  'name' => 'Gunisms',
  'sha256' => 'e54c68c942d9687dc18bd477caa2e410209747040cbe31cc6418a415434329d3',
  'fields' => 
  array (
    'gateway_token' => 
    array (
      'label' => 'Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your Token.',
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
    0 => 'gateway_token',
    1 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
