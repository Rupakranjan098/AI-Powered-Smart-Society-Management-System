<?php

$file = __DIR__ . '/database/seeders/DatabaseSeeder.php';

$content = <<<PHP
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use App\Models\Society;
use App\Models\Flat;
use App\Models\Complaint;
use App\Models\Visitor;
use App\Models\Announcement;
use App\Models\Event;
use Illuminate\Support\Facades\Hash;
use App\Enums\RoleEnum;
use App\Enums\ComplaintCategoryEnum;
use App\Enums\ComplaintPriorityEnum;
use App\Enums\ComplaintStatusEnum;
use App\Enums\VisitorTypeEnum;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Roles
        foreach (RoleEnum::cases() as \$role) {
            Role::findOrCreate(\$role->value);
        }

        // 1. Create Society
        \$society = Society::create([
            'name' => 'Green Valley Heights',
            'address' => '123 Main Street, Tech City',
            'total_flats' => 100,
            'plan_type' => 'enterprise'
        ]);

        \$password = Hash::make('password');

        // 2. Create Admin
        \$admin = User::create([
            'society_id' => \$society->id,
            'name' => 'Society Admin',
            'email' => 'admin@society.com',
            'mobile' => '9999999990',
            'password' => \$password,
            'role' => RoleEnum::ADMIN->value,
            'is_verified' => true,
        ]);
        \$admin->assignRole(RoleEnum::ADMIN->value);

        // 3. Create Security Guards
        for (\$i = 1; \$i <= 2; \$i++) {
            \$guard = User::create([
                'society_id' => \$society->id,
                'name' => "Security Guard \$i",
                'email' => "security\$i@society.com",
                'mobile' => "999999998\$i",
                'password' => \$password,
                'role' => RoleEnum::SECURITY->value,
                'is_verified' => true,
            ]);
            \$guard->assignRole(RoleEnum::SECURITY->value);
        }

        // 4. Create Workers
        \$workerTypes = ['Plumber', 'Electrician', 'Housekeeping'];
        \$workers = [];
        foreach (\$workerTypes as \$index => \$type) {
            \$worker = User::create([
                'society_id' => \$society->id,
                'name' => \$type . ' Worker',
                'email' => strtolower(\$type) . "@society.com",
                'mobile' => "999999997\$index",
                'password' => \$password,
                'role' => RoleEnum::WORKER->value,
                'is_verified' => true,
            ]);
            \$worker->assignRole(RoleEnum::WORKER->value);
            \$workers[] = \$worker;
        }

        // 5. Create Residents & Flats
        \$residents = [];
        for (\$i = 1; \$i <= 3; \$i++) {
            \$resident = User::create([
                'society_id' => \$society->id,
                'name' => "Resident \$i",
                'email' => "resident\$i@society.com",
                'mobile' => "999999996\$i",
                'password' => \$password,
                'role' => RoleEnum::RESIDENT->value,
                'flat_number' => "A-10\$i",
                'is_verified' => true,
            ]);
            \$resident->assignRole(RoleEnum::RESIDENT->value);
            \$residents[] = \$resident;

            Flat::create([
                'society_id' => \$society->id,
                'block' => 'A',
                'flat_number' => "10\$i",
                'owner_user_id' => \$resident->id,
                'is_occupied' => true,
            ]);
        }

        // 6. Create Complaints
        \$categories = ComplaintCategoryEnum::cases();
        \$statuses = ComplaintStatusEnum::cases();
        \$priorities = ComplaintPriorityEnum::cases();

        for (\$i = 1; \$i <= 10; \$i++) {
            \$status = \$statuses[array_rand(\$statuses)]->value;
            \$assignedWorker = in_array(\$status, ['assigned', 'accepted', 'on_the_way', 'started', 'completed']) ? \$workers[array_rand(\$workers)]->id : null;
            
            Complaint::create([
                'society_id' => \$society->id,
                'raised_by_user_id' => \$residents[array_rand(\$residents)]->id,
                'category' => \$categories[array_rand(\$categories)]->value,
                'priority' => \$priorities[array_rand(\$priorities)]->value,
                'description' => "This is a sample complaint description #\$i",
                'status' => \$status,
                'assigned_worker_id' => \$assignedWorker,
            ]);
        }

        // 7. Create Visitors
        \$visitorTypes = VisitorTypeEnum::cases();
        for (\$i = 1; \$i <= 5; \$i++) {
            Visitor::create([
                'society_id' => \$society->id,
                'flat_id' => Flat::inRandomOrder()->first()->id,
                'visitor_name' => "Visitor \$i",
                'type' => \$visitorTypes[array_rand(\$visitorTypes)]->value,
                'status' => 'pending',
                'created_by_user_id' => \$guard->id,
            ]);
        }

        // 8. Create Announcements
        Announcement::create([
            'society_id' => \$society->id,
            'title' => 'Water supply maintenance',
            'body' => 'Water will be cut off from 2pm to 5pm tomorrow.',
            'type' => 'notice',
            'posted_by_user_id' => \$admin->id,
        ]);
        Announcement::create([
            'society_id' => \$society->id,
            'title' => 'Annual General Meeting',
            'body' => 'The AGM is scheduled for next Sunday at the clubhouse.',
            'type' => 'event',
            'pinned' => true,
            'posted_by_user_id' => \$admin->id,
        ]);

        // 9. Create Events
        Event::create([
            'society_id' => \$society->id,
            'title' => 'Holi Celebration 2026',
            'description' => 'Join us for colors and food!',
            'event_date' => now()->addDays(5),
            'location' => 'Main Ground',
        ]);
    }
}
PHP;

file_put_contents($file, $content);
echo "DatabaseSeeder updated successfully.\n";
