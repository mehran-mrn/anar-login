<?php
return array (
  'class' => 'smsgatewayhub',
  'file' => 'class-wpsms-gateway-smsgatewayhub.php',
  'name' => 'Smsgatewayhub',
  'sha256' => 'f8377ed42a11b22c4ad49dff0aae736a06ada37112018feaea7968419a92b1c5',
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
      'label' => 'Registered Entity ID',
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
  'legacy_http' => false,
  'template' => false,
);
