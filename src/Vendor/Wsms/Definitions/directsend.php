<?php
return array (
  'class' => 'directsend',
  'file' => 'class-wpsms-gateway-directsend.php',
  'name' => 'Directsend',
  'sha256' => '346176ce0efdc918b788b153eefc72c72567f5308c6436f987acd88954e7eb88',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Directsend issued ID.',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Directsend issued API key.',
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
    'kakao_plus_id' => 
    array (
      'label' => 'Kakao Plus ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your Kakao plus ID.',
    ),
    'user_template_no' => 
    array (
      'label' => 'User Template Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter the registered template number.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'api_key',
    2 => 'from',
    3 => 'kakao_plus_id',
    4 => 'user_template_no',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
