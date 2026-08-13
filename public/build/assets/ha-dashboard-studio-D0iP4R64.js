function be(){return crypto!=null&&crypto.randomUUID?crypto.randomUUID():`card-${Date.now()}-${Math.random().toString(16).slice(2)}`}function m(c){return JSON.parse(JSON.stringify(c))}function l(c){return String(c??"").replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;")}function h(c){return l(c).replaceAll("'","&#39;")}function E(c,L){const u=c.find(C=>C.entity_id===L);return(u==null?void 0:u.friendly_name)||L}document.addEventListener("DOMContentLoaded",()=>{var G,W,K,X,Q,Y,Z,ee,te,se,ae,ne,ie;const c=document.getElementById("ha-dashboard-studio"),L=document.getElementById("ha-dashboard-studio-data");if(!c||!L)return;const u=JSON.parse(L.textContent||"{}"),C=((G=document.querySelector('meta[name="csrf-token"]'))==null?void 0:G.content)||"",_={preset:u.presetUrl,draft:u.draftUrl,publish:u.publishUrl};let r=m(u.document||{});const H=u.components||[],v=u.entities||[],ce=u.presets||[],b=u.themes||[];N();let g=0,p=null,y=null,S="themes";const n={status:document.querySelector("[data-studio-status]"),title:c.querySelector('[data-field="title"]'),urlPath:c.querySelector('[data-field="url_path"]'),views:c.querySelector("[data-views]"),cards:c.querySelector("[data-cards]"),inspector:c.querySelector("[data-inspector]"),components:c.querySelector("[data-components]"),presets:c.querySelector("[data-presets]"),themes:c.querySelector("[data-themes]"),colors:c.querySelector("[data-colors]"),leftTabs:c.querySelector("[data-left-tabs]"),leftThemes:c.querySelector('[data-pane="themes"]'),leftPresets:c.querySelector('[data-pane="presets"]'),leftComponents:c.querySelector('[data-pane="components"]'),themeName:c.querySelector("[data-theme-name]"),btnDraft:document.querySelector('[data-action="draft"]'),btnPublish:document.querySelector('[data-action="publish"]'),btnAddView:c.querySelector('[data-action="add-view"]'),btnResetColors:c.querySelector('[data-action="reset-colors"]'),canvas:c.querySelector(".ha-dash-canvas")};function N(){if(!r.theme||typeof r.theme!="object"){const e=b[0];r.theme=e?{id:e.id,name:e.name,mode:e.mode||"dark",colors:m(e.colors||{}),ui:m(e.ui||{})}:{id:"custom",name:"Custom",mode:"dark",colors:{},ui:{}}}const t=b.find(e=>e.id===r.theme.id)||b[0];r.theme.colors||(r.theme.colors=m((t==null?void 0:t.colors)||{})),r.theme.ui||(r.theme.ui=m((t==null?void 0:t.ui)||{}))}function f(t,e=!1){n.status&&(n.status.textContent=t||"",n.status.classList.toggle("text-rose-300",e),n.status.classList.toggle("text-emerald-300",!e&&!!t),n.status.classList.toggle("text-surface-400",!t))}function w(){return(!Array.isArray(r.views)||r.views.length===0)&&(r.views=[{id:"home",title:"Home",icon:"mdi:home",cards:[]}]),g>=r.views.length&&(g=0),r.views[g]}function k(t){return H.find(e=>e.id===t)||{id:t,name:t,description:"",defaults:{}}}function q(){var o,d,x,A;const t=((o=r.theme)==null?void 0:o.colors)||{},e=((d=r.theme)==null?void 0:d.ui)||{},s={"--dash-bg0":t.bg0,"--dash-bg1":t.bg1,"--dash-accent":t.accent,"--dash-accent2":t.accent2,"--dash-text":t.text,"--dash-muted":t.muted,"--dash-card":t.card,"--dash-border":t.border,"--dash-glow":t.glow};Object.entries(s).forEach(([j,re])=>{re&&c.style.setProperty(j,re)});const a={modern:'"Segoe UI", "Avenir Next", ui-sans-serif, system-ui, sans-serif',serif:'"Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif',mono:'"Cascadia Mono", "JetBrains Mono", ui-monospace, Consolas, monospace',display:'"Segoe UI Variable Display", "Trebuchet MS", "Avenir Next", sans-serif'}[e.font||"modern"];c.style.setProperty("--dash-font",a||'"Segoe UI", sans-serif');const i={sharp:"0.45rem",soft:"1.15rem",pill:"1.75rem"}[e.radius||"soft"];if(c.style.setProperty("--dash-radius-card",i||"1.15rem"),n.canvas&&(n.canvas.dataset.uiLayout=e.layout||"hero",n.canvas.dataset.uiCard=e.card||"tile",n.canvas.dataset.uiDensity=e.density||"cozy",n.canvas.dataset.uiHeader=e.header||"clock_weather",n.canvas.dataset.uiGradient=e.gradient||"diagonal",n.canvas.dataset.uiShape=e.shape||"rect",n.canvas.dataset.uiMode=((x=r.theme)==null?void 0:x.mode)||"dark"),n.themeName){const j=[((A=r.theme)==null?void 0:A.name)||"Theme",e.shape||e.card,e.layout].filter(Boolean);n.themeName.textContent=j.join(" · ")}}function oe(t){const e=b.find(s=>s.id===t);e&&(r.theme={id:e.id,name:e.name,mode:e.mode||"dark",colors:m(e.colors),ui:m(e.ui||{})},P(),U(),q(),T(),f(`Preview: “${e.name}” — layout/icons/cards changed. Save or Publish when ready.`))}function O(){if(!n.leftTabs)return;const t=[["themes","Themes"],["presets","Layouts"],["components","Components"]];n.leftTabs.innerHTML=t.map(([e,s])=>`
            <button type="button" class="ha-dash-view-tab ${S===e?"is-active":""}" data-left-tab="${e}">${s}</button>
        `).join(""),n.leftThemes&&n.leftThemes.classList.toggle("hidden",S!=="themes"),n.leftPresets&&n.leftPresets.classList.toggle("hidden",S!=="presets"),n.leftComponents&&n.leftComponents.classList.toggle("hidden",S!=="components")}function P(){var e;if(!n.themes)return;const t=(e=r.theme)==null?void 0:e.id;n.themes.innerHTML=b.map(s=>{const a=s.swatches||["#111","#222","#999"],i=s.ui||{};return`
            <button type="button" class="ha-theme-card ${s.id===t?"is-active":""}" data-theme="${s.id}">
                <div class="ha-theme-preview" data-preview-layout="${h(i.layout||"hero")}" style="--swatch-a:${a[0]};--swatch-b:${a[1]};--swatch-c:${a[2]}"></div>
                <div class="ha-theme-meta">
                    <div>
                        <strong>${l(s.name)}</strong>
                        <small>${l(s.description)}</small>
                    </div>
                    <span class="ha-theme-badge">${l(i.layout||s.mode||"ui")}</span>
                </div>
            </button>`}).join("")}function U(){var s;if(!n.colors)return;const t=((s=r.theme)==null?void 0:s.colors)||{},e=[["bg0","Background"],["bg1","Surface"],["accent","Accent"],["accent2","Accent 2"],["text","Text"],["muted","Muted"]];n.colors.innerHTML=`
            <div class="ha-color-grid">
                ${e.map(([a,i])=>`
                    <label class="ha-color-field">
                        ${i}
                        <input type="color" data-color-key="${a}" value="${h(le(t[a]))}">
                    </label>
                `).join("")}
            </div>
        `}function le(t){return t&&String(t).startsWith("#")?t:"#38bdf8"}function de(){n.presets&&(n.presets.innerHTML=ce.map(t=>`
            <button type="button" class="ha-dash-chip" data-preset="${t.id}">
                <strong>${l(t.name)}</strong>
                <small>${l(t.description)}</small>
            </button>
        `).join(""))}function ue(){n.components&&(n.components.innerHTML=H.map(t=>`
            <button type="button" class="ha-dash-chip" draggable="true" data-component="${t.id}">
                <strong>${l(t.name)}</strong>
                <small>${l(t.category)} · ${l(t.description)}</small>
            </button>
        `).join(""))}function z(){n.views&&(n.views.innerHTML=r.views.map((t,e)=>`
            <button type="button" class="ha-dash-view-tab ${e===g?"is-active":""}" data-view-index="${e}">
                ${l(t.title||`View ${e+1}`)}
            </button>
        `).join(""))}function M(t){const e=v.find(a=>a.entity_id===t),s=`${t} ${(e==null?void 0:e.friendly_name)||""} ${(e==null?void 0:e.domain)||""}`.toLowerCase();return s.includes("مكيف")||s.includes("a_c")||s.includes("a/c")||/\bac\b/.test(s)||s.includes("climate")?"❄️":s.includes("fan")||s.includes("fläkt")?"🌀":s.includes("playstation")||s.includes("ps5")||s.includes("ps4")?"🎮":s.includes("tv")||s.includes("television")?"📺":s.includes("speaker")||s.includes("media")?"🎵":s.includes("dator")||s.includes("computer")||/\bpc\b/.test(s)||s.includes("monitor")?"🖥️":s.includes("bath")||s.includes("shower")?"🚿":s.includes("lock")?"🔒":s.includes("cover")||s.includes("curtain")||s.includes("blind")?"🪟":s.includes("lamp")||s.includes("light")||s.includes("lampa")||(e==null?void 0:e.domain)==="light"?"💡":(e==null?void 0:e.domain)==="switch"?"⏻":(e==null?void 0:e.domain)==="scene"?"🎨":"⌂"}function pe(t){var d;const e=t.config||{},s=Array.isArray(e.entities)?e.entities:[],a=new Date,i=a.toLocaleTimeString([],{hour:"2-digit",minute:"2-digit"}),o=a.toLocaleDateString([],{weekday:"long",day:"numeric",month:"short"});switch(t.component){case"welcome":return`
                    <div class="ha-preview-hero ha-preview-hero-rich">
                        <div class="ha-preview-clock">${l(i)}</div>
                        <div class="ha-preview-date">${l(o)}</div>
                        <div class="eyebrow">${l(((d=r.theme)==null?void 0:d.name)||"Theme")}</div>
                        <h3>${l(e.title||r.title||"Welcome")}</h3>
                        <p>${l(e.subtitle||"Good day")}</p>
                    </div>`;case"section_header":return`<div class="ha-preview-hero"><h3 style="font-size:1.05rem">${l(e.title||"Section")}</h3></div>`;case"markdown":return`<p style="color:var(--dash-muted);font-size:0.85rem;white-space:pre-wrap">${l(e.content||"")}</p>`;case"lights":case"entities":case"climate_switches":case"glance":case"scene_row":return V(s,t.component==="climate_switches"?8:6);case"weather":return`
                    <div class="ha-preview-weather">
                        <div>
                            <div class="temp">24°</div>
                            <div style="color:var(--dash-muted);font-size:0.8rem">Partly cloudy · 60%</div>
                            <div style="color:var(--dash-muted);font-size:0.72rem;margin-top:0.25rem">${l(e.entity||"weather")}</div>
                        </div>
                        <div class="ha-preview-weather-ico">⛅</div>
                    </div>`;case"media":return`
                    <div class="ha-preview-media">
                        <div class="ha-preview-album"></div>
                        <div>
                            <div style="font-weight:600">${l(E(v,e.entity)||"Media")}</div>
                            <div style="color:var(--dash-muted);font-size:0.75rem;margin-top:0.2rem">▶ Playing now</div>
                        </div>
                    </div>`;case"button":return V(e.entity?[e.entity]:[],1);default:return`<p style="color:var(--dash-muted);font-size:0.8rem">${l(k(t.component).description)}</p>`}}function me(t){var s,a;const e=((a=(s=r.theme)==null?void 0:s.ui)==null?void 0:a.layout)||"hero";return e==="dense"&&["lights","climate_switches","glance"].includes(t)?!1:e==="list"||e==="minimal"?!0:["welcome","section_header","markdown","media","weather"].includes(t)}function V(t,e=6){var i;const s=((i=r.theme)==null?void 0:i.ui)||{},a=s.shape||(s.card==="entities"?"list":s.vertical?"block":"rect");return`<div class="ha-preview-tiles shape-${h(a)} is-${h(s.density||"cozy")}">${t.slice(0,e).map(o=>{var x;const d=(((x=v.find(A=>A.entity_id===o))==null?void 0:x.state)||"")==="on";return a==="list"?`<div class="ha-preview-row ${d?"is-on":""}">
                        <span class="ha-preview-tile-ico">${M(o)}</span>
                        <span style="font-size:0.82rem;flex:1">${l(E(v,o))}</span>
                        <span class="ha-preview-toggle ${d?"is-on":""}"></span>
                    </div>`:a==="circle"||a==="chip"?`<button type="button" class="ha-preview-circle ${d?"is-on":""}" tabindex="-1">
                        <span class="ha-preview-tile-ico">${M(o)}</span>
                        <span class="name">${l(E(v,o).split(" ").slice(0,2).join(" "))}</span>
                    </button>`:`
                    <div class="ha-preview-tile ${d?"is-on":""} shape-${h(a)}">
                        <span class="ha-preview-tile-ico">${M(o)}</span>
                        <div>
                            <div class="name">${l(E(v,o))}</div>
                            <div class="state">${d?"On":"Off"}</div>
                        </div>
                    </div>`}).join("")||'<p style="color:var(--dash-muted);font-size:0.8rem">Select entities in the inspector.</p>'}</div>`}function T(){const t=w(),e=Array.isArray(t.cards)?t.cards:[];n.cards&&(e.length===0?n.cards.innerHTML=`
                <div class="ha-dash-cards-grid">
                    <div class="ha-dash-drop" data-drop-zone>
                        Pick a theme, then drag components — they appear side by side.
                    </div>
                </div>`:n.cards.innerHTML=`
                <div class="ha-dash-cards-grid">
                    ${e.map((s,a)=>{const i=k(s.component);return`
                            <div class="ha-dash-card ${me(s.component)?"span-2":""} ${p===s.id?"is-selected":""}"
                                draggable="true"
                                data-card-id="${s.id}"
                                data-card-index="${a}">
                                <div class="ha-card-top">
                                    <span class="kind">${l(i.name)}</span>
                                    <button type="button" class="remove" data-remove-card="${s.id}">Remove</button>
                                </div>
                                ${pe(s)}
                            </div>`}).join("")}
                    <div class="ha-dash-drop" data-drop-zone>Drop beside / below to add</div>
                </div>`,ve())}function D(){if(!n.inspector)return;const e=(w().cards||[]).find(d=>d.id===p);if(!e){n.inspector.innerHTML=`
                <div class="space-y-3">
                    <p class="text-sm text-surface-300">Live preview uses your selected theme.</p>
                    <p class="text-xs text-surface-500">Click a card to edit titles and entities. Colors update the canvas instantly.</p>
                </div>`;return}const s=k(e.component),a=e.config||{},i=["entities","lights","climate_switches","glance","scene_row"].includes(e.component),o=["weather","button","media"].includes(e.component);if(n.inspector.innerHTML=`
            <div class="space-y-3">
                <div>
                    <p class="text-[10px] uppercase text-surface-500">Component</p>
                    <p class="text-sm text-white font-medium">${l(s.name)}</p>
                </div>
                ${["welcome","section_header","entities","lights","climate_switches","glance","scene_row"].includes(e.component)?`
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Title</span>
                        <input class="input-dark w-full mt-1 text-sm" data-inspect="title" value="${h(a.title||a.name||"")}">
                    </label>`:""}
                ${e.component==="welcome"?`
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Subtitle</span>
                        <input class="input-dark w-full mt-1 text-sm" data-inspect="subtitle" value="${h(a.subtitle||"")}">
                    </label>`:""}
                ${e.component==="markdown"?`
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Markdown</span>
                        <textarea class="input-dark w-full mt-1 text-sm min-h-[120px]" data-inspect="content">${l(a.content||"")}</textarea>
                    </label>`:""}
                ${e.component==="button"?`
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Button name</span>
                        <input class="input-dark w-full mt-1 text-sm" data-inspect="name" value="${h(a.name||"")}">
                    </label>
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Icon</span>
                        <input class="input-dark w-full mt-1 text-sm" data-inspect="icon" value="${h(a.icon||"mdi:power")}">
                    </label>`:""}
                ${o?`
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Entity</span>
                        <select class="input-dark w-full mt-1 text-sm" data-inspect="entity">
                            <option value="">Select…</option>
                            ${v.map(d=>`<option value="${h(d.entity_id)}">${l(d.friendly_name)}</option>`).join("")}
                        </select>
                    </label>`:""}
                ${i?`
                    <label class="block">
                        <span class="text-[11px] text-surface-400">Entities</span>
                        <select class="input-dark w-full mt-1 text-sm min-h-[180px]" data-inspect="entities" multiple>
                            ${v.map(d=>{const x=(a.entities||[]).includes(d.entity_id)?"selected":"";return`<option value="${h(d.entity_id)}" ${x}>${l(d.friendly_name)}</option>`}).join("")}
                        </select>
                    </label>`:""}
            </div>`,o){const d=n.inspector.querySelector('[data-inspect="entity"]');d&&(d.value=a.entity||"")}}function he(){n.title&&(n.title.value=r.title||""),n.urlPath&&(n.urlPath.value=r.url_path||"")}function $(){N(),q(),he(),O(),P(),U(),de(),ue(),z(),T(),D()}function B(t,e=null){const s=k(t),a={id:be(),component:t,config:m(s.defaults||{})},i=w();Array.isArray(i.cards)||(i.cards=[]),e===null||e<0||e>i.cards.length?i.cards.push(a):i.cards.splice(e,0,a),p=a.id,$(),f(`Added ${s.name}`)}function fe(t,e){var i;const s=w();if(!((i=s.cards)!=null&&i[t]))return;const[a]=s.cards.splice(t,1);e>t&&(e-=1),s.cards.splice(Math.max(0,e),0,a),$()}function ve(){var t,e,s;(t=n.cards)==null||t.querySelectorAll("[data-card-id]").forEach(a=>{a.addEventListener("dragstart",i=>{y={type:"reorder",fromIndex:Number(a.dataset.cardIndex)},a.classList.add("is-dragging"),i.dataTransfer.effectAllowed="move"}),a.addEventListener("dragend",()=>{a.classList.remove("is-dragging"),y=null}),a.addEventListener("click",i=>{i.target.closest("[data-remove-card]")||(p=a.dataset.cardId,D(),n.cards.querySelectorAll(".ha-dash-card").forEach(o=>{o.classList.toggle("is-selected",o.dataset.cardId===p)}))}),a.addEventListener("dragover",i=>i.preventDefault()),a.addEventListener("drop",i=>{i.preventDefault(),R(Number(a.dataset.cardIndex))})}),(e=n.cards)==null||e.querySelectorAll("[data-drop-zone]").forEach(a=>{a.addEventListener("dragover",i=>{i.preventDefault(),a.classList.add("is-over")}),a.addEventListener("dragleave",()=>a.classList.remove("is-over")),a.addEventListener("drop",i=>{var o;i.preventDefault(),a.classList.remove("is-over"),R(((o=w().cards)==null?void 0:o.length)??0)})}),(s=n.cards)==null||s.querySelectorAll("[data-remove-card]").forEach(a=>{a.addEventListener("click",()=>{const i=a.getAttribute("data-remove-card"),o=w();o.cards=(o.cards||[]).filter(d=>d.id!==i),p===i&&(p=null),$()})})}function R(t){y&&(y.type==="component"&&B(y.componentId,t),y.type==="reorder"&&fe(y.fromIndex,t))}async function J(t,e){const s=await fetch(t,{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/json","X-CSRF-TOKEN":C},body:JSON.stringify(e)}),a=await s.json().catch(()=>({}));if(!s.ok)throw new Error(a.message||a.error||`Request failed (${s.status})`);return a}async function ye(t){const e=m(r.theme);f("Loading layout…");try{r=(await J(_.preset,{preset:t})).document,r.theme=e,g=0,p=null,$(),f(`Layout “${t}” applied with your current theme`)}catch(s){f(s.message,!0)}}async function F(t){var s,a;r.title=((s=n.title)==null?void 0:s.value)||r.title,r.url_path=((a=n.urlPath)==null?void 0:a.value)||r.url_path;const e=t==="publish"?_.publish:_.draft;f(t==="publish"?"Publishing to Home Assistant…":"Saving…");try{const i=await J(e,{document:r}),o=i.message+(i.url_path?` · /${i.url_path}`:"");f(o),window.haAiToast&&window.haAiToast(i.message)}catch(i){f(i.message,!0),window.haAiToast&&window.haAiToast(i.message,"error")}}(W=n.leftTabs)==null||W.addEventListener("click",t=>{const e=t.target.closest("[data-left-tab]");e&&(S=e.dataset.leftTab,O())}),(K=n.themes)==null||K.addEventListener("click",t=>{const e=t.target.closest("[data-theme]");e&&oe(e.dataset.theme)}),(X=n.colors)==null||X.addEventListener("input",t=>{var a;const e=t.target.closest("[data-color-key]");if(!e)return;const s=e.dataset.colorKey;r.theme.colors[s]=e.value,s==="accent"&&(r.theme.colors.border=I(e.value,.32),r.theme.colors.glow=I(e.value,.2)),s==="bg1"&&(r.theme.colors.card=I(e.value,.78)),r.theme.name=`${((a=r.theme.name)==null?void 0:a.replace(/ \(custom\)$/,""))||"Theme"} (custom)`,q(),P()}),(Q=n.btnResetColors)==null||Q.addEventListener("click",()=>{const t=b.find(e=>{var s;return e.id===((s=r.theme)==null?void 0:s.id)})||b[0];t&&(r.theme={id:t.id,name:t.name,mode:t.mode||"dark",colors:m(t.colors),ui:m(t.ui||{})},$(),f(`Reset colors to ${t.name}`))}),(Y=n.presets)==null||Y.addEventListener("click",t=>{const e=t.target.closest("[data-preset]");e&&ye(e.dataset.preset)}),(Z=n.components)==null||Z.addEventListener("dragstart",t=>{const e=t.target.closest("[data-component]");e&&(y={type:"component",componentId:e.dataset.component},t.dataTransfer.effectAllowed="copy")}),(ee=n.components)==null||ee.addEventListener("click",t=>{const e=t.target.closest("[data-component]");e&&B(e.dataset.component)}),(te=n.views)==null||te.addEventListener("click",t=>{const e=t.target.closest("[data-view-index]");e&&(g=Number(e.dataset.viewIndex),p=null,z(),T(),D())}),(se=n.btnAddView)==null||se.addEventListener("click",()=>{var e;const t=(((e=r.views)==null?void 0:e.length)||0)+1;r.views.push({id:`view-${t}`,title:`View ${t}`,icon:"mdi:view-dashboard",cards:[]}),g=r.views.length-1,p=null,$()}),(ae=n.inspector)==null||ae.addEventListener("input",t=>{const e=t.target.getAttribute("data-inspect");if(!e)return;const s=(w().cards||[]).find(a=>a.id===p);s&&(s.config=s.config||{},e==="entities"?s.config.entities=Array.from(t.target.selectedOptions).map(a=>a.value):s.config[e]=t.target.value,T())}),(ne=n.btnDraft)==null||ne.addEventListener("click",()=>F("draft")),(ie=n.btnPublish)==null||ie.addEventListener("click",()=>F("publish"));function I(t,e){const s=String(t||"").replace("#","");if(s.length!==6)return`rgba(56,189,248,${e})`;const a=parseInt(s.slice(0,2),16),i=parseInt(s.slice(2,4),16),o=parseInt(s.slice(4,6),16);return`rgba(${a},${i},${o},${e})`}$(),f("Choose a theme, customize, then Publish.")});
