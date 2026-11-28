export function buildStyles(primary: string, secondary: string, position: 'bottom-right' | 'bottom-left'): string {
    const isLeft = position === 'bottom-left';
    const horizontalAnchor = isLeft ? 'left: 20px; right: auto;' : 'right: 20px; left: auto;';

    return `
:host {
    --vt-primary: ${primary};
    --vt-secondary: ${secondary};
    --vt-canvas: #EEF4F6;
    --vt-surface: #E4EEF0;
    --vt-white: #FFFFFF;
    --vt-border: #D1DFE3;
    --vt-muted: #51636C;
    all: initial;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
    color: var(--vt-primary);
}
*, *::before, *::after {
    box-sizing: border-box;
}
[hidden] {
    display: none !important;
}
.vt-root {
    position: fixed;
    bottom: 20px;
    ${horizontalAnchor}
    z-index: 2147483000;
    display: flex;
    flex-direction: column;
    align-items: ${isLeft ? 'flex-start' : 'flex-end'};
    gap: 12px;
}
.vt-launcher {
    width: 58px;
    height: 58px;
    border-radius: 9999px;
    border: 2px solid var(--vt-secondary);
    background: var(--vt-primary);
    color: var(--vt-white);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 12px 28px rgba(22, 35, 42, 0.28);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}
.vt-launcher:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 32px rgba(22, 35, 42, 0.34);
}
.vt-teaser {
    max-width: 270px;
    background: var(--vt-white);
    color: var(--vt-primary);
    border: 1px solid var(--vt-border);
    border-radius: 14px;
    box-shadow: 0 14px 32px rgba(22, 35, 42, 0.18);
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 10px 12px;
    animation: vt-teaser-in 0.22s ease-out;
}
@keyframes vt-teaser-in {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
}
.vt-teaser-btn {
    border: 0;
    background: transparent;
    color: inherit;
    font: inherit;
    font-size: 13px;
    line-height: 1.4;
    font-weight: 500;
    text-align: left;
    padding: 0;
    cursor: pointer;
}
.vt-teaser-close {
    border: 0;
    background: transparent;
    color: var(--vt-muted);
    font-size: 16px;
    line-height: 1;
    padding: 0 2px;
    cursor: pointer;
    flex-shrink: 0;
}
.vt-teaser-close:hover {
    color: var(--vt-primary);
}
.vt-msg-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 6px;
    padding-left: 34px;
}
.vt-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border-radius: 8px;
    border: 1px solid var(--vt-secondary);
    background: var(--vt-secondary);
    color: var(--vt-white);
    font: inherit;
    font-size: 12px;
    font-weight: 600;
    padding: 6px 11px;
    text-decoration: none;
    cursor: pointer;
    transition: opacity 0.15s ease;
}
.vt-action-btn:hover {
    opacity: 0.9;
}
.vt-action-btn--secondary {
    background: var(--vt-white);
    color: var(--vt-primary);
    border-color: var(--vt-border);
}
.vt-action-btn--secondary:hover {
    background: var(--vt-surface);
}
.vt-quick-replies {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
    padding-left: 34px;
}
.vt-quick-chip {
    border: 1px solid var(--vt-border);
    background: var(--vt-white);
    color: var(--vt-primary);
    border-radius: 9999px;
    font: inherit;
    font-size: 12px;
    font-weight: 500;
    padding: 5px 11px;
    cursor: pointer;
    transition: border-color 0.15s ease, background 0.15s ease;
}
.vt-quick-chip:hover {
    border-color: var(--vt-secondary);
    background: var(--vt-surface);
}
.vt-launcher:focus-visible,
.vt-icon-btn:focus-visible,
.vt-send-btn:focus-visible,
.vt-prompt-btn:focus-visible,
.vt-action-btn:focus-visible,
.vt-quick-chip:focus-visible,
.vt-fb-btn:focus-visible,
.vt-retry-btn:focus-visible {
    outline: 2px solid var(--vt-secondary);
    outline-offset: 2px;
}
.vt-panel {
    width: 396px;
    max-width: calc(100vw - 24px);
    height: 590px;
    max-height: calc(100vh - 96px);
    background: var(--vt-white);
    border: 1px solid var(--vt-border);
    border-radius: 18px;
    box-shadow: 0 24px 52px rgba(22, 35, 42, 0.22);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.vt-panel[hidden] {
    display: none;
}
.vt-header {
    background: var(--vt-primary);
    color: var(--vt-white);
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border-bottom: 3px solid var(--vt-secondary);
}
.vt-header-brand {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
}
.vt-avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--vt-secondary);
    color: var(--vt-primary);
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.02em;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.vt-title {
    margin: 0;
    font-size: 14.5px;
    font-weight: 600;
    line-height: 1.25;
    color: var(--vt-white);
}
.vt-subtitle-row {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 2px;
}
.vt-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 9999px;
    background: #22C55E;
    flex-shrink: 0;
}
.vt-subtitle {
    margin: 0;
    font-size: 11.5px;
    color: rgba(228, 238, 240, 0.84);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.vt-header-actions {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
}
.vt-icon-btn {
    background: rgba(255, 255, 255, 0.08);
    border: none;
    color: rgba(228, 238, 240, 0.9);
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.15s ease;
}
.vt-icon-btn:hover {
    background: rgba(255, 255, 255, 0.18);
    color: var(--vt-white);
}
.vt-messages {
    flex: 1;
    overflow-y: auto;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 14px;
    background: var(--vt-canvas);
    scrollbar-width: thin;
    scrollbar-color: #B8C9CE transparent;
}
.vt-msg-row {
    display: flex;
    flex-direction: column;
    max-width: 88%;
}
.vt-msg-row--visitor {
    align-self: flex-end;
    align-items: flex-end;
}
.vt-msg-row--assistant {
    align-self: flex-start;
    align-items: flex-start;
}
.vt-assistant-wrap {
    display: flex;
    align-items: flex-start;
    gap: 8px;
}
.vt-bot-badge {
    width: 24px;
    height: 24px;
    border-radius: 7px;
    background: var(--vt-primary);
    color: var(--vt-secondary);
    font-size: 9.5px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 2px;
}
.vt-bubble {
    padding: 11px 14px;
    border-radius: 14px;
    font-size: 13.5px;
    line-height: 1.52;
    word-break: break-word;
}
.vt-bubble p {
    margin: 0;
}
.vt-bubble p + p,
.vt-bubble p + ul,
.vt-bubble ul + p {
    margin-top: 8px;
}
.vt-bubble ul {
    margin: 6px 0 0;
    padding-left: 18px;
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.vt-bubble li {
    margin: 0;
}
.vt-bubble a {
    color: #D94A00;
    font-weight: 500;
    text-decoration: underline;
    text-underline-offset: 2px;
}
.vt-msg-row--visitor .vt-bubble {
    background: var(--vt-primary);
    color: var(--vt-white);
    border-bottom-right-radius: 4px;
    box-shadow: 0 2px 6px rgba(22, 35, 42, 0.12);
}
.vt-msg-row--assistant .vt-bubble {
    background: var(--vt-white);
    color: var(--vt-primary);
    border: 1px solid var(--vt-border);
    border-bottom-left-radius: 4px;
    box-shadow: 0 1px 3px rgba(22, 35, 42, 0.05);
}
.vt-feedback {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 6px;
    margin-left: 32px;
}
.vt-fb-btn {
    background: var(--vt-white);
    border: 1px solid var(--vt-border);
    border-radius: 9999px;
    padding: 3px 10px;
    font-size: 11.5px;
    font-weight: 500;
    color: var(--vt-muted);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: all 0.15s ease;
}
.vt-fb-btn:hover:not(:disabled) {
    border-color: var(--vt-secondary);
    color: var(--vt-primary);
}
.vt-fb-btn:disabled {
    opacity: 0.65;
    cursor: default;
}
.vt-fb-btn[aria-pressed="true"] {
    background: var(--vt-primary);
    border-color: var(--vt-primary);
    color: var(--vt-white);
}
.vt-fb-note {
    margin-top: 6px;
    margin-left: 32px;
    padding: 7px 10px;
    border-radius: 8px;
    background: var(--vt-surface);
    border: 1px solid var(--vt-border);
    font-size: 12px;
    line-height: 1.4;
    color: var(--vt-primary);
}
.vt-prompts {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 6px;
    margin-left: 32px;
}
.vt-prompt-btn {
    background: var(--vt-white);
    border: 1px solid var(--vt-border);
    color: var(--vt-primary);
    border-radius: 9999px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    text-align: left;
    transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.15s ease;
}
.vt-prompt-btn:hover {
    border-color: var(--vt-secondary);
    background: var(--vt-surface);
    transform: translateY(-1px);
}
.vt-typing {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 10px 14px;
    margin-left: 32px;
    background: var(--vt-white);
    border: 1px solid var(--vt-border);
    border-radius: 14px;
    border-bottom-left-radius: 4px;
    align-self: flex-start;
}
.vt-dot {
    width: 6px;
    height: 6px;
    border-radius: 9999px;
    background: var(--vt-secondary);
    opacity: 0.45;
    animation: vt-pulse 1.1s infinite ease-in-out;
}
.vt-dot:nth-child(2) { animation-delay: 0.18s; }
.vt-dot:nth-child(3) { animation-delay: 0.36s; }
@keyframes vt-pulse {
    0%, 80%, 100% { opacity: 0.3; transform: scale(0.9); }
    40% { opacity: 1; transform: scale(1.1); }
}
.vt-error-bar {
    margin: 0 12px 8px;
    padding: 8px 10px;
    border-radius: 8px;
    background: #FEF2F2;
    border: 1px solid #FECACA;
    color: #991B1B;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.vt-error-bar[hidden] {
    display: none;
}
.vt-retry-btn {
    background: #991B1B;
    color: #FFFFFF;
    border: none;
    border-radius: 6px;
    padding: 4px 9px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    flex-shrink: 0;
}
.vt-composer-wrap {
    padding: 8px 12px 6px;
    background: var(--vt-white);
}
.vt-composer {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    border: 1px solid var(--vt-border);
    border-radius: 14px;
    padding: 5px 5px 5px 10px;
    background: #FBFDFF;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.vt-composer:focus-within {
    border-color: var(--vt-secondary);
    box-shadow: 0 0 0 3px rgba(255, 91, 4, 0.15);
}
.vt-input {
    flex: 1;
    resize: none;
    border: none;
    background: transparent;
    padding: 6px 2px;
    font-family: inherit;
    font-size: 13.5px;
    line-height: 1.4;
    color: var(--vt-primary);
    max-height: 96px;
    min-height: 34px;
}
.vt-input:focus {
    outline: none;
}
.vt-send-btn {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: none;
    background: var(--vt-secondary);
    color: var(--vt-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background-color 0.15s ease;
}
.vt-send-btn:hover:not(:disabled) {
    background: #E04E00;
    color: var(--vt-white);
}
.vt-send-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.vt-privacy {
    padding: 4px 12px 10px;
    background: var(--vt-white);
    font-size: 10.5px;
    line-height: 1.35;
    color: var(--vt-muted);
    text-align: center;
}
.vt-lead-bar {
    padding: 8px 14px;
    background: var(--vt-surface);
    border-top: 1px solid var(--vt-border);
    border-bottom: 1px solid var(--vt-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.vt-lead-hint {
    font-size: 11.5px;
    font-weight: 500;
    color: var(--vt-muted);
}
.vt-lead-trigger {
    background: var(--vt-primary);
    border: 1px solid var(--vt-primary);
    color: var(--vt-white);
    border-radius: 9999px;
    padding: 5px 12px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease;
}
.vt-lead-trigger:hover {
    background: var(--vt-secondary);
    border-color: var(--vt-secondary);
    color: var(--vt-primary);
}
.vt-lead-form {
    flex: 1;
    overflow-y: auto;
    padding: 16px;
    background: var(--vt-canvas);
    display: flex;
    flex-direction: column;
    gap: 10px;
    scrollbar-width: thin;
    scrollbar-color: #B8C9CE transparent;
}
.vt-lead-form[hidden] {
    display: none;
}
.vt-lead-card {
    background: var(--vt-white);
    border: 1px solid var(--vt-border);
    border-radius: 14px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.vt-lead-card h3 {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: var(--vt-primary);
}
.vt-lead-sub {
    margin: 0;
    font-size: 12px;
    line-height: 1.4;
    color: var(--vt-muted);
}
.vt-field label {
    display: block;
    font-size: 11.5px;
    font-weight: 600;
    color: var(--vt-primary);
    margin-bottom: 4px;
}
.vt-field input,
.vt-field select,
.vt-field textarea {
    width: 100%;
    border: 1px solid var(--vt-border);
    border-radius: 8px;
    padding: 7px 10px;
    font-family: inherit;
    font-size: 12.5px;
    color: var(--vt-primary);
    background: var(--vt-white);
}
.vt-field input:focus,
.vt-field select:focus,
.vt-field textarea:focus {
    outline: none;
    border-color: var(--vt-secondary);
}
.vt-consent {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-size: 11.5px;
    line-height: 1.4;
    color: var(--vt-primary);
    cursor: pointer;
}
.vt-lead-actions {
    display: flex;
    gap: 8px;
    margin-top: 4px;
}
.vt-btn-primary {
    flex: 1;
    border: none;
    border-radius: 8px;
    background: var(--vt-secondary);
    color: var(--vt-primary);
    font-size: 12.5px;
    font-weight: 700;
    padding: 9px 12px;
    cursor: pointer;
}
.vt-btn-primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.vt-btn-secondary {
    border: 1px solid var(--vt-border);
    border-radius: 8px;
    background: var(--vt-white);
    color: var(--vt-primary);
    font-size: 12.5px;
    font-weight: 500;
    padding: 9px 12px;
    cursor: pointer;
}
@media (max-width: 480px) {
    .vt-root {
        bottom: 12px;
        right: 12px;
        left: 12px;
    }
    .vt-panel {
        width: 100%;
        max-width: 100%;
        height: calc(100vh - 88px);
        max-height: calc(100vh - 88px);
    }
}
`;
}
