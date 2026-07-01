<?php

$dir = __DIR__ . '/database/migrations';
$files = scandir($dir);
$conversationsFile = '';
$messagesFile = '';
$logsFile = '';

foreach ($files as $file) {
    if (strpos($file, 'create_ai_conversations_table') !== false) $conversationsFile = $dir . '/' . $file;
    if (strpos($file, 'create_ai_messages_table') !== false) $messagesFile = $dir . '/' . $file;
    if (strpos($file, 'create_ai_logs_table') !== false) $logsFile = $dir . '/' . $file;
}

$conversationsContent = <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversations', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('user_id')->constrained()->cascadeOnDelete();
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_conversations');
    }
};
PHP;

$messagesContent = <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_messages', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('ai_conversation_id')->constrained()->cascadeOnDelete();
            \$table->string('role'); // 'user' or 'assistant'
            \$table->text('content');
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
    }
};
PHP;

$logsContent = <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_logs', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            \$table->string('endpoint');
            \$table->json('request_payload')->nullable();
            \$table->json('response_payload')->nullable();
            \$table->integer('latency_ms')->nullable();
            \$table->boolean('success')->default(false);
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_logs');
    }
};
PHP;

file_put_contents($conversationsFile, $conversationsContent);
file_put_contents($messagesFile, $messagesContent);
file_put_contents($logsFile, $logsContent);

echo "Migrations populated successfully.\n";
