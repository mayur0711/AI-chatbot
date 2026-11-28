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

    fetchConfig(chatbotId: string, pagePath?: string): Promise<WidgetConfig> {
        const params = new URLSearchParams();
        if (chatbotId) {
            params.set('chatbot_id', chatbotId);
        }
        if (pagePath) {
            params.set('page_path', pagePath);
        }
        const qs = params.toString();
        return this.request<WidgetConfig>(`/api/v1/widget/config${qs ? `?${qs}` : ''}`);
    }

    trackEvent(
        chatbotId: string,
        eventType: 'widget_opened' | 'teaser_clicked' | 'prompt_clicked' | 'first_message' | 'lead_form_opened' | 'lead_submitted',
        pagePath: string,
        sessionKey: string,
    ): void {
        try {
            void fetch(`${this.apiBase}/api/v1/widget/events`, {
                method: 'POST',
                keepalive: true,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    chatbot_id: chatbotId,
                    event_type: eventType,
                    page_path: pagePath,
                    session_key: sessionKey,
                }),
            }).catch(() => undefined);
        } catch {
            // non-blocking analytics
        }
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

    async sendMessageStream(
        conversationId: string,
        message: string,
        clientMessageId: string,
        visitorToken: string,
        callbacks: {
            onStart?: (visitorMessage: ChatMessage) => void;
            onDelta?: (delta: string) => void;
            onDone?: (result: { visitor_message: ChatMessage; assistant_message: ChatMessage }) => void;
        },
    ): Promise<{ visitor_message: ChatMessage; assistant_message: ChatMessage }> {
        const res = await fetch(`${this.apiBase}/api/v1/chat/message/stream`, {
            method: 'POST',
            headers: {
                Accept: 'text/event-stream, application/json',
                'Content-Type': 'application/json',
                'X-Visitor-Token': visitorToken,
            },
            body: JSON.stringify({
                conversation_id: conversationId,
                message,
                client_message_id: clientMessageId,
            }),
        });

        const contentType = res.headers.get('content-type') || '';
        if (!res.ok || !res.body || !contentType.includes('text/event-stream')) {
            let errMessage = `Request failed (${res.status})`;
            let errCode: string | undefined;
            try {
                const json = (await res.json()) as ApiEnvelope<unknown>;
                errMessage = json.error?.message || errMessage;
                errCode = json.error?.code;
            } catch {
                // ignore JSON parse failure
            }
            const err = new Error(errMessage) as Error & { status?: number; code?: string };
            err.status = res.status;
            err.code = errCode;
            throw err;
        }

        const reader = res.body.getReader();
        const decoder = new TextDecoder();
        let buffer = '';
        let finalResult: { visitor_message: ChatMessage; assistant_message: ChatMessage } | null = null;

        const dispatchEvent = (rawEvent: string): void => {
            let eventName = 'message';
            const dataLines: string[] = [];
            for (const line of rawEvent.split('\n')) {
                if (line.startsWith('event:')) {
                    eventName = line.slice(6).trim();
                } else if (line.startsWith('data:')) {
                    dataLines.push(line.slice(5).trim());
                }
            }
            const dataStr = dataLines.join('\n');
            if (!dataStr) {
                return;
            }
            const parsed = JSON.parse(dataStr) as {
                delta?: string;
                visitor_message?: ChatMessage;
                assistant_message?: ChatMessage;
            };
            if (eventName === 'start' && parsed.visitor_message) {
                callbacks.onStart?.(parsed.visitor_message);
            } else if (eventName === 'delta' && typeof parsed.delta === 'string') {
                callbacks.onDelta?.(parsed.delta);
            } else if (eventName === 'done' && parsed.visitor_message && parsed.assistant_message) {
                finalResult = {
                    visitor_message: parsed.visitor_message,
                    assistant_message: parsed.assistant_message,
                };
                callbacks.onDone?.(finalResult);
            }
        };

        while (true) {
            const { value, done } = await reader.read();
            if (done) {
                break;
            }
            buffer += decoder.decode(value, { stream: true }).replace(/\r\n/g, '\n');

            let boundary = buffer.indexOf('\n\n');
            while (boundary !== -1) {
                const rawEvent = buffer.slice(0, boundary);
                buffer = buffer.slice(boundary + 2);
                if (rawEvent.trim()) {
                    dispatchEvent(rawEvent);
                }
                boundary = buffer.indexOf('\n\n');
            }
        }

        if (buffer.trim()) {
            dispatchEvent(buffer.trim());
        }

        if (!finalResult) {
            throw new Error('Stream ended before completion.');
        }

        return finalResult;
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
