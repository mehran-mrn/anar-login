<?php
return array (
  'class' => 'smshooshmand',
  'file' => 'class-wpsms-gateway-smshooshmand.php',
  'name' => 'Smshooshmand',
  'sha256' => 'e6db8195277bf09c7016a20e5fdb93e12a6d7e295a0d2bb9314479ad2fe34f3b',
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
      'help' => '',
    ),
    'password' => 
    array (
      'label' => 'API Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => '',
    ),
    'from' => 
    array (
      'label' => 'Sender ID or number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => '',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'from',
  ),
  'phone_format' => 'iran',
  'region' => 'iran',
  'soap' => true,
  'legacy_http' => true,
  'template' => false,
);
