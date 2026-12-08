<?php
return array (
  'class' => 'globalvoice',
  'file' => 'class-wpsms-gateway-globalvoice.php',
  'name' => 'Globalvoice',
  'sha256' => 'd606ac4a764ecc48d927331c2c407522724f1f086ced4977c2349bcb5feffdce',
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
      'label' => 'Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter Token of gateway',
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
