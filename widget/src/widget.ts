import { WidgetApiClient } from './api';
import { buildStyles } from './styles';
import type { ChatMessage, StoredSession, WidgetConfig } from './types';

export class VisionTechWidget {
    private readonly api: WidgetApiClient;
    private readonly storageKey: string;
    private config: WidgetConfig | null = null;
    private session: StoredSession | null = null;
    private messages: ChatMessage[] = [];
    private isOpen = false;
    private isLoading = false;
    private lastFailedText: string | null = null;
    private readonly analyticsKey: string;
    private trackedOpen = false;
    private trackedFirstMessage = false;

    private shadow!: ShadowRoot;
    private panelEl!: HTMLElement;
    private launcherEl!: HTMLButtonElement;
    private teaserEl: HTMLElement | null = null;
    private proactiveTimer: number | null = null;
    private scrollListener: (() => void) | null = null;
    private messagesEl!: HTMLElement;
    private leadFormEl!: HTMLFormElement;
    private leadBarEl!: HTMLElement;
    private composerWrapEl!: HTMLElement;
    private errorEl!: HTMLElement;
    private inputEl!: HTMLTextAreaElement;
    private sendBtn!: HTMLButtonElement;

    constructor(
        private readonly chatbotId: string,
        apiBase: string,
    ) {
        this.api = new WidgetApiClient(apiBase);
        this.storageKey = `vt_chat_session_${chatbotId || 'default'}`;
        this.analyticsKey = `vt_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 8)}`;
    }

    async mount(): Promise<void> {
        try {
            this.config = await this.api.fetchConfig(this.chatbotId, window.location.pathname);
        } catch {
            return;
        }

        const host = document.createElement('div');
        host.setAttribute('data-visiontech-widget', 'true');
        this.shadow = host.attachShadow({ mode: 'open' });

        const style = document.createElement('style');
        style.textContent = buildStyles(
            this.config.primary_color || '#16232A',
            this.config.secondary_color || '#FF5B04',
            this.config.position || 'bottom-right',
        );
        this.shadow.appendChild(style);

        const root = document.createElement('div');
        root.className = 'vt-root';

        this.panelEl = this.createPanel();
        this.launcherEl = this.createLauncher();
        root.appendChild(this.panelEl);
        this.teaserEl = this.createTeaser();
        if (this.teaserEl) {
            root.appendChild(this.teaserEl);
        }
        root.appendChild(this.launcherEl);
        this.shadow.appendChild(root);

        document.body.appendChild(host);
        this.loadStoredSession();
        this.renderMessages();
        this.setupProactiveTrigger();
    }

    private createTeaser(): HTMLElement | null {
        const pg = this.config?.proactive_greeting;
        if (!pg?.enabled || !pg.message) {
            return null;
        }

        const teaser = document.createElement('div');
        teaser.className = 'vt-teaser';
        teaser.hidden = true;
        teaser.setAttribute('role', 'status');

        const msgBtn = document.createElement('button');
        msgBtn.type = 'button';
        msgBtn.className = 'vt-teaser-btn';
        msgBtn.textContent = pg.message;
        msgBtn.addEventListener('click', () => {
            this.track('teaser_clicked');
            this.dismissTeaser(true);
            void this.open();
        });

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'vt-teaser-close';
        closeBtn.setAttribute('aria-label', 'Dismiss greeting');
        closeBtn.textContent = '×';
        closeBtn.addEventListener('click', (e: Event) => {
            e.stopPropagation();
            this.dismissTeaser(true);
        });

        teaser.appendChild(msgBtn);
        teaser.appendChild(closeBtn);
        return teaser;
    }

    private setupProactiveTrigger(): void {
        const pg = this.config?.proactive_greeting;
        if (!pg?.enabled || !this.teaserEl) {
            return;
        }
        try {
            if (sessionStorage.getItem(`vt_teaser_dismissed_${this.chatbotId}`) === '1') {
                return;
            }
        } catch {
            // ignore storage errors
        }

        const delayMs = Math.max(0, pg.delay_seconds ?? 8) * 1000;
        this.proactiveTimer = window.setTimeout(() => this.showTeaser(), delayMs);

        if ((pg.scroll_percent ?? 0) > 0) {
            this.scrollListener = () => {
                const doc = document.documentElement;
                const scrollable = doc.scrollHeight - window.innerHeight;
                if (scrollable <= 0) {
                    return;
                }
                const pct = (window.scrollY / scrollable) * 100;
                if (pct >= pg.scroll_percent) {
                    this.showTeaser();
                }
            };
            window.addEventListener('scroll', this.scrollListener, { passive: true });
        }
    }

    private showTeaser(): void {
        if (!this.teaserEl || this.isOpen) {
            return;
        }
        this.teaserEl.hidden = false;
        this.clearProactiveTriggers();
    }

    private dismissTeaser(persist: boolean): void {
        if (this.teaserEl) {
            this.teaserEl.hidden = true;
        }
        this.clearProactiveTriggers();
        if (persist) {
            try {
                sessionStorage.setItem(`vt_teaser_dismissed_${this.chatbotId}`, '1');
            } catch {
                // ignore storage errors
            }
        }
    }

    private track(
        eventType: 'widget_opened' | 'teaser_clicked' | 'prompt_clicked' | 'first_message' | 'lead_form_opened' | 'lead_submitted',
    ): void {
        const id = this.config?.chatbot_id || this.chatbotId;
        if (!id) {
            return;
        }
        this.api.trackEvent(id, eventType, window.location.pathname || '/', this.analyticsKey);
    }

    private clearProactiveTriggers(): void {
        if (this.proactiveTimer !== null) {
            window.clearTimeout(this.proactiveTimer);
            this.proactiveTimer = null;
        }
        if (this.scrollListener) {
            window.removeEventListener('scroll', this.scrollListener);
            this.scrollListener = null;
        }
    }

    private createLauncher(): HTMLButtonElement {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'vt-launcher';
        btn.setAttribute('aria-label', 'Open The Vision Tech Assistant');
        btn.setAttribute('aria-expanded', 'false');
        btn.innerHTML =
            '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>';
        btn.addEventListener('click', () => this.toggle());
        return btn;
    }

    private createPanel(): HTMLElement {
        const panel = document.createElement('section');
        panel.className = 'vt-panel';
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-label', this.config?.name || 'The Vision Tech Assistant');
        panel.hidden = true;

        panel.addEventListener('keydown', (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                this.close();
            }
        });

        // Header
        const header = document.createElement('header');
        header.className = 'vt-header';

        const brand = document.createElement('div');
        brand.className = 'vt-header-brand';

        const avatar = document.createElement('span');
        avatar.className = 'vt-avatar';
        avatar.textContent = 'VT';

        const titleWrap = document.createElement('div');
        const title = document.createElement('h2');
        title.className = 'vt-title';
        title.textContent = this.config?.name || 'The Vision Tech Assistant';
        const subtitleRow = document.createElement('div');
        subtitleRow.className = 'vt-subtitle-row';
        const dot = document.createElement('span');
        dot.className = 'vt-status-dot';
        dot.setAttribute('aria-hidden', 'true');
        const subtitle = document.createElement('p');
        subtitle.className = 'vt-subtitle';
        subtitle.textContent = this.config?.subtitle || 'Customer Support & Project Enquiries';
        subtitleRow.appendChild(dot);
        subtitleRow.appendChild(subtitle);
        titleWrap.appendChild(title);
        titleWrap.appendChild(subtitleRow);
        brand.appendChild(avatar);
        brand.appendChild(titleWrap);

        const actions = document.createElement('div');
        actions.className = 'vt-header-actions';

        const newChatBtn = document.createElement('button');
        newChatBtn.type = 'button';
        newChatBtn.className = 'vt-icon-btn';
        newChatBtn.setAttribute('aria-label', 'Start new conversation');
        newChatBtn.setAttribute('title', 'New chat');
        newChatBtn.innerHTML =
            '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';
        newChatBtn.addEventListener('click', () => this.resetConversation());

        const minBtn = document.createElement('button');
        minBtn.type = 'button';
        minBtn.className = 'vt-icon-btn';
        minBtn.setAttribute('aria-label', 'Minimize chat');
        minBtn.innerHTML =
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg>';
        minBtn.addEventListener('click', () => this.close());

        actions.appendChild(newChatBtn);
        actions.appendChild(minBtn);
        header.appendChild(brand);
        header.appendChild(actions);

        // Messages area
        this.messagesEl = document.createElement('div');
        this.messagesEl.className = 'vt-messages';
        this.messagesEl.setAttribute('aria-live', 'polite');

        // Guided lead enquiry form
        this.leadFormEl = this.createLeadForm();

        // Error bar
        this.errorEl = document.createElement('div');
        this.errorEl.className = 'vt-error-bar';
        this.errorEl.hidden = true;

        // "Discuss a project" trigger bar
        this.leadBarEl = document.createElement('div');
        this.leadBarEl.className = 'vt-lead-bar';
        const leadHint = document.createElement('span');
        leadHint.className = 'vt-lead-hint';
        leadHint.textContent = 'Have a project in mind?';
        const leadTrigger = document.createElement('button');
        leadTrigger.type = 'button';
        leadTrigger.className = 'vt-lead-trigger';
        leadTrigger.textContent = 'Discuss a project →';
        leadTrigger.addEventListener('click', () => this.openLeadForm());
        this.leadBarEl.appendChild(leadHint);
        this.leadBarEl.appendChild(leadTrigger);

        // Composer
        this.composerWrapEl = document.createElement('div');
        this.composerWrapEl.className = 'vt-composer-wrap';
        const composer = document.createElement('form');
        composer.className = 'vt-composer';
        composer.addEventListener('submit', (e: Event) => {
            e.preventDefault();
            void this.handleSend();
        });

        this.inputEl = document.createElement('textarea');
        this.inputEl.className = 'vt-input';
        this.inputEl.rows = 1;
        this.inputEl.maxLength = 2000;
        this.inputEl.placeholder = 'Ask about Shopify, services, or projects…';
        this.inputEl.setAttribute('aria-label', 'Message input');
        this.inputEl.addEventListener('keydown', (e: KeyboardEvent) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                void this.handleSend();
            }
        });

        this.sendBtn = document.createElement('button');
        this.sendBtn.type = 'submit';
        this.sendBtn.className = 'vt-send-btn';
        this.sendBtn.setAttribute('aria-label', 'Send message');
        this.sendBtn.innerHTML =
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>';

        composer.appendChild(this.inputEl);
        composer.appendChild(this.sendBtn);
        this.composerWrapEl.appendChild(composer);

        const privacy = document.createElement('div');
        privacy.className = 'vt-privacy';
        privacy.textContent = this.config?.privacy_notice || '';

        panel.appendChild(header);
        panel.appendChild(this.messagesEl);
        panel.appendChild(this.leadFormEl);
        panel.appendChild(this.errorEl);
        panel.appendChild(this.leadBarEl);
        panel.appendChild(this.composerWrapEl);
        panel.appendChild(privacy);

        return panel;
    }

    private toggle(): void {
        if (this.isOpen) {
            this.close();
        } else {
            void this.open();
        }
    }

    private async open(): Promise<void> {
        this.isOpen = true;
        this.dismissTeaser(false);
        if (!this.trackedOpen) {
            this.trackedOpen = true;
            this.track('widget_opened');
        }
        this.panelEl.hidden = false;
        this.launcherEl.setAttribute('aria-expanded', 'true');
        this.inputEl.focus();

        if (this.session && this.messages.length === 0) {
            try {
                const history = await this.api.fetchHistory(this.session.conversation_id, this.session.visitor_token);
                this.messages = history.messages;
                this.renderMessages();
            } catch (err) {
                const status = (err as { status?: number }).status;
                if (status === 401 || status === 404) {
                    this.clearSession();
                }
            }
        }
    }

    private close(): void {
        this.isOpen = false;
        this.panelEl.hidden = true;
        this.launcherEl.setAttribute('aria-expanded', 'false');
    }

    private resetConversation(): void {
        this.clearSession();
        this.messages = [];
        this.lastFailedText = null;
        this.hideError();
        this.closeLeadForm();
        this.renderMessages();
        this.inputEl.focus();
    }

    private createLeadForm(): HTMLFormElement {
        const form = document.createElement('form');
        form.className = 'vt-lead-form';
        form.hidden = true;

        const card = document.createElement('div');
        card.className = 'vt-lead-card';

        const heading = document.createElement('h3');
        heading.textContent = 'Discuss a Project';
        const sub = document.createElement('p');
        sub.className = 'vt-lead-sub';
        sub.textContent = 'Share your project details below. Your information is used solely to review your enquiry and follow up with you.';
        card.appendChild(heading);
        card.appendChild(sub);

        const addField = (labelText: string, el: HTMLElement): void => {
            const wrap = document.createElement('div');
            wrap.className = 'vt-field';
            const lbl = document.createElement('label');
            lbl.textContent = labelText;
            wrap.appendChild(lbl);
            wrap.appendChild(el);
            card.appendChild(wrap);
        };

        const nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.required = true;
        nameInput.placeholder = 'Your full name';
        addField('Name *', nameInput);

        const emailInput = document.createElement('input');
        emailInput.type = 'email';
        emailInput.required = true;
        emailInput.placeholder = 'you@company.com';
        addField('Email *', emailInput);

        const serviceSelect = document.createElement('select');
        serviceSelect.required = true;
        for (const opt of [
            'Shopify Store Build or Redesign',
            'Shopify Plus / B2B Development',
            'Platform Migration to Shopify',
            'Custom Web / React / Next.js',
            'Digital Marketing & SEO',
            'Branding & UI/UX Design',
        ]) {
            const o = document.createElement('option');
            o.value = opt;
            o.textContent = opt;
            serviceSelect.appendChild(o);
        }
        addField('Interested Service *', serviceSelect);

        const businessInput = document.createElement('input');
        businessInput.type = 'text';
        businessInput.placeholder = 'Optional';
        addField('Business Name', businessInput);

        const phoneInput = document.createElement('input');
        phoneInput.type = 'tel';
        phoneInput.placeholder = 'Optional';
        addField('Phone', phoneInput);

        const reqInput = document.createElement('textarea');
        reqInput.rows = 3;
        reqInput.required = true;
        reqInput.placeholder = 'Briefly describe your goals, timeline, or store URL…';
        addField('Project Requirements *', reqInput);

        const consentText = 'I consent to The Vision Tech using my submitted details to respond to this project enquiry.';
        const consentLabel = document.createElement('label');
        consentLabel.className = 'vt-consent';
        const consentBox = document.createElement('input');
        consentBox.type = 'checkbox';
        consentBox.required = true;
        const consentSpan = document.createElement('span');
        consentSpan.textContent = consentText;
        consentLabel.appendChild(consentBox);
        consentLabel.appendChild(consentSpan);
        card.appendChild(consentLabel);

        const actions = document.createElement('div');
        actions.className = 'vt-lead-actions';
        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'vt-btn-secondary';
        cancelBtn.textContent = 'Back to Chat';
        cancelBtn.addEventListener('click', () => this.closeLeadForm());

        const submitBtn = document.createElement('button');
        submitBtn.type = 'submit';
        submitBtn.className = 'vt-btn-primary';
        submitBtn.textContent = 'Submit Enquiry';

        actions.appendChild(cancelBtn);
        actions.appendChild(submitBtn);
        card.appendChild(actions);
        form.appendChild(card);

        form.addEventListener('submit', async (e: Event) => {
            e.preventDefault();
            this.hideError();
            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting…';

            try {
                const session = await this.ensureSession();
                const res = await this.api.submitLead(
                    {
                        conversation_id: session.conversation_id,
                        name: nameInput.value.trim(),
                        email: emailInput.value.trim(),
                        phone: phoneInput.value.trim() || undefined,
                        business_name: businessInput.value.trim() || undefined,
                        interested_service: serviceSelect.value,
                        requirements: reqInput.value.trim(),
                        consent_accepted: consentBox.checked,
                        consent_text: consentText,
                    },
                    session.visitor_token,
                );

                form.reset();
                this.track('lead_submitted');
                this.closeLeadForm();
                const contactNote = res.contact_url ? `\n\nYou can also reach us anytime at ${res.contact_url}` : '';
                this.messages.push({
                    id: 0,
                    role: 'assistant',
                    content: `${res.message}${contactNote}`,
                });
                this.renderMessages();
            } catch (err) {
                this.showError((err as Error).message || 'Please check your enquiry details and try again.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Enquiry';
            }
        });

        return form;
    }

    private openLeadForm(): void {
        this.track('lead_form_opened');
        this.hideError();
        this.messagesEl.hidden = true;
        this.leadBarEl.hidden = true;
        this.composerWrapEl.hidden = true;
        this.leadFormEl.hidden = false;
    }

    private closeLeadForm(): void {
        this.leadFormEl.hidden = true;
        this.messagesEl.hidden = false;
        this.leadBarEl.hidden = false;
        this.composerWrapEl.hidden = false;
    }

    private async ensureSession(): Promise<StoredSession> {
        if (this.session) {
            return this.session;
        }

        const started = await this.api.startSession(
            this.config?.chatbot_id || this.chatbotId,
            window.location.href,
        );

        if (!started.visitor_token) {
            throw new Error('Missing visitor session token.');
        }

        this.session = {
            chatbot_id: this.config?.chatbot_id || this.chatbotId,
            conversation_id: started.conversation_id,
            visitor_token: started.visitor_token,
        };
        this.saveSession();
        return this.session;
    }

    private async handleSend(overrideText?: string): Promise<void> {
        const text = (overrideText ?? this.inputEl.value).trim();
        if (!text || this.isLoading) {
            return;
        }

        if (!overrideText) {
            this.inputEl.value = '';
        }

        this.hideError();
        this.lastFailedText = null;

        const tempId = Date.now();
        if (!this.trackedFirstMessage) {
            this.trackedFirstMessage = true;
            this.track('first_message');
        }
        this.messages.push({ id: tempId, role: 'visitor', content: text });
        this.isLoading = true;
        this.sendBtn.disabled = true;
        this.renderMessages();

        try {
            const session = await this.ensureSession();
            const clientMessageId = `msg-${tempId}-${Math.random().toString(36).slice(2, 8)}`;
            const streamId = -(tempId + 1);
            let streamText = '';
            let streamBubble: HTMLElement | null = null;

            const applyStreamChunk = (delta: string): void => {
                streamText += delta;
                if (!streamBubble) {
                    this.isLoading = false;
                    this.messages.push({ id: streamId, role: 'assistant', content: streamText });
                    this.renderMessages();
                    streamBubble = this.messagesEl.querySelector('[data-streaming-bubble="true"]');
                } else {
                    streamBubble.textContent = '';
                    this.renderFormattedText(streamBubble, streamText);
                    this.messagesEl.scrollTop = this.messagesEl.scrollHeight;
                }
            };

            let res: { visitor_message: ChatMessage; assistant_message: ChatMessage };
            try {
                res = await this.api.sendMessageStream(
                    session.conversation_id,
                    text,
                    clientMessageId,
                    session.visitor_token,
                    {
                        onDelta: applyStreamChunk,
                    },
                );
            } catch (streamErr) {
                const streamStatus = (streamErr as { status?: number }).status;
                if (streamStatus === 401 || streamStatus === 404 || streamStatus === 422 || streamStatus === 503) {
                    throw streamErr;
                }
                res = await this.api.sendMessage(session.conversation_id, text, clientMessageId, session.visitor_token);
            }

            this.messages = this.messages.filter((m) => m.id !== tempId && m.id !== streamId);
            this.messages.push(res.visitor_message, res.assistant_message);
        } catch (err) {
            const status = (err as { status?: number }).status;
            if (status === 401) {
                this.clearSession();
            }
            this.messages = this.messages.filter((m) => m.id !== tempId && m.id >= 0);
            this.lastFailedText = text;
            this.showError('Unable to send message. Please try again.');
        } finally {
            this.isLoading = false;
            this.sendBtn.disabled = false;
            this.renderMessages();
        }
    }

    private renderMessages(): void {
        this.messagesEl.innerHTML = '';

        // Always show welcome message at top
        if (this.config?.welcome_message) {
            this.appendBubble({
                id: 0,
                role: 'assistant',
                content: this.config.welcome_message,
            }, false);
        }

        // Suggested prompts when conversation hasn't started
        if (this.messages.length === 0 && (this.config?.suggested_prompts?.length || 0) > 0) {
            const wrap = document.createElement('div');
            wrap.className = 'vt-prompts';
            for (const prompt of this.config!.suggested_prompts) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'vt-prompt-btn';
                btn.textContent = prompt;
                btn.addEventListener('click', () => {
                    this.track('prompt_clicked');
                    void this.handleSend(prompt);
                });
                wrap.appendChild(btn);
            }
            this.messagesEl.appendChild(wrap);
        }

        const lastMsg = this.messages[this.messages.length - 1];
        for (const msg of this.messages) {
            const isLatestAssistant = !this.isLoading && msg === lastMsg && msg.role === 'assistant' && msg.id > 0;
            this.appendBubble(msg, msg.role === 'assistant' && msg.id > 0, isLatestAssistant);
        }

        if (this.isLoading) {
            const typing = document.createElement('div');
            typing.className = 'vt-typing';
            typing.setAttribute('aria-label', 'Assistant is typing');
            typing.innerHTML = '<span class="vt-dot"></span><span class="vt-dot"></span><span class="vt-dot"></span>';
            this.messagesEl.appendChild(typing);
        }

        this.messagesEl.scrollTop = this.messagesEl.scrollHeight;
    }

    private appendBubble(msg: ChatMessage, allowFeedback: boolean, isLatestAssistant = false): void {
        const row = document.createElement('div');
        row.className = `vt-msg-row vt-msg-row--${msg.role}`;

        const bubble = document.createElement('div');
        bubble.className = 'vt-bubble';
        if (msg.id < 0) {
            bubble.setAttribute('data-streaming-bubble', 'true');
        }
        this.renderFormattedText(bubble, msg.content);

        if (msg.role === 'assistant') {
            const wrap = document.createElement('div');
            wrap.className = 'vt-assistant-wrap';
            const badge = document.createElement('span');
            badge.className = 'vt-bot-badge';
            badge.textContent = 'VT';
            badge.setAttribute('aria-hidden', 'true');
            wrap.appendChild(badge);
            wrap.appendChild(bubble);
            row.appendChild(wrap);

            if (msg.actions && msg.actions.length > 0) {
                const actionsWrap = document.createElement('div');
                actionsWrap.className = 'vt-msg-actions';
                for (const action of msg.actions) {
                    if (action.type === 'lead_form') {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'vt-action-btn';
                        btn.textContent = action.label;
                        btn.addEventListener('click', () => this.openLeadForm());
                        actionsWrap.appendChild(btn);
                    } else if (action.type === 'link' && action.url && /^https?:\/\//i.test(action.url)) {
                        const link = document.createElement('a');
                        link.className = 'vt-action-btn vt-action-btn--secondary';
                        link.href = action.url;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        link.textContent = action.label;
                        actionsWrap.appendChild(link);
                    }
                }
                if (actionsWrap.childElementCount > 0) {
                    row.appendChild(actionsWrap);
                }
            }

            if (isLatestAssistant && msg.quick_replies && msg.quick_replies.length > 0) {
                const repliesWrap = document.createElement('div');
                repliesWrap.className = 'vt-quick-replies';
                for (const reply of msg.quick_replies) {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'vt-quick-chip';
                    chip.textContent = reply;
                    chip.addEventListener('click', () => {
                        this.track('prompt_clicked');
                        void this.handleSend(reply);
                    });
                    repliesWrap.appendChild(chip);
                }
                row.appendChild(repliesWrap);
            }
        } else {
            row.appendChild(bubble);
        }

        if (allowFeedback && this.session) {
            const fb = document.createElement('div');
            fb.className = 'vt-feedback';

            const hasFeedback = msg.feedback !== undefined;

            const upBtn = document.createElement('button');
            upBtn.type = 'button';
            upBtn.className = 'vt-fb-btn';
            upBtn.textContent = 'Useful';
            upBtn.disabled = hasFeedback;
            upBtn.setAttribute('aria-pressed', (msg.feedback === 'positive').toString());
            upBtn.addEventListener('click', () => void this.rateMessage(msg, 'positive'));

            const downBtn = document.createElement('button');
            downBtn.type = 'button';
            downBtn.className = 'vt-fb-btn';
            downBtn.textContent = 'Not useful';
            downBtn.disabled = hasFeedback;
            downBtn.setAttribute('aria-pressed', (msg.feedback === 'negative').toString());
            downBtn.addEventListener('click', () => void this.rateMessage(msg, 'negative'));

            fb.appendChild(upBtn);
            fb.appendChild(downBtn);
            row.appendChild(fb);

            if (msg.feedback === 'positive') {
                const thanks = document.createElement('div');
                thanks.className = 'vt-fb-note';
                thanks.textContent = 'Thank you for your feedback! Let us know if you need anything else.';
                row.appendChild(thanks);
            } else if (msg.feedback === 'negative') {
                const retryNote = document.createElement('div');
                retryNote.className = 'vt-fb-note';
                retryNote.textContent = 'Sorry that was not useful. Try another question below or retype yours:';
                row.appendChild(retryNote);

                if ((this.config?.suggested_prompts?.length || 0) > 0) {
                    const wrap = document.createElement('div');
                    wrap.className = 'vt-prompts';
                    for (const prompt of this.config!.suggested_prompts) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'vt-prompt-btn';
                        btn.textContent = prompt;
                        btn.addEventListener('click', () => {
                            void this.handleSend(prompt);
                        });
                        wrap.appendChild(btn);
                    }
                    row.appendChild(wrap);
                }
            }
        }

        this.messagesEl.appendChild(row);
    }

    private renderFormattedText(container: HTMLElement, text: string): void {
        const lines = text.split(/\r?\n/);
        let currentList: HTMLUListElement | null = null;

        for (const rawLine of lines) {
            const line = rawLine.trim();
            if (line === '') {
                currentList = null;
                continue;
            }

            if (line.startsWith('- ') || line.startsWith('• ')) {
                if (!currentList) {
                    currentList = document.createElement('ul');
                    container.appendChild(currentList);
                }
                const li = document.createElement('li');
                this.appendInlineSegments(li, line.slice(2));
                currentList.appendChild(li);
            } else {
                currentList = null;
                const p = document.createElement('p');
                this.appendInlineSegments(p, line);
                container.appendChild(p);
            }
        }
    }

    private appendInlineSegments(target: HTMLElement, text: string): void {
        const parts = text.split(/(\*\*[^*]+\*\*|https?:\/\/[^\s)]+)/g);
        for (const part of parts) {
            if (!part) {
                continue;
            }
            if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
                const strong = document.createElement('strong');
                strong.textContent = part.slice(2, -2);
                target.appendChild(strong);
            } else if (/^https?:\/\//.test(part)) {
                const a = document.createElement('a');
                a.href = part;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.textContent = part;
                target.appendChild(a);
            } else {
                target.appendChild(document.createTextNode(part));
            }
        }
    }

    private async rateMessage(msg: ChatMessage, rating: 'positive' | 'negative'): Promise<void> {
        if (!this.session || msg.feedback !== undefined) {
            return;
        }
        try {
            await this.api.sendFeedback(this.session.conversation_id, msg.id, rating, this.session.visitor_token);
            msg.feedback = rating;
            this.renderMessages();
            if (rating === 'negative') {
                this.inputEl.focus();
            }
        } catch {
            // Non-blocking feedback error
        }
    }

    private showError(message: string): void {
        this.errorEl.innerHTML = '';
        const span = document.createElement('span');
        span.textContent = message;
        this.errorEl.appendChild(span);

        if (this.lastFailedText) {
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'vt-retry-btn';
            retry.textContent = 'Retry';
            retry.addEventListener('click', () => {
                if (this.lastFailedText) {
                    void this.handleSend(this.lastFailedText);
                }
            });
            this.errorEl.appendChild(retry);
        }

        this.errorEl.hidden = false;
    }

    private hideError(): void {
        this.errorEl.hidden = true;
    }

    private loadStoredSession(): void {
        try {
            const raw = window.localStorage.getItem(this.storageKey);
            if (!raw) {
                return;
            }
            const parsed = JSON.parse(raw) as StoredSession;
            if (parsed?.conversation_id && parsed?.visitor_token) {
                this.session = parsed;
            }
        } catch {
            this.session = null;
        }
    }

    private saveSession(): void {
        if (!this.session) {
            return;
        }
        try {
            window.localStorage.setItem(this.storageKey, JSON.stringify(this.session));
        } catch {
            // Storage may be disabled in private mode
        }
    }

    private clearSession(): void {
        this.session = null;
        try {
            window.localStorage.removeItem(this.storageKey);
        } catch {
            // Ignore
        }
    }
}
