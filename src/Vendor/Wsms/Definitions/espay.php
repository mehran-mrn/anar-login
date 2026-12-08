<?php
return array (
  'class' => 'espay',
  'file' => 'class-wpsms-gateway-espay.php',
  'name' => 'Espay',
  'sha256' => '1a39d1ec4b5f2c62b76ad7d0bcd18b6ef58be29278c250b3ea2fe7f8f426f723',
  'fields' => 
  array (
    'from' => 
    array (
      'label' => 'API Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter Sender ID of gateway',
    ),
    'signaturekey' => 
    array (
      'label' => 'Signature key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter Signature Key of gateway',
    ),
  ),
  'required' => 
  array (
    0 => 'from',
    1 => 'signaturekey',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
