<?php
const DUP_REQUIRED = 3;   

function dupNormalize(string $s): string {
    return strtolower(trim($s));
}

function dupCompare(array $a, array $b): array {
    $passed = (int)(dupNormalize($a['name'])     === dupNormalize($b['name']))
            + (int)(dupNormalize($a['category']) === dupNormalize($b['category']))
            + (int)(dupNormalize($a['location']) === dupNormalize($b['location']));

    return ['is_dup' => $passed >= DUP_REQUIRED, 'passed' => $passed];
}


function findLostDuplicates(mysqli $conn, array $new, string $userId): array {
    $stmt = $conn->prepare(
        "SELECT item_name AS name, categoryLostItem AS category, locationLostItem AS location
         FROM lost_items_reports
         WHERE user_id <> ? AND LOWER(status) NOT IN ('rejected','claimed')"
    );
    $stmt->bind_param('s', $userId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $matches = [];
    foreach ($rows as $r) {
        $res = dupCompare($new, ['name' => $r['name'], 'category' => $r['category'], 'location' => $r['location']]);
        if ($res['is_dup']) {
            // walang owner info, privacy ng ibang user
            $matches[] = ['name' => $r['name'], 'category' => $r['category'], 'location' => $r['location']];
        }
    }
    return $matches;
}