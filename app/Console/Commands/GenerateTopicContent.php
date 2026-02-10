<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Topic;

class GenerateTopicContent extends Command
{
    protected $signature = 'content:generate';
    protected $description = 'Generate detailed educational content for topics using Gemini API';

    public function handle()
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            $this->error('GEMINI_API_KEY is missing in .env file');
            return;
        }

        // Fetch topics that don't have content yet
        // You can limit this to 5 or 10 at a time to manage API usage
        $topics = Topic::whereNull('content')->orWhere('content', '')->get();

        $this->info("Found {$topics->count()} pending topics. Starting generation...");

        foreach ($topics as $topic) {
            // Get context for better AI generation
            $syllabus = $topic->syllabus;
            $subject = $syllabus->subject;
            $course = $subject->course;

            $this->info("Generating content for: '{$topic->title}'...");

            try {
                // 1. Construct a Dynamic Prompt
                $prompt = $this->constructPrompt($topic->title, $syllabus->title, $subject->name, $course->name);

                // 2. Call Gemini API
                $content = $this->askGeminiForContent($apiKey, $prompt);

                if (empty($content)) {
                    $this->warn(" - No content returned for {$topic->title}");
                    continue;
                }

                // 3. Save to Database
                $topic->update([
                    'content' => $content,
                    'ai_prompt_used' => $prompt, // Saving the prompt as requested
                    'is_ai_generated' => true,
                ]);

                $this->info(" - Content saved successfully.");

                // Sleep to respect API rate limits
                sleep(2); 

            } catch (\Exception $e) {
                $this->error(" - Error processing {$topic->title}: " . $e->getMessage());
            }

            // ADD YOUR BREAK HERE IF NEEDED FOR TESTING
        }

        $this->info("Completed!");
    }

    private function constructPrompt($topic, $unit, $subject, $course)
    {
        return "Act as an expert university professor. Write a detailed, easy-to-understand study guide for the topic: '{$topic}'. "
            . "Context: This topic is part of the unit '{$unit}' in the subject '{$subject}' for the course '{$course}'. "
            . "Requirements: "
            . "1. Explain the concept simply so a student can prepare for an exam. "
            . "2. Include real-world examples where applicable. "
            . "3. Use HTML formatting tags (like <h3> for headings, <p> for paragraphs, <ul>/<li> for lists, <strong> for key terms). "
            . "4. Do NOT include <html>, <head>, or <body> tags. Just the body content. "
            . "5. End with a small 'Key Takeaways' section.";
    }

    private function askGeminiForContent($apiKey, $prompt)
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}", [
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
        $text = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '';

        // Clean up markdown code blocks if Gemini wraps HTML in them
        $text = str_replace('```html', '', $text);
        $text = str_replace('```', '', $text);
        
        return trim($text);
    }
}
// php artisan content:generate