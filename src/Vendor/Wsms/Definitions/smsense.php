<?php
return array (
  'class' => 'smsense',
  'file' => 'class-wpsms-gateway-smsense.php',
  'name' => 'Smsense',
  'sha256' => 'a62ebf237132dc92771fc7b8f7457587ce56edc5c0dfa4fcb6cd53483503803a',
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
