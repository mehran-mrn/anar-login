<?php
return array (
  'class' => 'signalads',
  'file' => 'class-wpsms-gateway-signalads.php',
  'name' => 'Signalads',
  'sha256' => 'e501bbe9a453b08e308346f719ebaf5e89b3fb73e8960fde44efe18a4d1e556b',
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
      'help' => 'Enter your API key.',
    ),
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., +1 555 123 4567',
      'help' => 'Enter the SMS Sender number.',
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
  'legacy_http' => true,
  'template' => false,
);
