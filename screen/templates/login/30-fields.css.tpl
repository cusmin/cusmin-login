/* Labels and fields. 16px text so phones do not zoom; 46px targets. */
#login label{display:inline-block;margin:0 0 6px;line-height:1.4;font-weight:var(--cm-weight-strong);
{{#if content.fields.label == small}}font-size:.8125em;letter-spacing:.02em;color:var(--cm-color-muted-text){{else}}font-size:.9375em;color:var(--cm-color-text){{/if}}
}
#login .forgetmenot label{margin:0;font-size:.875em;font-weight:var(--cm-weight-body);letter-spacing:0;color:var(--cm-color-text)}
#login :is(.input,input[type=text],input[type=password],input[type=email]){width:100%;min-height:46px;margin:0;padding:var(--cm-field-y) var(--cm-field-x);font-family:var(--cm-font-body);font-size:16px;line-height:1.4;color:var(--cm-color-text);box-shadow:none;
{{#if content.fields.style == filled}}background:var(--cm-color-field);border:1px solid transparent;border-radius:var(--cm-radius-md){{/if}}
{{#if content.fields.style == underline}}background:transparent;border:0;border-bottom:2px solid var(--cm-color-border);border-radius:0;padding-inline:0{{/if}}
{{#if content.fields.style == outlined}}background:var(--cm-color-surface);border:1px solid var(--cm-color-border);border-radius:var(--cm-radius-md){{/if}}
}
{{#if content.fields.text_color}}#login :is(.input,input[type=text],input[type=password],input[type=email]){color:{{content.fields.text_color}}}{{/if}}
{{#if content.fields.background_color}}#login :is(.input,input[type=text],input[type=password],input[type=email]){background-color:{{content.fields.background_color}}}{{/if}}
#login :is(.input,input[type=text],input[type=password],input[type=email]):focus{border-color:var(--cm-color-primary);outline:2px solid transparent;
{{#if content.fields.style == underline}}box-shadow:0 1px 0 0 var(--cm-color-primary){{else}}box-shadow:0 0 0 3px var(--cm-color-focus){{/if}}
}
#login input.password-input{padding-inline-end:46px;font-family:var(--cm-font-body)}
#login .wp-hide-pw{width:46px;height:46px;min-height:46px;top:0;right:auto;inset-inline-end:0;color:var(--cm-color-muted-text);border-radius:var(--cm-radius-md)}
#login .wp-hide-pw:focus{border-color:var(--cm-color-primary);box-shadow:0 0 0 3px var(--cm-color-focus)}
#login input[type=checkbox]{appearance:auto;accent-color:var(--cm-color-primary);border:0;box-shadow:none}
#login input[type=checkbox]::before{content:none}
