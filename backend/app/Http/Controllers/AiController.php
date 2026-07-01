<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AIService;
use App\Traits\ApiResponse;
use App\Models\Complaint;
use App\Models\Visitor;

class AiController extends Controller
{
    use ApiResponse;

    protected $aiService;

    public function __construct(AIService $aiService)
    {
        $this->aiService = $aiService;
    }

    public function transcribe(Request $request)
    {
        $request->validate(['audio' => 'required|file']);
        
        $result = $this->aiService->transcribe($request->file('audio'));
        
        if (!$result) {
            return $this->error('Transcription failed', 500);
        }
        
        return $this->success($result, 'Transcribed successfully');
    }

    public function parseComplaint(Request $request)
    {
        $request->validate(['transcript' => 'required|string']);
        
        $result = $this->aiService->parseComplaint($request->transcript);
        
        if (!$result) {
            return $this->error('Parsing failed', 500);
        }
        
        return $this->success($result, 'Parsed successfully');
    }

    public function parseVisitor(Request $request)
    {
        $request->validate(['transcript' => 'required|string']);
        
        $result = $this->aiService->parseVisitor($request->transcript);
        
        if (!$result) {
            return $this->error('Parsing failed', 500);
        }
        
        return $this->success($result, 'Parsed successfully');
    }

    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'conversation_id' => 'nullable|exists:ai_conversations,id'
        ]);
        
        $result = $this->aiService->chat($request->message, $request->conversation_id, $request->user());
        
        return $this->success($result, 'Chat replied successfully');
    }

    public function categorizeText(Request $request)
    {
        $request->validate(['description' => 'required|string']);
        
        $result = $this->aiService->categorizeText($request->description);
        
        if (!$result) {
            return $this->error('Categorization failed', 500);
        }
        
        return $this->success($result, 'Categorized successfully');
    }

    // High level chained endpoints

    public function createVoiceComplaint(Request $request)
    {
        $request->validate(['audio' => 'required|file']);
        
        $transcriptResult = $this->aiService->transcribe($request->file('audio'));
        if (!$transcriptResult) return $this->error('Could not hear audio clearly', 500);
        
        $parsed = $this->aiService->parseComplaint($transcriptResult['transcript']);
        
        // Fallbacks if AI fails to parse
        $category = $parsed['category'] ?? 'other';
        $priority = $parsed['priority'] ?? 'medium';
        $desc = $parsed['cleaned_description'] ?? $transcriptResult['transcript'];
        
        $complaint = Complaint::create([
            'society_id' => $request->user()->society_id,
            'raised_by_user_id' => $request->user()->id,
            'category' => $category,
            'priority' => $priority,
            'description' => $desc,
            'voice_transcript' => $transcriptResult['transcript'],
            'status' => 'pending'
        ]);

        // Send same response shape as manual endpoint
        return $this->success($complaint, 'Complaint recorded via AI', 201);
    }

    public function createVoiceVisitor(Request $request)
    {
        $request->validate(['audio' => 'required|file']);
        
        $transcriptResult = $this->aiService->transcribe($request->file('audio'));
        if (!$transcriptResult) return $this->error('Could not hear audio clearly', 500);
        
        $parsed = $this->aiService->parseVisitor($transcriptResult['transcript']);
        
        $platform = $parsed['platform'] ?? 'other';
        $flatNumber = $parsed['flat_number'] ?? null;
        $name = $parsed['visitor_name'] ?? 'Voice Entry Visitor';
        
        // Find flat ID
        $flatId = null;
        if ($flatNumber) {
            $flat = \App\Models\Flat::where('society_id', $request->user()->society_id)->where('flat_number', $flatNumber)->first();
            $flatId = $flat?->id;
        }
        
        $visitor = Visitor::create([
            'society_id' => $request->user()->society_id,
            'flat_id' => $flatId, // Might be null if AI missed it
            'visitor_name' => $name,
            'type' => $platform === 'guest' ? 'guest' : 'delivery',
            'platform' => $platform,
            'status' => 'pending',
            'created_by_user_id' => $request->user()->id,
        ]);

        return $this->success($visitor, 'Visitor logged via AI', 201);
    }
}
