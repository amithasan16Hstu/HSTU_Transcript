<?php
return [
  // Database
  'db' => [
    'host'    => '127.0.0.1',
    'port'    => 3307,
    'name'    => 'transcript_db',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
  ],

  // Payments
  'payment' => [
    // 'gateway' -> 'mock' রাখলে manual mobile/bank কাজ করবে;
    // 'sslcommerz' দিলে SSLCommerz বাটন কাজ করবে (store_id/pass দিলে)
    'gateway' => 'mock',
    'amount'  => 100.00,
    'currency'=> 'BDT',

    // SSLCommerz config (sandbox/live)
    'sslcommerz' => [
      'store_id'     => 'YOUR_STORE_ID',
      'store_passwd' => 'YOUR_STORE_PASSWORD',
      'sandbox'      => true,
    ],

    // Manual account info (UI তে দেখাবে)
    'accounts' => [
      'bkash'  => '017XXXXXXXX',
      'nagad'  => '01XXXXXXXXX',
      'rocket' => '01XXXXXXXXX',
      'bank'   => 'Bank ABC, A/C: 1234567890, Branch: Dhaka',
    ],
  ],

  // App
  'app' => [
    'base_url' => 'http://localhost/transcript', // ← এটা তোমার লোকাল ইউআরএল
    'env'      => 'local', // local | production
  ],

  // Email (Notifier ব্যবহার করবে)
  'mail' => [
    'from' => 'no-reply@hstu.example',
  ],

  // Courier provider directory (Notifier ব্যবহার করবে)
  'courier' => [
    'providers' => [
      'sundarban' => [
        'name'    => 'Sundarban Courier',
        'email'   => 'ops@sundarban.example',
        'webhook' => null, // বাস্তব হলে এখানে তাদের webhook URL দিন
      ],
      'pathao' => [
        'name'    => 'Pathao Courier',
        'email'   => 'ops@pathao.example',
        'webhook' => null,
      ],
      'desh' => [
        'name'    => 'Desh Courier',
        'email'   => 'ops@desh.example',
        'webhook' => null,
      ],
    ],
  ],
];
