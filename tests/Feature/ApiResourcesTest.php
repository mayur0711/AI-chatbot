<?php

namespace Tests\Feature;

use App\Http\Resources\ApiResponse;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\LeadResource;
use App\Http\Resources\MessageResource;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ApiResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_response_success(): void
    {
        $response = ApiResponse::success(['key' => 'value'], 'Test success');
        $this->assertEquals(200, $response->getStatusCode());
        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertEquals('Test success', $data['message']);
        $this->assertEquals(['key' => 'value'], $data['data']);
    }

    public function test_api_response_error(): void
    {
        $response = ApiResponse::error('Something went wrong', 422, ['field' => 'Invalid']);
        $this->assertEquals(422, $response->getStatusCode());
        $data = $response->json();
        $this->assertFalse($data['success']);
        $this->assertEquals('Something went wrong', $data['message']);
        $this->assertEquals(['field' => 'Invalid'], $data['errors']);
    }

    public function test_api_response_paginated(): void
    {
        $chatbot = Chatbot::factory()->create();
        $items = Conversation::factory()->count(3)->create(['chatbot_id' => $chatbot->id]);
        $paginator = new LengthAwarePaginator($items, 3, 2, 1, ['path' => '/test']);

        $response = ApiResponse::paginated($paginator, 'Paginated data');
        $this->assertEquals(200, $response->getStatusCode());
        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertCount(3, $data['data']);
        $this->assertArrayHasKey('meta', $data);
        $this->assertArrayHasKey('links', $data);
    }

    public function test_conversation_resource(): void
    {
        $chatbot = Chatbot::factory()->create();
        $visitor = Visitor::factory()->create(['chatbot_id' => $chatbot->id]);
        $conversation = Conversation::factory()->create([
            'chatbot_id' => $chatbot->id,
            'visitor_id' => $visitor->id,
        ]);

        $resource = new ConversationResource($conversation);
        $array = $resource->resolve();

        $this->assertEquals($conversation->public_id, $array['id']);
        $this->assertEquals($chatbot->public_id, $array['chatbot_id']);
        $this->assertArrayHasKey('visitor_id', $array);
        $this->assertArrayHasKey('status', $array);
        $this->assertArrayHasKey('started_at', $array);
    }

    public function test_lead_resource(): void
    {
        $chatbot = Chatbot::factory()->create();
        $lead = Lead::factory()->create(['chatbot_id' => $chatbot->id]);

        $resource = new LeadResource($lead);
        $array = $resource->resolve();

        $this->assertEquals($lead->id, $array['id']);
        $this->assertEquals($lead->email, $array['email']);
        $this->assertEquals($lead->status, $array['status']);
        $this->assertArrayHasKey('created_at', $array);
    }

    public function test_message_resource(): void
    {
        $chatbot = Chatbot::factory()->create();
        $visitor = Visitor::factory()->create(['chatbot_id' => $chatbot->id]);
        $conversation = Conversation::factory()->create(['chatbot_id' => $chatbot->id, 'visitor_id' => $visitor->id]);
        $message = Message::factory()->create(['conversation_id' => $conversation->id, 'role' => 'user']);

        $resource = new MessageResource($message);
        $array = $resource->resolve();

        $this->assertEquals($message->id, $array['id']);
        $this->assertEquals($message->role, $array['role']);
        $this->assertEquals($message->content, $array['content']);
        $this->assertArrayHasKey('created_at', $array);
    }
}