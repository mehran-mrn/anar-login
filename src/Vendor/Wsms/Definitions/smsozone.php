<?php
return array (
  'class' => 'smsozone',
  'file' => 'class-wpsms-gateway-smsozone.php',
  'name' => 'Smsozone',
  'sha256' => '4c195425dcb0ef9f8d5257b81c9d7babff6d3e46279885b3fa6b65f4155da706',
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
    'dlt_template_id' => 
    array (
      'label' => 'Registered DLT Template ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your Registered DLT Template ID.',
    ),
    'entity_id' => 
    array (
      'label' => 'DLT Entity ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your Registered Entity ID. This field is optional.',
    ),
    'channel' => 
    array (
      'label' => 'SMS Channel',
      'type' => 'select',
      'options' => 
      array (
        'Trans' => 'Transactional',
        'Promo' => 'Promotional',
      ),
      'placeholder' => '',
      'help' => 'Please select SMS channel.',
    ),
  ),
  'required' => 
  array (
    0 => 'api_key',
    1 => 'from',
    2 => 'dlt_template_id',
    3 => 'channel',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
