<?php

$dir = __DIR__ . '/database/migrations';
$files = glob($dir . '/*.php');

$schemas = [
    'create_societies_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('societies', function (Blueprint \$table) {
            \$table->id();
            \$table->string('name');
            \$table->text('address');
            \$table->integer('total_flats')->default(0);
            \$table->string('plan_type')->default('basic'); // basic, standard, enterprise
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('societies');
    }
};
PHP,

    'create_users_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('society_id')->nullable()->constrained('societies')->nullOnDelete();
            \$table->string('name');
            \$table->string('email')->unique();
            \$table->string('mobile')->unique()->nullable();
            \$table->timestamp('email_verified_at')->nullable();
            \$table->string('password');
            \$table->string('role'); // resident, admin, security, worker
            \$table->string('flat_number')->nullable();
            \$table->string('avatar_url')->nullable();
            \$table->string('fcm_token')->nullable();
            \$table->boolean('is_verified')->default(false); // requires admin approval
            \$table->rememberToken();
            \$table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint \$table) {
            \$table->string('email')->primary();
            \$table->string('token');
            \$table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint \$table) {
            \$table->string('id')->primary();
            \$table->foreignId('user_id')->nullable()->index();
            \$table->string('ip_address', 45)->nullable();
            \$table->text('user_agent')->nullable();
            \$table->longText('payload');
            \$table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
PHP,

    'create_flats_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flats', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('society_id')->constrained('societies')->cascadeOnDelete();
            \$table->string('block')->nullable();
            \$table->string('flat_number');
            \$table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            \$table->boolean('is_occupied')->default(false);
            \$table->timestamps();
            
            \$table->unique(['society_id', 'block', 'flat_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flats');
    }
};
PHP,

    'create_complaints_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('society_id')->constrained('societies')->cascadeOnDelete();
            \$table->foreignId('raised_by_user_id')->constrained('users')->cascadeOnDelete();
            \$table->string('category');
            \$table->string('priority');
            \$table->text('description');
            \$table->text('voice_transcript')->nullable();
            \$table->string('status')->default('pending')->index();
            \$table->foreignId('assigned_worker_id')->nullable()->constrained('users')->nullOnDelete();
            \$table->string('before_photo_url')->nullable();
            \$table->string('after_photo_url')->nullable();
            \$table->unsignedTinyInteger('rating')->nullable();
            \$table->text('feedback')->nullable();
            \$table->timestamp('completed_at')->nullable();
            \$table->timestamps();
            \$table->softDeletes();
            
            \$table->index(['society_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
PHP,

    'create_complaint_status_logs_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_status_logs', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            \$table->string('status');
            \$table->foreignId('changed_by_user_id')->constrained('users')->cascadeOnDelete();
            \$table->text('note')->nullable();
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_status_logs');
    }
};
PHP,

    'create_visitors_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('society_id')->constrained('societies')->cascadeOnDelete();
            \$table->foreignId('flat_id')->constrained('flats')->cascadeOnDelete();
            \$table->string('visitor_name');
            \$table->string('visitor_mobile')->nullable();
            \$table->string('vehicle_number')->nullable();
            \$table->string('type');
            \$table->string('platform')->nullable();
            \$table->string('status')->index(); // pending, approved, rejected, entered, exited
            \$table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            \$table->timestamp('entry_time')->nullable();
            \$table->timestamp('exit_time')->nullable();
            \$table->string('qr_code_token')->unique()->nullable();
            \$table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            \$table->timestamps();
            
            \$table->index(['society_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
PHP,

    'create_guest_passes_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_passes', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('flat_id')->constrained('flats')->cascadeOnDelete();
            \$table->string('guest_name');
            \$table->string('guest_mobile');
            \$table->string('vehicle_number')->nullable();
            \$table->date('valid_date');
            \$table->string('qr_code_token')->unique();
            \$table->string('status')->default('pending'); // pending, used, expired
            \$table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_passes');
    }
};
PHP,

    'create_announcements_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('society_id')->constrained('societies')->cascadeOnDelete();
            \$table->string('title');
            \$table->text('body');
            \$table->string('type');
            \$table->boolean('pinned')->default(false);
            \$table->foreignId('posted_by_user_id')->constrained('users')->cascadeOnDelete();
            \$table->timestamps();
            \$table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
PHP,

    'create_events_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('society_id')->constrained('societies')->cascadeOnDelete();
            \$table->string('title');
            \$table->text('description')->nullable();
            \$table->dateTime('event_date');
            \$table->string('location')->nullable();
            \$table->timestamps();
            \$table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
PHP,

    'create_event_registrations_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_registrations', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            \$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            \$table->boolean('checked_in')->default(false);
            \$table->string('qr_code_token')->unique()->nullable();
            \$table->timestamps();
            
            \$table->unique(['event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
    }
};
PHP,

    'create_payments_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('society_id')->constrained('societies')->cascadeOnDelete();
            \$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            \$table->string('type');
            \$table->decimal('amount', 10, 2);
            \$table->date('due_date');
            \$table->string('status')->default('pending');
            \$table->string('razorpay_order_id')->nullable();
            \$table->string('razorpay_payment_id')->nullable();
            \$table->timestamp('paid_at')->nullable();
            \$table->timestamps();
            
            \$table->index(['society_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
PHP,

    'create_sos_alerts_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sos_alerts', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('society_id')->constrained('societies')->cascadeOnDelete();
            \$table->foreignId('raised_by_user_id')->constrained('users')->cascadeOnDelete();
            \$table->string('type');
            \$table->string('status')->default('active'); // active, resolved
            \$table->text('location_note')->nullable();
            \$table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            \$table->timestamp('resolved_at')->nullable();
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sos_alerts');
    }
};
PHP,

    'create_worker_tasks_table' => <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_tasks', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('worker_id')->constrained('users')->cascadeOnDelete();
            \$table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            \$table->string('status');
            \$table->timestamp('started_at')->nullable();
            \$table->timestamp('completed_at')->nullable();
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_tasks');
    }
};
PHP,
];

foreach ($files as $file) {
    $basename = basename($file);
    foreach ($schemas as $key => $content) {
        if (str_contains($basename, $key)) {
            file_put_contents($file, $content);
            echo "Updated $basename\n";
            break;
        }
    }
}
