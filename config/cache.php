 <?php
return [
    'driver' => 'file',
    'path'   => BASE_PATH . '/storage/cache',  // must be writable
    'ttl'    => 300, // default seconds (5 min)
];

