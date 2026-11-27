(function(){var e=class{constructor(e){this.apiBase=e}async request(e,t={},n){let r={Accept:`application/json`,"Content-Type":`application/json`,...t.headers||{}};n&&(r[`X-Visitor-Token`]=n);let i=await fetch(`${this.apiBase}${e}`,{...t,headers:r}),a=await i.json();if(!i.ok||!a.ok||a.data===void 0){let e=Error(a.error?.message||`Request failed (${i.status})`);throw e.status=i.status,e.code=a.error?.code,e}return a.data}fetchConfig(e){let t=e?`?chatbot_id=${encodeURIComponent(e)}`:``;return this.request(`/api/v1/widget/config${t}`)}startSession(e,t,n){return this.request(`/api/v1/chat/start`,{method:`POST`,body:JSON.stringify({chatbot_id:e,page_url:t,...n?{visitor_token:n}:{}})})}fetchHistory(e,t){return this.request(`/api/v1/chat/history?conversation_id=${encodeURIComponent(e)}`,{method:`GET`},t)}sendMessage(e,t,n,r){return this.request(`/api/v1/chat/message`,{method:`POST`,body:JSON.stringify({conversation_id:e,message:t,client_message_id:n})},r)}sendFeedback(e,t,n,r){return this.request(`/api/v1/chat/feedback`,{method:`POST`,body:JSON.stringify({conversation_id:e,message_id:t,rating:n})},r)}submitLead(e,t){return this.request(`/api/v1/chat/lead`,{method:`POST`,body:JSON.stringify(e)},t)}};function t(e,t,n){let r=n===`bottom-left`;return`
:host {
    --vt-primary: ${e};
    --vt-secondary: ${t};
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
    ${r?`left: 20px; right: auto;`:`right: 20px; left: auto;`}
    z-index: 2147483000;
    display: flex;
    flex-direction: column;
    align-items: ${r?`flex-start`:`flex-end`};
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
.vt-launcher:focus-visible,
.vt-icon-btn:focus-visible,
.vt-send-btn:focus-visible,
.vt-prompt-btn:focus-visible,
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
`}var n=class{constructor(t,n){this.chatbotId=t,this.config=null,this.session=null,this.messages=[],this.isOpen=!1,this.isLoading=!1,this.lastFailedText=null,this.api=new e(n),this.storageKey=`vt_chat_session_${t||`default`}`}async mount(){try{this.config=await this.api.fetchConfig(this.chatbotId)}catch{return}let e=document.createElement(`div`);e.setAttribute(`data-visiontech-widget`,`true`),this.shadow=e.attachShadow({mode:`open`});let n=document.createElement(`style`);n.textContent=t(this.config.primary_color||`#16232A`,this.config.secondary_color||`#FF5B04`,this.config.position||`bottom-right`),this.shadow.appendChild(n);let r=document.createElement(`div`);r.className=`vt-root`,this.panelEl=this.createPanel(),this.launcherEl=this.createLauncher(),r.appendChild(this.panelEl),r.appendChild(this.launcherEl),this.shadow.appendChild(r),document.body.appendChild(e),this.loadStoredSession(),this.renderMessages()}createLauncher(){let e=document.createElement(`button`);return e.type=`button`,e.className=`vt-launcher`,e.setAttribute(`aria-label`,`Open The Vision Tech Assistant`),e.setAttribute(`aria-expanded`,`false`),e.innerHTML=`<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>`,e.addEventListener(`click`,()=>this.toggle()),e}createPanel(){let e=document.createElement(`section`);e.className=`vt-panel`,e.setAttribute(`role`,`dialog`),e.setAttribute(`aria-label`,this.config?.name||`The Vision Tech Assistant`),e.hidden=!0,e.addEventListener(`keydown`,e=>{e.key===`Escape`&&this.close()});let t=document.createElement(`header`);t.className=`vt-header`;let n=document.createElement(`div`);n.className=`vt-header-brand`;let r=document.createElement(`span`);r.className=`vt-avatar`,r.textContent=`VT`;let i=document.createElement(`div`),a=document.createElement(`h2`);a.className=`vt-title`,a.textContent=this.config?.name||`The Vision Tech Assistant`;let o=document.createElement(`div`);o.className=`vt-subtitle-row`;let s=document.createElement(`span`);s.className=`vt-status-dot`,s.setAttribute(`aria-hidden`,`true`);let c=document.createElement(`p`);c.className=`vt-subtitle`,c.textContent=this.config?.subtitle||`Customer Support & Project Enquiries`,o.appendChild(s),o.appendChild(c),i.appendChild(a),i.appendChild(o),n.appendChild(r),n.appendChild(i);let l=document.createElement(`div`);l.className=`vt-header-actions`;let u=document.createElement(`button`);u.type=`button`,u.className=`vt-icon-btn`,u.setAttribute(`aria-label`,`Start new conversation`),u.setAttribute(`title`,`New chat`),u.innerHTML=`<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>`,u.addEventListener(`click`,()=>this.resetConversation());let d=document.createElement(`button`);d.type=`button`,d.className=`vt-icon-btn`,d.setAttribute(`aria-label`,`Minimize chat`),d.innerHTML=`<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg>`,d.addEventListener(`click`,()=>this.close()),l.appendChild(u),l.appendChild(d),t.appendChild(n),t.appendChild(l),this.messagesEl=document.createElement(`div`),this.messagesEl.className=`vt-messages`,this.messagesEl.setAttribute(`aria-live`,`polite`),this.leadFormEl=this.createLeadForm(),this.errorEl=document.createElement(`div`),this.errorEl.className=`vt-error-bar`,this.errorEl.hidden=!0,this.leadBarEl=document.createElement(`div`),this.leadBarEl.className=`vt-lead-bar`;let f=document.createElement(`span`);f.className=`vt-lead-hint`,f.textContent=`Have a project in mind?`;let p=document.createElement(`button`);p.type=`button`,p.className=`vt-lead-trigger`,p.textContent=`Discuss a project →`,p.addEventListener(`click`,()=>this.openLeadForm()),this.leadBarEl.appendChild(f),this.leadBarEl.appendChild(p),this.composerWrapEl=document.createElement(`div`),this.composerWrapEl.className=`vt-composer-wrap`;let m=document.createElement(`form`);m.className=`vt-composer`,m.addEventListener(`submit`,e=>{e.preventDefault(),this.handleSend()}),this.inputEl=document.createElement(`textarea`),this.inputEl.className=`vt-input`,this.inputEl.rows=1,this.inputEl.maxLength=2e3,this.inputEl.placeholder=`Ask about Shopify, services, or projects…`,this.inputEl.setAttribute(`aria-label`,`Message input`),this.inputEl.addEventListener(`keydown`,e=>{e.key===`Enter`&&!e.shiftKey&&(e.preventDefault(),this.handleSend())}),this.sendBtn=document.createElement(`button`),this.sendBtn.type=`submit`,this.sendBtn.className=`vt-send-btn`,this.sendBtn.setAttribute(`aria-label`,`Send message`),this.sendBtn.innerHTML=`<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>`,m.appendChild(this.inputEl),m.appendChild(this.sendBtn),this.composerWrapEl.appendChild(m);let h=document.createElement(`div`);return h.className=`vt-privacy`,h.textContent=this.config?.privacy_notice||``,e.appendChild(t),e.appendChild(this.messagesEl),e.appendChild(this.leadFormEl),e.appendChild(this.errorEl),e.appendChild(this.leadBarEl),e.appendChild(this.composerWrapEl),e.appendChild(h),e}toggle(){this.isOpen?this.close():this.open()}async open(){if(this.isOpen=!0,this.panelEl.hidden=!1,this.launcherEl.setAttribute(`aria-expanded`,`true`),this.inputEl.focus(),this.session&&this.messages.length===0)try{let e=await this.api.fetchHistory(this.session.conversation_id,this.session.visitor_token);this.messages=e.messages,this.renderMessages()}catch(e){let t=e.status;(t===401||t===404)&&this.clearSession()}}close(){this.isOpen=!1,this.panelEl.hidden=!0,this.launcherEl.setAttribute(`aria-expanded`,`false`)}resetConversation(){this.clearSession(),this.messages=[],this.lastFailedText=null,this.hideError(),this.closeLeadForm(),this.renderMessages(),this.inputEl.focus()}createLeadForm(){let e=document.createElement(`form`);e.className=`vt-lead-form`,e.hidden=!0;let t=document.createElement(`div`);t.className=`vt-lead-card`;let n=document.createElement(`h3`);n.textContent=`Discuss a Project`;let r=document.createElement(`p`);r.className=`vt-lead-sub`,r.textContent=`Share your project details below. Your information is used solely to review your enquiry and follow up with you.`,t.appendChild(n),t.appendChild(r);let i=(e,n)=>{let r=document.createElement(`div`);r.className=`vt-field`;let i=document.createElement(`label`);i.textContent=e,r.appendChild(i),r.appendChild(n),t.appendChild(r)},a=document.createElement(`input`);a.type=`text`,a.required=!0,a.placeholder=`Your full name`,i(`Name *`,a);let o=document.createElement(`input`);o.type=`email`,o.required=!0,o.placeholder=`you@company.com`,i(`Email *`,o);let s=document.createElement(`select`);s.required=!0;for(let e of[`Shopify Store Build or Redesign`,`Shopify Plus / B2B Development`,`Platform Migration to Shopify`,`Custom Web / React / Next.js`,`Digital Marketing & SEO`,`Branding & UI/UX Design`]){let t=document.createElement(`option`);t.value=e,t.textContent=e,s.appendChild(t)}i(`Interested Service *`,s);let c=document.createElement(`input`);c.type=`text`,c.placeholder=`Optional`,i(`Business Name`,c);let l=document.createElement(`input`);l.type=`tel`,l.placeholder=`Optional`,i(`Phone`,l);let u=document.createElement(`textarea`);u.rows=3,u.required=!0,u.placeholder=`Briefly describe your goals, timeline, or store URL…`,i(`Project Requirements *`,u);let d=`I consent to The Vision Tech using my submitted details to respond to this project enquiry.`,f=document.createElement(`label`);f.className=`vt-consent`;let p=document.createElement(`input`);p.type=`checkbox`,p.required=!0;let m=document.createElement(`span`);m.textContent=d,f.appendChild(p),f.appendChild(m),t.appendChild(f);let h=document.createElement(`div`);h.className=`vt-lead-actions`;let g=document.createElement(`button`);g.type=`button`,g.className=`vt-btn-secondary`,g.textContent=`Back to Chat`,g.addEventListener(`click`,()=>this.closeLeadForm());let _=document.createElement(`button`);return _.type=`submit`,_.className=`vt-btn-primary`,_.textContent=`Submit Enquiry`,h.appendChild(g),h.appendChild(_),t.appendChild(h),e.appendChild(t),e.addEventListener(`submit`,async t=>{t.preventDefault(),this.hideError(),_.disabled=!0,_.textContent=`Submitting…`;try{let t=await this.ensureSession(),n=await this.api.submitLead({conversation_id:t.conversation_id,name:a.value.trim(),email:o.value.trim(),phone:l.value.trim()||void 0,business_name:c.value.trim()||void 0,interested_service:s.value,requirements:u.value.trim(),consent_accepted:p.checked,consent_text:d},t.visitor_token);e.reset(),this.closeLeadForm();let r=n.contact_url?`\n\nYou can also reach us anytime at ${n.contact_url}`:``;this.messages.push({id:0,role:`assistant`,content:`${n.message}${r}`}),this.renderMessages()}catch(e){this.showError(e.message||`Please check your enquiry details and try again.`)}finally{_.disabled=!1,_.textContent=`Submit Enquiry`}}),e}openLeadForm(){this.hideError(),this.messagesEl.hidden=!0,this.leadBarEl.hidden=!0,this.composerWrapEl.hidden=!0,this.leadFormEl.hidden=!1}closeLeadForm(){this.leadFormEl.hidden=!0,this.messagesEl.hidden=!1,this.leadBarEl.hidden=!1,this.composerWrapEl.hidden=!1}async ensureSession(){if(this.session)return this.session;let e=await this.api.startSession(this.config?.chatbot_id||this.chatbotId,window.location.href);if(!e.visitor_token)throw Error(`Missing visitor session token.`);return this.session={chatbot_id:this.config?.chatbot_id||this.chatbotId,conversation_id:e.conversation_id,visitor_token:e.visitor_token},this.saveSession(),this.session}async handleSend(e){let t=(e??this.inputEl.value).trim();if(!t||this.isLoading)return;e||(this.inputEl.value=``),this.hideError(),this.lastFailedText=null;let n=Date.now();this.messages.push({id:n,role:`visitor`,content:t}),this.isLoading=!0,this.sendBtn.disabled=!0,this.renderMessages();try{let e=await this.ensureSession(),r=`msg-${n}-${Math.random().toString(36).slice(2,8)}`,i=await this.api.sendMessage(e.conversation_id,t,r,e.visitor_token);this.messages=this.messages.filter(e=>e.id!==n),this.messages.push(i.visitor_message,i.assistant_message)}catch(e){e.status===401&&this.clearSession(),this.messages=this.messages.filter(e=>e.id!==n),this.lastFailedText=t,this.showError(`Unable to send message. Please try again.`)}finally{this.isLoading=!1,this.sendBtn.disabled=!1,this.renderMessages()}}renderMessages(){if(this.messagesEl.innerHTML=``,this.config?.welcome_message&&this.appendBubble({id:0,role:`assistant`,content:this.config.welcome_message},!1),this.messages.length===0&&(this.config?.suggested_prompts?.length||0)>0){let e=document.createElement(`div`);e.className=`vt-prompts`;for(let t of this.config.suggested_prompts){let n=document.createElement(`button`);n.type=`button`,n.className=`vt-prompt-btn`,n.textContent=t,n.addEventListener(`click`,()=>{this.handleSend(t)}),e.appendChild(n)}this.messagesEl.appendChild(e)}for(let e of this.messages)this.appendBubble(e,e.role===`assistant`&&e.id>0);if(this.isLoading){let e=document.createElement(`div`);e.className=`vt-typing`,e.setAttribute(`aria-label`,`Assistant is typing`),e.innerHTML=`<span class="vt-dot"></span><span class="vt-dot"></span><span class="vt-dot"></span>`,this.messagesEl.appendChild(e)}this.messagesEl.scrollTop=this.messagesEl.scrollHeight}appendBubble(e,t){let n=document.createElement(`div`);n.className=`vt-msg-row vt-msg-row--${e.role}`;let r=document.createElement(`div`);if(r.className=`vt-bubble`,this.renderFormattedText(r,e.content),e.role===`assistant`){let e=document.createElement(`div`);e.className=`vt-assistant-wrap`;let t=document.createElement(`span`);t.className=`vt-bot-badge`,t.textContent=`VT`,t.setAttribute(`aria-hidden`,`true`),e.appendChild(t),e.appendChild(r),n.appendChild(e)}else n.appendChild(r);if(t&&this.session){let t=document.createElement(`div`);t.className=`vt-feedback`;let r=e.feedback!==void 0,i=document.createElement(`button`);i.type=`button`,i.className=`vt-fb-btn`,i.textContent=`Useful`,i.disabled=r,i.setAttribute(`aria-pressed`,(e.feedback===`positive`).toString()),i.addEventListener(`click`,()=>void this.rateMessage(e,`positive`));let a=document.createElement(`button`);if(a.type=`button`,a.className=`vt-fb-btn`,a.textContent=`Not useful`,a.disabled=r,a.setAttribute(`aria-pressed`,(e.feedback===`negative`).toString()),a.addEventListener(`click`,()=>void this.rateMessage(e,`negative`)),t.appendChild(i),t.appendChild(a),n.appendChild(t),e.feedback===`positive`){let e=document.createElement(`div`);e.className=`vt-fb-note`,e.textContent=`Thank you for your feedback! Let us know if you need anything else.`,n.appendChild(e)}else if(e.feedback===`negative`){let e=document.createElement(`div`);if(e.className=`vt-fb-note`,e.textContent=`Sorry that was not useful. Try another question below or retype yours:`,n.appendChild(e),(this.config?.suggested_prompts?.length||0)>0){let e=document.createElement(`div`);e.className=`vt-prompts`;for(let t of this.config.suggested_prompts){let n=document.createElement(`button`);n.type=`button`,n.className=`vt-prompt-btn`,n.textContent=t,n.addEventListener(`click`,()=>{this.handleSend(t)}),e.appendChild(n)}n.appendChild(e)}}}this.messagesEl.appendChild(n)}renderFormattedText(e,t){let n=t.split(/\r?\n/),r=null;for(let t of n){let n=t.trim();if(n===``)r=null;else if(n.startsWith(`- `)||n.startsWith(`• `)){r||(r=document.createElement(`ul`),e.appendChild(r));let t=document.createElement(`li`);this.appendInlineSegments(t,n.slice(2)),r.appendChild(t)}else{r=null;let t=document.createElement(`p`);this.appendInlineSegments(t,n),e.appendChild(t)}}}appendInlineSegments(e,t){let n=t.split(/(\*\*[^*]+\*\*|https?:\/\/[^\s)]+)/g);for(let t of n)if(t){if(t.startsWith(`**`)&&t.endsWith(`**`)&&t.length>4){let n=document.createElement(`strong`);n.textContent=t.slice(2,-2),e.appendChild(n)}else if(/^https?:\/\//.test(t)){let n=document.createElement(`a`);n.href=t,n.target=`_blank`,n.rel=`noopener noreferrer`,n.textContent=t,e.appendChild(n)}else e.appendChild(document.createTextNode(t))}}async rateMessage(e,t){if(this.session&&e.feedback===void 0)try{await this.api.sendFeedback(this.session.conversation_id,e.id,t,this.session.visitor_token),e.feedback=t,this.renderMessages(),t===`negative`&&this.inputEl.focus()}catch{}}showError(e){this.errorEl.innerHTML=``;let t=document.createElement(`span`);if(t.textContent=e,this.errorEl.appendChild(t),this.lastFailedText){let e=document.createElement(`button`);e.type=`button`,e.className=`vt-retry-btn`,e.textContent=`Retry`,e.addEventListener(`click`,()=>{this.lastFailedText&&this.handleSend(this.lastFailedText)}),this.errorEl.appendChild(e)}this.errorEl.hidden=!1}hideError(){this.errorEl.hidden=!0}loadStoredSession(){try{let e=window.localStorage.getItem(this.storageKey);if(!e)return;let t=JSON.parse(e);t?.conversation_id&&t?.visitor_token&&(this.session=t)}catch{this.session=null}}saveSession(){if(this.session)try{window.localStorage.setItem(this.storageKey,JSON.stringify(this.session))}catch{}}clearSession(){this.session=null;try{window.localStorage.removeItem(this.storageKey)}catch{}}};function r(){let e=document.currentScript,t=e?.getAttribute(`data-chatbot-id`)||``,r=e?.getAttribute(`data-api-base`)||``;if(!r&&e?.src)try{r=new URL(e.src).origin}catch{r=window.location.origin}r||=window.location.origin;let i=()=>{document.querySelector(`[data-visiontech-widget="true"]`)||new n(t,r.replace(/\/$/,``)).mount()};document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,i,{once:!0}):i()}r()})();