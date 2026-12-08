<?php
return array (
  'class' => 'tubelightcommunications',
  'file' => 'class-wpsms-gateway-tubelightcommunications.php',
  'name' => 'Tubelightcommunications',
  'sha256' => 'cd845cd66fe2cd2714d3155d8d8a90021f0cf9577ad737b8e6c2052a5521327c',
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
      'help' => 'Username provided by Tubelight',
    ),
    'password' => 
    array (
      'label' => 'Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Password provided by Tubelight',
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
    'route' => 
    array (
      'label' => 'Route',
      'type' => 'select',
      'options' => 
      array (
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
      ),
      'placeholder' => '',
      'help' => 'Please select the route.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'from',
    3 => 'route',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
