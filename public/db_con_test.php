<?php
// PostgreSQL Connection Tester
echo "<h2>PostgreSQL Connection Tester</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; }
    table { border-collapse: collapse; width: 100%; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
    th { background-color: #f0f0f0; }
    .success { background-color: #d4edda; color: #155724; }
    .fail { background-color: #f8d7da; color: #721c24; }
</style>";

$connections = [
    // Z1 Servers
    [
        'host' => '172.25.144.132',
        'db'   => 'annapurna_z1',
        'users' => [
            ['user' => 'postgres', 'pass' => 'XKjbtr&X687Y*(^4'],
            ['user' => 'annapurna_write', 'pass' => 'Z1-W-BHJSt7u^*&s'],
            ['user' => 'annapurna_read', 'pass' => 'Z1-R-KzkarDYaw*WD'],
            ['user' => 'z1replicator', 'pass' => 'vJHtrb3IUS^d8WER'],
        ]
    ],
    [
        'host' => '172.25.156.44',
        'db'   => 'annapurna_z1',
        'users' => [
            ['user' => 'postgres', 'pass' => 'XKjbtr&X687Y*(^4'],
            ['user' => 'annapurna_write', 'pass' => 'Z1-W-BHJSt7u^*&s'],
            ['user' => 'annapurna_read', 'pass' => 'Z1-R-KzkarDYaw*WD'],
            ['user' => 'z1replicator', 'pass' => 'vJHtrb3IUS^d8WER'],
        ]
    ],
    [
        'host' => '172.25.150.223',
        'db'   => 'annapurna_z1',
        'users' => [
            ['user' => 'postgres', 'pass' => 'XKjbtr&X687Y*(^4'],
            ['user' => 'annapurna_write', 'pass' => 'Z1-W-BHJSt7u^*&s'],
            ['user' => 'annapurna_read', 'pass' => 'Z1-R-KzkarDYaw*WD'],
            ['user' => 'z1replicator', 'pass' => 'vJHtrb3IUS^d8WER'],
        ]
    ],

    // Z2 Server
    [
        'host' => '172.25.142.9',
        'db'   => 'annapurna_z2',
        'users' => [
            ['user' => 'postgres', 'pass' => 'C76)LkjHYs7*('],
            ['user' => 'annapurna_write', 'pass' => 'Z2-W-BHJSt7u^*&s'],
            ['user' => 'annapurna_read', 'pass' => 'Z2-R-KzkarDYaw*WD'],
            ['user' => 'z1replicator', 'pass' => 'vJHtrb3IUS^d8WER'],
        ]
    ],

    // Consolidate Server
    [
        'host' => '172.25.149.92',
        'db'   => 'annapurna_consolidate',
        'users' => [
            ['user' => 'postgres', 'pass' => 'CnKU67%*zSB&68'],
            ['user' => 'annapurna_consolidate_write', 'pass' => 'Con-W-DTZru^hgj367'],
            ['user' => 'annapurna_consolidate_read', 'pass' => 'Con-R-ytRXU^&%d8gu7'],
            ['user' => 'annapurna_consolidate_replicator', 'pass' => 'jBH5vi67557*&%6'],
        ]
    ],
];

echo "<table>";
echo "<tr>
        <th>Host</th>
        <th>Database</th>
        <th>Username</th>
        <th>Status</th>
        <th>Message</th>
      </tr>";

foreach ($connections as $conn) {
    $host = $conn['host'];
    $db   = $conn['db'];

    foreach ($conn['users'] as $cred) {
        $user = $cred['user'];
        $pass = $cred['pass'];

        $status = "fail";
        $message = "";

        try {
            $dsn = "pgsql:host=$host;dbname=$db;connect_timeout=5";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5
            ]);

            // Test query
            $stmt = $pdo->query("SELECT 1");
            $status = "success";
            $message = "✅ Connected successfully";
        } catch (PDOException $e) {
            $message = "❌ " . $e->getMessage();
        }

        echo "<tr class='$status'>";
        echo "<td>$host</td>";
        echo "<td>$db</td>";
        echo "<td>$user</td>";
        echo "<td>" . ($status === 'success' ? '✅ SUCCESS' : '❌ FAILED') . "</td>";
        echo "<td>$message</td>";
        echo "</tr>";
    }
}

echo "</table>";

// Also test postgres_exporter if needed
echo "<h3>Monitoring User (postgres_exporter)</h3>";
// You can add it manually if needed
?>