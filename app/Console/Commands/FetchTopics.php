<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Syllabus;
use App\Models\Topic;

class FetchTopics extends Command
{
    protected $signature = 'fetch:topics';
    protected $description = 'Fetch detailed topics for syllabus units using Gemini API';

    public function handle()
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            $this->error('GEMINI_API_KEY is missing in .env file');
            return;
        }

        // Fetch all syllabus units
        $syllabi = Syllabus::all();

        $this->info("Found {$syllabi->count()} syllabus units. Starting fetch process...");

        foreach ($syllabi as $syllabus) {
            // Optimization: Skip if topics already exist
            if ($syllabus->topics()->exists()) {
                $this->info("Skipping '{$syllabus->title}' (already has topics).");
                continue;
            }

            $subjectName = $syllabus->subject->name;
            $this->info("Fetching topics for: '{$syllabus->title}' ({$subjectName})...");

            try {
                // 1. Call Gemini API
                $topics = $this->askGeminiForTopics($apiKey, $syllabus->title, $subjectName);

                if (empty($topics)) {
                    $this->warn(" - No data returned for {$syllabus->title}");
                    continue;
                }

                // 2. Save to Database
                $count = 0;
                foreach ($topics as $topicData) {
                    Topic::create([
                        'syllabus_id' => $syllabus->id,
                        'title' => $topicData['title'], // e.g., "Constructors and Destructors"
                        'is_ai_generated' => false // Content hasn't been generated yet
                    ]);
                    $count++;
                }

                $this->info(" - Added {$count} topics.");

                // Sleep to respect API rate limits
                sleep(2); 

            } catch (\Exception $e) {
                $this->error(" - Error processing {$syllabus->title}: " . $e->getMessage());
            }

            // ADD YOUR BREAK HERE IF NEEDED FOR TESTING
        }

        $this->info("Completed!");
    }

    private function askGeminiForTopics($apiKey, $syllabusTitle, $subjectName)
    {
        $prompt = "List the specific, granular topics that a student must study for the unit '{$syllabusTitle}' "
            . "which is part of the subject '{$subjectName}'. "
            . "Return strictly a JSON array of objects. "
            . "Each object must have only one key: 'title' (e.g., 'Definition of X', 'Types of Y', 'Key Differences'). "
            . "Do not add any markdown formatting (like ```json). Just the raw JSON string.";

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post("[https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=](https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=){$apiKey}", [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ]
        ]);

        if ($response->failed()) {
            throw new \Exception('API Request Failed: ' . $response->body());
        }

        $responseData = $response->json();
        $rawText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '';

        // Clean up markdown
        $rawText = str_replace('```json', '', $rawText);
        $rawText = str_replace('```', '', $rawText);
        $rawText = trim($rawText);

        $json = json_decode($rawText, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON returned by AI');
        }

        return $json;
    }
}
// php artisan fetch:topics