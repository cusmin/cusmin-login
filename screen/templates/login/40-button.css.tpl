/* Buttons. Text colors are moved to reach 4.5:1 (color-button-text on primary, color-link on the card). */
#login .button-primary{float:none;min-height:46px;padding:0 22px;font-family:var(--cm-font-body);font-size:1em;font-weight:var(--cm-weight-strong);line-height:1.2;text-shadow:none;box-shadow:none;border-radius:var(--cm-radius-md);
{{#if content.button.width == full}}width:100%;{{else}}width:auto;{{/if}}
{{#if content.button.style == filled}}background:var(--cm-color-primary);border:1px solid var(--cm-color-primary);color:var(--cm-color-button-text){{/if}}
{{#if content.button.style == outline}}background:transparent;border:1px solid var(--cm-color-link);color:var(--cm-color-link){{/if}}
{{#if content.button.style == soft}}background:var(--cm-color-primary-soft);border:1px solid transparent;color:var(--cm-color-link){{/if}}
}
{{#if content.button.style == filled}}
#login .button-primary:hover{background:var(--cm-color-primary-hover);border-color:var(--cm-color-primary-hover);color:var(--cm-color-button-text)}
{{else}}
#login .button-primary:hover{background:var(--cm-color-primary-soft);border-color:var(--cm-color-link);color:var(--cm-color-link)}
{{/if}}
#login .button-primary:focus{box-shadow:0 0 0 3px var(--cm-color-focus);outline:2px solid transparent}
#login .button-secondary:not(.wp-hide-pw){min-height:40px;border-color:var(--cm-color-link);border-radius:var(--cm-radius-md);background:transparent;color:var(--cm-color-link)}
