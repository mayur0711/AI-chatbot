import { VisionTechWidget } from './widget';

function bootstrap(): void {
    const script = document.currentScript as HTMLScriptElement | null;
    const chatbotId = script?.getAttribute('data-chatbot-id') || '';

    let apiBase = script?.getAttribute('data-api-base') || '';
    if (!apiBase && script?.src) {
        try {
            apiBase = new URL(script.src).origin;
        } catch {
            apiBase = window.location.origin;
        }
    }
    if (!apiBase) {
        apiBase = window.location.origin;
    }

    const mountWidget = (): void => {
        if (document.querySelector('[data-visiontech-widget="true"]')) {
            return;
        }
        const widget = new VisionTechWidget(chatbotId, apiBase.replace(/\/$/, ''));
        void widget.mount();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountWidget, { once: true });
    } else {
        mountWidget();
    }
}

bootstrap();
