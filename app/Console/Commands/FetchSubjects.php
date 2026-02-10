<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Course;
use App\Models\Subject;

class FetchSubjects extends Command
{
    protected $signature = 'fetch:subjects';
    protected $description = 'Fetch subjects for courses using Gemini API';

    public function handle()
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            $this->error('GEMINI_API_KEY is missing in .env file');
            return;
        }

        // Fetch all courses. You might want to filter this if the list is huge.
        $courses = Course::all();

        $this->info("Found {$courses->count()} courses. Starting fetch process...");

        foreach ($courses as $course) {
            // Optimization: Skip if subjects already exist
            if ($course->subjects()->exists()) {
                $this->info("Skipping {$course->name} (already has subjects).");
                continue;
            }

            $universityName = $course->university->name;
            $this->info("Fetching subjects for: {$course->name} ({$universityName})...");

            try {
                // 1. Call Gemini API
                $subjects = $this->askGeminiForSubjects($apiKey, $course->name, $universityName);

                if (empty($subjects)) {
                    $this->warn(" - No data returned for {$course->name}");
                    continue;
                }

                // 2. Save to Database
                $count = 0;
                foreach ($subjects as $subjectData) {
                    Subject::create([
                        'course_id' => $course->id,
                        'name' => $subjectData['name'],
                        'semester' => $subjectData['semester'] ?? 'General',
                    ]);
                    $count++;
                }

                $this->info(" - Added {$count} subjects.");
                
                // Sleep to respect API rate limits
                sleep(2); 

            } catch (\Exception $e) {
                $this->error(" - Error processing {$course->name}: " . $e->getMessage());
            }

            // ADD YOUR BREAK HERE IF NEEDED FOR TESTING
        }

        $this->info("Completed!");
    }

    private function askGeminiForSubjects($apiKey, $courseName, $uniName)
    {
        $prompt = "List the major subjects or papers taught in the course '{$courseName}' at '{$uniName}', India. "
            . "Return strictly a JSON array of objects. "
            . "Each object must have two keys: 'name' (e.g., 'Data Structures', 'Financial Accounting') "
            . "and 'semester' (e.g., 'Semester 1', 'Year 2'). "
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
// php artisan fetch:subjects