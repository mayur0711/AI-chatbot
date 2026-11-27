<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\ChatbotSetting;
use Illuminate\Support\Facades\DB;

class ChatbotService
{
    public function __construct(
        private readonly AdminActivityLogger $logger,
    ) {}

    public function updateSettings(Chatbot $chatbot, array $attributes, ?Admin $actor = null): ChatbotSetting
    {
        return DB::transaction(function () use ($chatbot, $attributes, $actor): ChatbotSetting {
            $setting = $chatbot->setting()->updateOrCreate(
                ['chatbot_id' => $chatbot->id],
                $attributes
            );

            if ($actor) {
                $this->logger->log($actor, 'chatbot.settings_updated', Chatbot::class, $chatbot->id, [
                    'updated_keys' => array_keys($attributes),
                ]);
            }

            return $setting;
        });
    }
}
