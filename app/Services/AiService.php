<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
class AiService
{
    private string $baseUrl = 'http://localhost:1234/v1';
    public function getAdvice(string $category, string $description): array
    {
        try {
            $check = Http::timeout(3)->get($this->baseUrl . '/models');
            if (!$check->successful()) {
                return [
                    'status' => 'failed',
                    'advice' => 'ИИ недоступен (LM Studio не
отвечает).'
                ];
            }
            $response = Http::timeout(15)->post($this->baseUrl . '/chat/completions', [
                'model' => 'local-model',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Ты школьный помощник. Дай краткий безопасный совет (2-3
предложения), что проверить визуально до прихода мастера. Запрещено советовать разборку или
ремонт.'
                    ],
                    [
                        'role' => 'user',
                        'content' => "Категория: {$category}. Проблема: {$description}"
                    ]
                ],
                'temperature' => 0.3,
            ]);
            if ($response->successful()) {
                $text = $response->json('choices.0.message.content');
                return ['status' => 'received', 'advice' => $text ?: 'ИИ вернул пустой ответ.'];
            }
            return ['status' => 'failed', 'advice' => 'Ошибка генерации ответа ИИ.'];
        } catch (\Exception $e) {
            return [
                'status' => 'failed',
                'advice' => 'Не удалось подключиться к LM Studio. Проверьте, запущен ли локальный сервер.'
            ];
        }
    }
}