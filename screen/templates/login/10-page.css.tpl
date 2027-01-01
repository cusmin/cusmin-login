/* Page and layout. Pure CSS: split and side-panel use body::before as the media panel. */
{{root}}{min-height:100vh;height:auto;margin:0;padding:var(--cm-space);box-sizing:border-box;display:flex;flex-direction:column;align-items:center;justify-content:center;background-color:var(--cm-color-background);color:var(--cm-color-text);font-family:var(--cm-font-body);font-weight:var(--cm-weight-body);font-size:var(--cm-font-size);line-height:1.5}
{{root}} *,{{root}} *::before,{{root}} *::after{box-sizing:border-box}
{{#if content.card.align == start}}{{root}}{align-items:flex-start}{{/if}}
{{#if content.card.align == end}}{{root}}{align-items:flex-end}{{/if}}
{{#if content.layout == centered}}
{{root}}{background-image:linear-gradient(var(--cm-bg-overlay),var(--cm-bg-overlay)),var(--cm-bg-image);background-size:cover;background-position:var(--cm-bg-position)}
{{/if}}
{{#if content.layout == full}}
{{root}}{padding:clamp(16px,5vw,72px);background-image:linear-gradient(var(--cm-bg-overlay),var(--cm-bg-overlay)),var(--cm-bg-image);background-size:cover;background-position:var(--cm-bg-position)}
{{#unless has_image}}{{root}}{background-image:linear-gradient(135deg,var(--cm-color-primary),var(--cm-color-accent))}{{/unless}}
{{/if}}
{{#if content.layout == minimal}}
{{root}}{background:var(--cm-color-surface)}
{{/if}}
{{#if content.layout == split}}
{{root}}::before{content:"";position:fixed;top:0;bottom:0;width:{{media_ratio}};background-color:var(--cm-color-primary);background-size:cover;background-position:var(--cm-bg-position);
{{#if content.split.media == brand.background}}background-image:linear-gradient(var(--cm-bg-overlay),var(--cm-bg-overlay)),var(--cm-bg-image){{/if}}
{{#if content.split.media == gradient}}background-image:linear-gradient(135deg,var(--cm-color-primary),var(--cm-color-accent));{{#if content.background.source == own}}{{#if content.background.type == gradient}}background-image:var(--cm-bg-image);{{/if}}{{/if}}{{/if}}
}
{{#if content.split.side == end}}
{{root}}{padding-inline-end:calc({{media_ratio}} + var(--cm-space))}
{{root}}::before{inset-inline-end:0}
{{else}}
{{root}}{padding-inline-start:calc({{media_ratio}} + var(--cm-space))}
{{root}}::before{inset-inline-start:0}
{{/if}}
@media (max-width:782px){
{{root}}{justify-content:flex-start;padding:0 var(--cm-space) var(--cm-space)}
{{root}}::before{position:relative;flex:none;align-self:stretch;width:auto;height:28vh;margin:0 calc(-1 * var(--cm-space)) var(--cm-space)}
}
{{/if}}
{{#if content.layout == side-panel}}
{{root}}{padding:0;justify-content:flex-start;align-items:flex-start;background-image:linear-gradient(var(--cm-bg-overlay),var(--cm-bg-overlay)),var(--cm-bg-image);background-size:cover;background-position:var(--cm-bg-position);background-attachment:fixed}
{{#unless has_image}}{{root}}{background-image:linear-gradient(135deg,var(--cm-color-primary),var(--cm-color-accent))}{{/unless}}
{{#if content.split.side == end}}{{root}}{align-items:flex-end}{{/if}}
{{/if}}
