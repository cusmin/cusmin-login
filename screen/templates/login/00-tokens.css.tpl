/* Brand tokens, fonts and dark mode. Every value comes from the brand kit (see data/vocab.json). */
{{#each fonts}}
@font-face{font-family:"{{family}}";font-style:normal;font-weight:{{weight}};font-display:swap;src:{{url}} format("woff2");unicode-range:{{range}}}
{{/each}}
{{root}}{
{{#each vars}}--cm-{{name}}:{{value}};
{{/each}}}
{{root}}.login{--wp-admin-theme-color:var(--cm-color-primary)}
{{#if dark}}
@media (prefers-color-scheme:dark){
{{root}}{
{{#each dark}}--cm-{{name}}:{{value}};
{{/each}}}
}
{{/if}}
