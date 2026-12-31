/* Logo, texts, messages, links, language switcher, interim login and link toggles. */
{{#if content.logo.source == none}}#login .wp-login-logo{display:none}{{/if}}
{{#if content.logo.source == brand}}
{{#if has_logo}}
#login .wp-login-logo a{width:100%;height:{{content.logo.height}}px;margin:0 0 var(--cm-space);background-image:var(--cm-logo);background-size:contain;background-position:center}
{{else}}
#login .wp-login-logo a{width:auto;max-width:100%;height:auto;margin:0 0 var(--cm-space);background:none;text-indent:0;overflow:visible;white-space:normal;overflow-wrap:anywhere;font-family:var(--cm-font-heading);font-weight:var(--cm-weight-heading);font-size:max(16px,min(calc({{content.logo.height}}px * .43),11vw));line-height:1.2;color:var(--cm-color-text)}
{{/if}}
{{/if}}
#login .cm-intro{margin:0 0 var(--cm-space);text-align:center}
#login .cm-intro p{margin:0;color:var(--cm-color-muted-text)}
#login .cm-intro .cm-heading{margin:0 0 4px;font-family:var(--cm-font-heading);font-weight:var(--cm-weight-heading);font-size:1.375em;line-height:1.25;color:var(--cm-color-text)}
#login a{color:var(--cm-color-link)}
#login :is(.message,.notice,.success){margin:0 0 var(--cm-gap);padding:10px 14px;border:0;border-inline-start:4px solid var(--cm-color-primary);border-radius:var(--cm-radius-sm);background:var(--cm-color-primary-soft);box-shadow:none;color:var(--cm-color-text)}
#login :is(.message,.notice,.success) p{margin:0;font-size:.875em}
#login :is(.notice-error,#login_error){border-inline-start-color:var(--cm-color-danger);background:var(--cm-color-danger-soft)}
#login :is(.notice-success,.success){border-inline-start-color:var(--cm-color-success);background:var(--cm-color-success-soft)}
#login :is(#nav,#backtoblog){margin:var(--cm-gap) 0 0;padding:0;text-align:center;font-size:.875em}
#login #nav a{color:var(--cm-color-link);text-decoration:none}
#login #backtoblog a{color:var(--cm-color-muted-text);text-decoration:none}
#login :is(#nav,#backtoblog) a:hover{text-decoration:underline}
{{root}} a:focus{box-shadow:0 0 0 2px var(--cm-color-focus);outline:2px solid transparent;border-radius:2px}
{{root}} :is(.privacy-policy-page-link,.cm-footer){width:auto;margin:var(--cm-space) 0 0;text-align:center;font-size:.8125em;color:var(--cm-color-muted-text)}
{{root}} .privacy-policy-page-link a{color:var(--cm-color-link)}
{{root}} .language-switcher{margin:var(--cm-space) 0 0;padding:0}
{{root}} .language-switcher label{color:var(--cm-color-text)}
{{root}} .language-switcher :is(select,.button){min-height:40px;border-radius:var(--cm-radius-md)}
{{#unless content.layout == split}}{{#unless content.layout == minimal}}
{{root}} :is(.privacy-policy-page-link a,.cm-footer){display:inline-block;padding:4px 12px;border-radius:var(--cm-radius-pill);background:var(--cm-color-glass)}
{{root}} .language-switcher #language-switcher{padding:8px 12px;border-radius:var(--cm-radius-md);background:var(--cm-color-glass)}
{{/unless}}{{/unless}}
#login [hidden],{{root}} .cm-footer[hidden]{display:none}
{{root}}.interim-login{min-height:0;display:block;padding:var(--cm-space);background:var(--cm-color-surface)}
{{root}}.interim-login::before{display:none}
.interim-login #login{max-width:none;min-height:0;padding:0;background:none;border:0;box-shadow:none;backdrop-filter:none}
{{#unless content.links.back_to_site}}#backtoblog{display:none}{{/unless}}
{{#unless content.links.lost_password}}.wp-login-lost-password{display:none}{{/unless}}
{{#unless content.links.register}}#nav a[href*="action=register"]{display:none}{{/unless}}
{{#unless content.links.privacy}}{{root}} .privacy-policy-page-link{display:none}{{/unless}}
{{#unless content.links.language_switcher}}{{root}} .language-switcher{display:none}{{/unless}}
/* Classic: WordPress's own arrangement in your colors. The logo sits above, only the form is a card, links below. */
{{#if content.layout == classic}}
{{root}}{justify-content:flex-start;padding-top:max(var(--cm-space),8vh);background-image:linear-gradient(var(--cm-bg-overlay),var(--cm-bg-overlay)),var(--cm-bg-image);background-size:cover;background-position:var(--cm-bg-position);background-attachment:fixed}
#login{max-width:{{content.card.width}}px;padding:0;border:0;border-radius:0;background:none;box-shadow:none;-webkit-backdrop-filter:none;backdrop-filter:none}
#login form{padding:26px 24px;border-radius:var(--cm-radius-lg);background:var(--cm-color-surface)}
{{#if content.card.style == elevated}}#login form{box-shadow:var(--cm-shadow-lg)}{{/if}}
{{#if content.card.style == outlined}}#login form{border:1px solid var(--cm-color-border)}{{/if}}
{{#if content.card.style == glass}}#login form{background:var(--cm-color-glass);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.35)}{{/if}}
#login label{font-weight:var(--cm-weight-body)}
#login :is(.input,input[type=text],input[type=password],input[type=email]){min-height:40px}
#login .wp-hide-pw{width:40px;height:40px;min-height:40px}
#login .button-primary{min-height:40px;padding:0 16px;font-size:.875em;font-weight:var(--cm-weight-body)}
#login #nav:not(:has(a)){display:none}
{{#if content.button.width == auto}}
#login form .forgetmenot{float:inline-start;min-height:40px;margin:0;display:flex;align-items:center}
#login form p.submit{float:inline-end}
#login form::after{content:"";display:table;clear:both}
{{/if}}
#login :is(#nav,#backtoblog){width:fit-content;margin:var(--cm-gap) auto 0;padding:6px 12px;border-radius:var(--cm-radius-pill);background:var(--cm-color-glass)}
{{#if content.links.box_color}}#login :is(#nav,#backtoblog){background:{{content.links.box_color}}}{{/if}}
{{#unless content.links.box}}#login :is(#nav,#backtoblog){padding:0;background:none}{{/unless}}
{{#if content.links.box_color}}#login #nav a{color:var(--cm-color-primary)}#login #backtoblog a{color:var(--cm-color-muted)}{{else}}{{#unless content.links.box}}#login #nav a{color:var(--cm-color-primary)}#login #backtoblog a{color:var(--cm-color-muted)}{{/unless}}{{/if}}
{{/if}}
/* The links under the form ("Lost your password?", "Register", "Back to site") in this screen's own colors, in every layout. */
{{#if content.links.color}}#login :is(#nav,#backtoblog) a{color:{{content.links.color}}}{{/if}}
{{#if content.links.hover_color}}#login :is(#nav,#backtoblog) a:is(:hover,:focus){color:{{content.links.hover_color}}}{{/if}}
