<?php
return array (
  'class' => 'smspoint',
  'file' => 'class-wpsms-gateway-smspoint.php',
  'name' => 'Smspoint',
  'sha256' => 'cb4f405e28bebe72719fc814af0dab56f487b1f3e8828c8c5a84ce87ae4432fa',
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
