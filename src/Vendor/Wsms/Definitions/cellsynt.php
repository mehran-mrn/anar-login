<?php
return array (
  'class' => 'cellsynt',
  'file' => 'class-wpsms-gateway-cellsynt.php',
  'name' => 'Cellsynt',
  'sha256' => 'd0aa0e4c01dd345fd101a14f9c04047872b78b3b91652f475b1ba606627b45fa',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'API Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter API username of gateway.',
    ),
    'password' => 
    array (
      'label' => 'API Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter API password of gateway.',
    ),
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Sender number or sender ID',
    ),
    'originatortype' => 
    array (
      'label' => 'Originator Type',
      'type' => 'select',
      'options' => 
      array (
        'alpha' => 'Alpha',
        'numeric' => 'Numeric',
        'shortcode' => 'Shortcode',
      ),
      'placeholder' => '',
      'help' => 'Please select originator type.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'from',
    3 => 'originatortype',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
