<?php
return array (
  'class' => 'fast2sms',
  'file' => 'class-wpsms-gateway-fast2sms.php',
  'name' => 'Fast2Sms',
  'sha256' => 'ff385e0935a78331e51d44e81817150c3d9fd31e851eeeca4eafc2f211b70e59',
  'fields' => 
  array (
    'route' => 
    array (
      'label' => 'Route',
      'type' => 'select',
      'options' => 
      array (
        'dlt' => 'DLT SMS',
        'dlt_manual' => 'DLT Manual SMS',
        'q' => 'Quick SMS',
      ),
      'placeholder' => '',
      'help' => 'Please select SMS route.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter API key of gateway.',
    ),
    'from' => 
    array (
      'label' => 'Approved Sender ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter sender ID of gateway.',
    ),
    'entity_id' => 
    array (
      'label' => 'Entity ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your Registered Entity ID.',
    ),
  ),
  'required' => 
  array (
    0 => 'route',
    1 => 'api_key',
    2 => 'from',
    3 => 'entity_id',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
