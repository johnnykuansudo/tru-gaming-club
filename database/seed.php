<?php
// Creates the two demo accounts, each with a linked member profile.
// Run from the project root:  php database/seed.php
// Safe to run more than once: accounts that already exist are skipped.
//
// These passwords are for local demos only. Never use them on a real server.

if (PHP_SAPI !== 'cli') {
    exit('Run this script from the command line.');
}

require_once __DIR__ . '/../includes/db.php';

$demoAccounts = [
    [
        'username' => 'admin',
        'password' => 'AdminDemo123!',
        'role'     => 'admin',
        'profile'  => [
            'real_name'       => 'Alex Admin',
            'gamertag'        => 'ClubAdmin',
            'email'           => 'admin@example.com',
            'program'         => 'Computing Science',
            'favorite_game'   => 'Rocket League',
            'gaming_platform' => 'PC',
        ],
    ],
    [
        'username' => 'member',
        'password' => 'MemberDemo123!',
        'role'     => 'member',
        'profile'  => [
            'real_name'       => 'Morgan Member',
            'gamertag'        => 'WolfPackGamer',
            'email'           => 'member@example.com',
            'program'         => 'Bachelor of Business Administration',
            'favorite_game'   => 'Valorant',
            'gaming_platform' => 'PlayStation 5',
        ],
    ],
];

$pdo = db();
$findUser = $pdo->prepare('SELECT user_id FROM users WHERE username = ?');
$insertUser = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
$insertMember = $pdo->prepare(
    'INSERT INTO members (user_id, real_name, gamertag, email, program, favorite_game, gaming_platform, join_date)
     VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())'
);

foreach ($demoAccounts as $account) {
    $findUser->execute([$account['username']]);
    if ($findUser->fetch()) {
        echo "Skipped '{$account['username']}': it already exists.\n";
        continue;
    }

    // Insert the user and the profile together, so we never end up with only one of them.
    $pdo->beginTransaction();
    try {
        $insertUser->execute([
            $account['username'],
            password_hash($account['password'], PASSWORD_DEFAULT),
            $account['role'],
        ]);
        $userId = (int) $pdo->lastInsertId();

        $p = $account['profile'];
        $insertMember->execute([
            $userId, $p['real_name'], $p['gamertag'], $p['email'],
            $p['program'], $p['favorite_game'], $p['gaming_platform'],
        ]);

        $pdo->commit();
        echo "Created '{$account['username']}' ({$account['role']}) with a linked member profile.\n";
    } catch (PDOException $e) {
        $pdo->rollBack();
        fwrite(STDERR, "Failed to create '{$account['username']}': {$e->getMessage()}\n");
        exit(1);
    }
}
