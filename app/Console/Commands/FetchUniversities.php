<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\State;
use App\Models\University;
use App\Models\Country;

class FetchUniversities extends Command
{
    // The name and signature of the console command.
    protected $signature = 'fetch:universities';

    // The console command description.
    protected $description = 'Fetch universities for Indian states using Gemini API';

    public function handle()
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            $this->error('GEMINI_API_KEY is missing in .env file');
            return;
        }

        // 1. Get India
        $country = Country::where('name', 'India')->first();
        
        if (!$country) {
            $this->error('India not found in countries table. Please run the seeder first.');
            return;
        }

        // 2. Get all states for India
        $states = $country->states;

        $this->info("Found {$states->count()} states. Starting fetch process...");

        foreach ($states as $state) {
            $this->info("Fetching universities for: {$state->name}...");

            try {
                // 3. Call Gemini API
                $universities = $this->askGeminiForUniversities($apiKey, $state->name);

                if (empty($universities)) {
                    $this->warn(" - No data returned for {$state->name}");
                    continue;
                }

                // 4. Save to Database
                $count = 0;
                foreach ($universities as $uniData) {
                    // Check if exists to prevent duplicates
                    $exists = University::where('state_id', $state->id)
                        ->where('name', $uniData['name'])
                        ->exists();

                    if (!$exists) {
                        University::create([
                            'state_id' => $state->id,
                            'name' => $uniData['name'],
                            'website_url' => $uniData['website_url'] ?? null,
                        ]);
                        $count++;
                    }
                }

                $this->info(" - Added {$count} new universities.");

                // Sleep to avoid hitting API rate limits
                sleep(2);  
            } catch (\Exception $e) {
                $this->error(" - Error processing {$state->name}: " . $e->getMessage());
            }
        }

        $this->info("Completed!");
    }

    private function askGeminiForUniversities($apiKey, $stateName)
    {
        $prompt = "List 15 major universities located in the state of {$stateName}, India. "
            . "Return strictly a JSON array of objects. "
            . "Each object must have two keys: 'name' (string) and 'website_url' (string or null). "
            . "Do not add any markdown formatting (like ```json). Just the raw JSON string.";


                $apiKey =   env('GEMINI_API_KEY');
           

            $model = config('gemini.model', 'gemma-3-27b-it');
            $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";


        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($apiUrl, [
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
        
        // Extract the text from Gemini's response structure
        $rawText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '';

        // Clean up markdown code blocks if Gemini ignores our instruction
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