/* The card is #login: logo, messages, form and links share one readable surface. */
{{#if content.layout == minimal}}
#login{width:100%;max-width:{{content.card.width}}px;margin:0;padding:var(--cm-space) 0}
{{else}}
#login{width:100%;max-width:{{content.card.width}}px;margin:0;padding:var(--cm-card-pad);border-radius:var(--cm-radius-lg);background:var(--cm-color-surface)}
{{#if content.card.style == elevated}}#login{box-shadow:var(--cm-shadow-lg)}{{/if}}
{{#if content.card.style == outlined}}#login{border:1px solid var(--cm-color-border)}{{/if}}
{{#if content.card.style == glass}}#login{background:var(--cm-color-glass);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.35);box-shadow:var(--cm-shadow-lg)}{{/if}}
{{/if}}
{{#if content.layout == side-panel}}
#login{max-width:calc({{content.card.width}}px + 80px);min-height:100vh;display:flex;flex-direction:column;justify-content:center;padding:var(--cm-card-pad) clamp(24px,4vw,48px);border-radius:0;border-top:0;border-bottom:0}
{{/if}}
#login form{margin:0;padding:0;background:none;border:0;box-shadow:none;overflow:visible}
#login form p,#login .user-pass-wrap{margin:0 0 var(--cm-gap)}
#login form p.submit{margin:0;padding:0}
#login form .forgetmenot{float:none;display:flex;align-items:center;gap:8px;min-height:0;margin:0 0 var(--cm-gap)}
@media (prefers-reduced-motion:reduce){
#login form.shake{animation:none}
}
