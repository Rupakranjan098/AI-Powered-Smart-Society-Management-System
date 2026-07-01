<?php

$dir = __DIR__ . '/app/Models';

$conversationModel = <<<'PHP'
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiConversation extends Model
{
    use HasFactory;
    protected $fillable = ['user_id'];
    public function user() { return $this->belongsTo(User::class); }
    public function messages() { return $this->hasMany(AiMessage::class); }
}
PHP;

$messageModel = <<<'PHP'
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    use HasFactory;
    protected $fillable = ['ai_conversation_id', 'role', 'content'];
    public function conversation() { return $this->belongsTo(AiConversation::class, 'ai_conversation_id'); }
}
PHP;

$logModel = <<<'PHP'
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiLog extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'endpoint', 'request_payload', 'response_payload', 'latency_ms', 'success'];
    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_payload' => 'array',
        ];
    }
}
PHP;

file_put_contents($dir . '/AiConversation.php', $conversationModel);
file_put_contents($dir . '/AiMessage.php', $messageModel);
file_put_contents($dir . '/AiLog.php', $logModel);

echo "Models updated successfully.\n";
