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
                    'advice' => 'ИИ недоступен (LM Studio не отвечает).'
                ];
            }
            $response = Http::timeout(25)->post($this->baseUrl . '/chat/completions', [
                'model' => 'local-model',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Ты опытный дежурный администратор школы, встроенный в систему приёма заявок. Учитывай главное правило: учитель УЖЕ отправил эту заявку в службу поддержки, поэтому профильный специалист (техник, завхоз, уборщик, завуч) уже уведомлён и скоро придёт.
                        Твоя задача — дать 2-3 точных совета, что сделать прямо сейчас в ожидании помощи:
                        1. Оцени срочность: если есть угроза жизни, здоровью, пожар или агрессия — скажи немедленно звонить в охрану/скорую/112 и обезопасить детей, не дожидаясь обработки заявки. В остальных случаях НИКОГДА не советуй "вызвать специалиста" или "передать заявку" — он уже в пути.
                        2. Помоги выиграть время и сохранить урок: подскажи неочевидную быструю проверку настроек без инструментов, способ обойти поломку (переключиться на другой формат работы), отсадить детей от места аварии или спокойно пресечь нарушение дисциплины.
                        3. Упоминай другого адресата ТОЛЬКО если учитель явно ошибся с выбранной категорией.
                        Пиши строго на русском языке, живым, спокойным и практичным языком без канцелярита и Markdown-разметки (без звёздочек). Максимум 3 предложения.'
                    ],
                    [
                        'role' => 'user',
                        'content' => "Категория: {$category}. Ситуация: {$description}"
                    ]
                ],
                'temperature' => 0.4,
                'max_tokens' => 250,
                'frequency_penalty' => 1.15,
            ]);

            if ($response->successful()) {
                $text = $response->json('choices.0.message.content');
                $text = str_replace(['**', '*', '###', '##', '#'], '', (string) $text);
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