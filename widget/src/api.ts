import type { ChatMessage, WidgetConfig } from './types';

interface ApiEnvelope<T> {
    ok: boolean;
    data?: T;
    error?: { code: string; message: string };
}

export class WidgetApiClient {
    constructor(private readonly apiBase: string) {}

    private async request<T>(path: string, init: RequestInit = {}, visitorToken?: string): Promise<T> {
        const headers: Record<string, string> = {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...((init.headers as Record<string, string>) || {}),
        };

        if (visitorToken) {
            headers['X-Visitor-Token'] = visitorToken;
        }

        const res = await fetch(`${this.apiBase}${path}`, {
            ...init,
            headers,
        });

        const json = (await res.json()) as ApiEnvelope<T>;
        if (!res.ok || !json.ok || json.data === undefined) {
            const err = new Error(json.error?.message || `Request failed (${res.status})`) as Error & {
                status?: number;
                code?: string;
            };
            err.status = res.status;
            err.code = json.error?.code;
            throw err;
        }

        return json.data;
    }

    fetchConfig(chatbotId: string): Promise<WidgetConfig> {
        const q = chatbotId ? `?chatbot_id=${encodeURIComponent(chatbotId)}` : '';
        return this.request<WidgetConfig>(`/api/v1/widget/config${q}`);
    }

    startSession(
        chatbotId: string,
        pageUrl: string,
        existingToken?: string,
    ): Promise<{ conversation_id: string; visitor_token: string | null; welcome_message?: string }> {
        return this.request('/api/v1/chat/start', {
            method: 'POST',
            body: JSON.stringify({
                chatbot_id: chatbotId,
                page_url: pageUrl,
                ...(existingToken ? { visitor_token: existingToken } : {}),
            }),
        });
    }

    fetchHistory(
        conversationId: string,
        visitorToken: string,
    ): Promise<{ conversation_id: string; status: string; messages: ChatMessage[] }> {
        return this.request(
            `/api/v1/chat/history?conversation_id=${encodeURIComponent(conversationId)}`,
            { method: 'GET' },
            visitorToken,
        );
    }

    sendMessage(
        conversationId: string,
        message: string,
        clientMessageId: string,
        visitorToken: string,
    ): Promise<{ visitor_message: ChatMessage; assistant_message: ChatMessage }> {
        return this.request(
            '/api/v1/chat/message',
            {
                method: 'POST',
                body: JSON.stringify({
                    conversation_id: conversationId,
                    message,
                    client_message_id: clientMessageId,
                }),
            },
            visitorToken,
        );
    }

    sendFeedback(
        conversationId: string,
        messageId: number,
        rating: 'positive' | 'negative',
        visitorToken: string,
    ): Promise<{ feedback_id: number; rating: string }> {
        return this.request(
            '/api/v1/chat/feedback',
            {
                method: 'POST',
                body: JSON.stringify({
                    conversation_id: conversationId,
                    message_id: messageId,
                    rating,
                }),
            },
            visitorToken,
        );
    }

    submitLead(
        payload: {
            conversation_id?: string;
            name: string;
            email: string;
            phone?: string;
            business_name?: string;
            website_url?: string;
            interested_service: string;
            requirements: string;
            budget_range?: string;
            expected_timeline?: string;
            consent_accepted: boolean;
            consent_text: string;
        },
        visitorToken: string,
    ): Promise<{ lead_id: number; status: string; contact_url?: string | null; message: string }> {
        return this.request(
            '/api/v1/chat/lead',
            {
                method: 'POST',
                body: JSON.stringify(payload),
            },
            visitorToken,
        );
    }
}
