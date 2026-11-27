export interface WidgetConfig {
    chatbot_id: string;
    name: string;
    subtitle: string;
    welcome_message: string;
    primary_color: string;
    secondary_color: string;
    position: 'bottom-right' | 'bottom-left';
    suggested_prompts: string[];
    official_contact_url?: string | null;
    privacy_notice: string;
}

export interface ChatMessage {
    id: number;
    role: 'visitor' | 'assistant';
    content: string;
    status?: 'completed' | 'failed';
    created_at?: string;
    feedback?: 'positive' | 'negative';
}

export interface StoredSession {
    chatbot_id: string;
    conversation_id: string;
    visitor_token: string;
}
