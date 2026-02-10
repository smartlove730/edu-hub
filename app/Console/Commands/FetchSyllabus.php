<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Subject;
use App\Models\Syllabus;

class FetchSyllabus extends Command
{
    protected $signature = 'fetch:syllabus';
    protected $description = 'Fetch syllabus units for subjects using Gemini API';

    public function handle()
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            $this->error('GEMINI_API_KEY is missing in .env file');
            return;
        }

        // Fetch all subjects. 
        $subjects = Subject::all();

        $this->info("Found {$subjects->count()} subjects. Starting fetch process...");

        foreach ($subjects as $subject) {
            // Optimization: Skip if syllabus already exists
            if ($subject->syllabi()->exists()) {
                $this->info("Skipping {$subject->name} (already has syllabus).");
                continue;
            }

            $courseName = $subject->course->name;
            $this->info("Fetching syllabus for: {$subject->name} ({$courseName})...");

            try {
                // 1. Call Gemini API
                $units = $this->askGeminiForSyllabus($apiKey, $subject->name, $courseName);

                if (empty($units)) {
                    $this->warn(" - No data returned for {$subject->name}");
                    continue;
                }

                // 2. Save to Database
                $count = 0;
                foreach ($units as $unitData) {
                    Syllabus::create([
                        'subject_id' => $subject->id,
                        'title' => $unitData['title'], // e.g., "Unit 1: Introduction to OOP"
                        'description' => $unitData['description'] ?? null,
                    ]);
                    $count++;
                }

                $this->info(" - Added {$count} syllabus units.");

                // Sleep to respect API rate limits
                sleep(2); 

            } catch (\Exception $e) {
                $this->error(" - Error processing {$subject->name}: " . $e->getMessage());
            }

            // ADD YOUR BREAK HERE IF NEEDED FOR TESTING
        }

        $this->info("Completed!");
    }

    private function askGeminiForSyllabus($apiKey, $subjectName, $courseName)
    {
        $prompt = "Create a standard syllabus breakdown (list of units/modules) for the subject '{$subjectName}' "
            . "which is part of the course '{$courseName}'. "
            . "Return strictly a JSON array of objects. "
            . "Each object must have two keys: 'title' (e.g., 'Unit 1: Basics', 'Module 2: Advanced Concepts') "
            . "and 'description' (a short 1-sentence summary of what topics it covers). "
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

// php artisan fetch:syllabus