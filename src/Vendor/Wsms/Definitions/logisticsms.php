<?php
return array (
  'class' => 'logisticsms',
  'file' => 'class-wpsms-gateway-logisticsms.php',
  'name' => 'Logisticsms',
  'sha256' => 'c4d41b9ff9d491df5daa9d142b337ef9bbc72101f9cfa54b193f1c8e427d0428',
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
      'help' => 'Your LogisticSMS account username.',
    ),
    'password' => 
    array (
      'label' => 'API Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your LogisticSMS account password. It is used to obtain the API token automatically.',
    ),
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'One of your approved LogisticSMS sender lines.',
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
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
