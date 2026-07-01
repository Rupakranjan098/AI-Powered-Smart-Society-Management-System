<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\AiLog;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Complaint;
use App\Models\Visitor;
use App\Models\Announcement;
use Illuminate\Http\UploadedFile;

class AIService
{
    protected $apiKey;
    protected $model;

    public function __construct()
    {
        $this->apiKey = env('GEMINI_API_KEY');
        $this->model = env('GEMINI_MODEL', 'gemini-1.5-flash');
    }

    /**
     * Transcribe audio file to text using Gemini 1.5 Flash
     */
    public function transcribe(UploadedFile $audioFile): ?array
    {
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";
        $startTime = microtime(true);

        try {
            // Get mime type, fallback to audio/m4a
            $mimeType = $audioFile->getMimeType() ?: 'audio/m4a';
            $base64Data = base64_encode(file_get_contents($audioFile->getRealPath()));

            $payload = [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            [
                                'inline_data' => [
                                    'mime_type' => $mimeType,
                                    'data' => $base64Data
                                ]
                            ],
                            [
                                'text' => 'Transcribe the following audio exactly as spoken. Output ONLY the transcription text, nothing else.'
                            ]
                        ]
                    ]
                ]
            ];

            $response = Http::timeout(30)
                ->retry(2, 100)
                ->post($endpoint, $payload);

            $latency = (int) ((microtime(true) - $startTime) * 1000);
            $success = $response->successful();

            $this->logAiCall('transcribe_gemini', ['file' => $audioFile->getClientOriginalName()], $response->json(), $latency, $success);

            if ($success) {
                // Gemini response structure
                $text = $response->json('candidates.0.content.parts.0.text');
                return ['transcript' => trim($text), 'confidence' => 0.95];
            }
        } catch (\Exception $e) {
            Log::error('Gemini transcription failed', ['error' => $e->getMessage()]);
        }
        return null;
    }

    /**
     * Parse complaint transcript to structured JSON
     */
    public function parseComplaint(string $transcript): ?array
    {
        $systemPrompt = <<<PROMPT
You are an AI assistant for a residential society management system.
Extract structured information from the resident's complaint.

Categories allowed: plumbing, electrical, housekeeping, lift, water, parking, security, gardening, other.
Priorities allowed: critical, high, medium, low. (Rules: water leakage, gas smell, fire, electrical sparking, lift stuck = critical/high. Cosmetic = low/medium).
Suggested worker types: plumber, electrician, housekeeping_staff, lift_technician, security_staff, gardener, general_maintenance.

Respond strictly in JSON format matching this schema:
{
  "category": "enum",
  "priority": "enum",
  "suggested_worker_type": "enum",
  "cleaned_description": "string (clear one sentence rewrite)",
  "confidence": "float (0.0 to 1.0)"
}

Examples:
Input: "There is water leakage in my bathroom"
Output: {"category":"plumbing", "priority":"high", "suggested_worker_type":"plumber", "cleaned_description":"Water leakage in bathroom.", "confidence":0.99}

Input: "The fan in my bedroom stopped working"
Output: {"category":"electrical", "priority":"medium", "suggested_worker_type":"electrician", "cleaned_description":"Bedroom fan stopped working.", "confidence":0.98}
PROMPT;

        return $this->callChatCompletion($systemPrompt, $transcript, 'parseComplaint');
    }

    /**
     * Parse security visitor voice transcript
     */
    public function parseVisitor(string $transcript): ?array
    {
        $systemPrompt = <<<PROMPT
You are an AI assistant for a residential society security gate.
Extract structured information from the guard's voice input.

Platforms allowed: blinkit, swiggy, zomato, amazon, flipkart, courier, milk, laundry, maid, guest, other.

Respond strictly in JSON format matching this schema:
{
  "platform": "enum",
  "flat_number": "string (e.g. B-402, C-501)",
  "visitor_name": "string or null"
}

Examples:
Input: "Blinkit delivery for Flat B-402"
Output: {"platform":"blinkit", "flat_number":"B-402", "visitor_name":null}

Input: "Guest Rahul for Flat C-501"
Output: {"platform":"guest", "flat_number":"C-501", "visitor_name":"Rahul"}
PROMPT;

        return $this->callChatCompletion($systemPrompt, $transcript, 'parseVisitor');
    }

    /**
     * Categorize typed text complaint
     */
    public function categorizeText(string $description): ?array
    {
        return $this->parseComplaint($description);
    }

    /**
     * Chat bot using real society data
     */
    public function chat(string $message, ?int $conversationId, ?object $user): array
    {
        $context = "Society AI Assistant Context:\n";
        if ($user && $user->role === 'resident') {
            $pendingComplaints = Complaint::where('raised_by_user_id', $user->id)->pending()->count();
            $inProgressComplaints = Complaint::where('raised_by_user_id', $user->id)->where('status', 'in_progress')->get();
            $pendingVisitors = Visitor::where('flat_id', $user->flat?->id)->awaitingApproval()->get();
            $announcements = Announcement::latest()->take(3)->get();
            
            $context .= "- Pending complaints: {$pendingComplaints}\n";
            if ($inProgressComplaints->count() > 0) {
                $context .= "- In-progress complaints: " . $inProgressComplaints->pluck('category')->implode(', ') . "\n";
            }
            if ($pendingVisitors->count() > 0) {
                $context .= "- Visitors at gate: " . $pendingVisitors->pluck('platform')->implode(', ') . "\n";
            }
            if ($announcements->count() > 0) {
                $context .= "- Recent Announcements:\n";
                foreach ($announcements as $a) {
                    $context .= "  * {$a->title} ({$a->type}): {$a->body}\n";
                }
            }
            $context .= "- Maintenance Due: ₹1200\n";
        }
        
        $systemPrompt = "You are a helpful AI assistant for a residential society. Use the provided context to answer questions. Be concise (2-3 sentences max). If information is not in the context, say 'I don't have that information, please contact the admin'.\n\n" . $context;

        if (!$conversationId) {
            $conversation = AiConversation::create(['user_id' => $user?->id]);
            $conversationId = $conversation->id;
        } else {
            $conversation = AiConversation::findOrFail($conversationId);
        }

        // Fetch history and map to Gemini structure
        $history = AiMessage::where('ai_conversation_id', $conversationId)->orderBy('id', 'asc')->get()->map(function($msg) {
            return [
                'role' => $msg->role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $msg->content]]
            ];
        })->toArray();

        $contents = array_merge($history, [
            [
                'role' => 'user',
                'parts' => [['text' => $message]]
            ]
        ]);

        AiMessage::create([
            'ai_conversation_id' => $conversationId,
            'role' => 'user',
            'content' => $message
        ]);

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";
        $startTime = microtime(true);
        $reply = 'I am currently unable to process your request.';

        try {
            $payload = [
                'system_instruction' => [
                    'parts' => [['text' => $systemPrompt]]
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.3
                ]
            ];

            $response = Http::timeout(15)->post($endpoint, $payload);

            $latency = (int) ((microtime(true) - $startTime) * 1000);
            $success = $response->successful();

            $this->logAiCall('chat_gemini', $payload, $response->json(), $latency, $success);

            if ($success) {
                $reply = $response->json('candidates.0.content.parts.0.text');
                AiMessage::create([
                    'ai_conversation_id' => $conversationId,
                    'role' => 'assistant',
                    'content' => $reply
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Gemini Chatbot API failed', ['error' => $e->getMessage()]);
        }

        return [
            'reply' => $reply,
            'conversation_id' => $conversationId
        ];
    }

    private function callChatCompletion(string $systemPrompt, string $userMessage, string $actionName): ?array
    {
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";
        $startTime = microtime(true);

        try {
            $payload = [
                'system_instruction' => [
                    'parts' => [['text' => $systemPrompt]]
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $userMessage]]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'response_mime_type' => 'application/json'
                ]
            ];

            $response = Http::timeout(15)
                ->retry(2, 100)
                ->post($endpoint, $payload);

            $latency = (int) ((microtime(true) - $startTime) * 1000);
            $success = $response->successful();

            $this->logAiCall($actionName, $payload, $response->json(), $latency, $success);

            if ($success) {
                $content = $response->json('candidates.0.content.parts.0.text');
                return json_decode($content, true);
            }
        } catch (\Exception $e) {
            Log::error("Gemini {$actionName} failed", ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function logAiCall(string $endpoint, array $request, ?array $response, int $latency, bool $success): void
    {
        try {
            AiLog::create([
                'user_id' => auth()->id(),
                'endpoint' => $endpoint,
                'request_payload' => $request,
                'response_payload' => $response,
                'latency_ms' => $latency,
                'success' => $success
            ]);
        } catch (\Exception $e) {
            // Ignore logging errors
        }
    }
}
