<?php
return array (
  'class' => 'bulkgate',
  'file' => 'class-wpsms-gateway-bulkgate.php',
  'name' => 'Bulkgate',
  'sha256' => '70f344729bf688587eb5c6ff92592b39dca4611d0f75d74610b48906fdd84f48',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'Application ID',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your Application ID',
    ),
    'password' => 
    array (
      'label' => 'Application Token',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your Application Token',
    ),
    'from' => 
    array (
      'label' => 'Sender ID type',
      'type' => 'select',
      'options' => 
      array (
        'gSystem' => 'System Number',
        'gShort' => 'Short Code',
        'gText' => 'Text Sender',
        'gOwn' => 'Own Number',
        'gProfile' => 'BulkGate Sender ID Profile',
        'gMobile' => 'MobileConnect',
      ),
      'placeholder' => '',
      'help' => 'Please select what is your Sender ID type',
    ),
    'smsUnicode' => 
    array (
      'label' => 'Unicode',
      'type' => 'select',
      'options' => 
      array (
        'off' => 'Off',
        'on' => 'On',
      ),
      'placeholder' => '',
      'help' => 'When you activate Unicode, it allows you to use characters outside of the standard GSM character set.',
    ),
    'senderIdValue' => 
    array (
      'label' => 'Sender ID Value',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter value for Text Sender/Own Number/Profile/MobileConnect',
    ),
    'viberSender' => 
    array (
      'label' => 'Viber Sender',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Set your registered Viber Sender',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'from',
    3 => 'smsUnicode',
    4 => 'senderIdValue',
    5 => 'viberSender',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
