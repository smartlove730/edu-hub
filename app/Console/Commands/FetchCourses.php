<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\University;
use App\Models\Course;

class FetchCourses extends Command
{
    // The name and signature of the console command.
    protected $signature = 'fetch:courses';

    // The console command description.
    protected $description = 'Fetch courses for universities using Gemini API';

    public function handle()
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            $this->error('GEMINI_API_KEY is missing in .env file');
            return;
        }

        // Get all universities that don't have courses yet (optional optimization)
        // For now, we just get all universities.
        $universities = University::all();

        $this->info("Found {$universities->count()} universities. Starting fetch process...");

        foreach ($universities as $university) {
            $this->info("Fetching courses for: {$university->name}...");

            try {
                // 1. Call Gemini API
                $courses = $this->askGeminiForCourses($apiKey, $university->name);

                if (empty($courses)) {
                    $this->warn(" - No data returned for {$university->name}");
                    continue;
                }

                // 2. Save to Database
                $count = 0;
                foreach ($courses as $courseData) {
                    // Check if exists to prevent duplicates
                    $exists = Course::where('university_id', $university->id)
                        ->where('name', $courseData['name'])
                        ->exists();

                    if (!$exists) {
                        Course::create([
                            'university_id' => $university->id,
                            'name' => $courseData['name'],
                            'duration' => $courseData['duration'] ?? null,
                        ]);
                        $count++;
                    }
                }

                $this->info(" - Added {$count} courses.");

            } catch (\Exception $e) {
                $this->error(" - Error processing {$university->name}: " . $e->getMessage());
            }
            
            // --- TEST BREAK ---
            // Remove this block when you are ready to fetch for ALL universities
            $this->warn("Stopping after one university for testing purposes (as requested).");
            break; 
            // ------------------
        }

        $this->info("Completed!");
    }

    private function askGeminiForCourses($apiKey, $uniName)
    {
        // We ask for common standard courses
        $prompt = "List 20 major courses/degrees offered by {$uniName}, India. "
            . "Return strictly a JSON array of objects. "
            . "Each object must have two keys: 'name' (e.g., 'B.Tech Computer Science', 'MBA') "
            . "and 'duration' (e.g., '4 Years', '2 Years'). "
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
// php artisan fetch:courses