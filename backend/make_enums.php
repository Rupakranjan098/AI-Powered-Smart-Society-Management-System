<?php

$dir = __DIR__ . '/app/Enums';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$enums = [
    'RoleEnum' => ['resident', 'admin', 'security', 'worker'],
    'PlanTypeEnum' => ['basic', 'standard', 'enterprise'],
    'ComplaintCategoryEnum' => ['plumbing', 'electrical', 'housekeeping', 'lift', 'water', 'parking', 'security', 'gardening', 'other'],
    'ComplaintPriorityEnum' => ['critical', 'high', 'medium', 'low'],
    'ComplaintStatusEnum' => ['pending', 'assigned', 'accepted', 'on_the_way', 'started', 'completed', 'rejected'],
    'VisitorTypeEnum' => ['delivery', 'guest', 'cab', 'service'],
    'VisitorPlatformEnum' => ['blinkit', 'swiggy', 'zomato', 'amazon', 'flipkart', 'courier', 'milk', 'laundry', 'maid', 'other'],
    'VisitorStatusEnum' => ['pending', 'approved', 'rejected', 'entered', 'exited'],
    'GuestPassStatusEnum' => ['pending', 'used', 'expired'],
    'AnnouncementTypeEnum' => ['notice', 'event', 'poll', 'maintenance_reminder'],
    'PaymentTypeEnum' => ['maintenance', 'parking', 'clubhouse', 'penalty'],
    'PaymentStatusEnum' => ['pending', 'paid', 'overdue'],
    'SosTypeEnum' => ['medical', 'fire', 'security', 'general'],
    'SosStatusEnum' => ['active', 'resolved'],
];

foreach ($enums as $name => $values) {
    $file = $dir . '/' . $name . '.php';
    $content = "<?php\n\nnamespace App\Enums;\n\nenum {$name}: string\n{\n";
    foreach ($values as $value) {
        $case = strtoupper($value);
        $content .= "    case {$case} = '{$value}';\n";
    }
    $content .= "}\n";
    file_put_contents($file, $content);
}

echo "Enums generated successfully.\n";
