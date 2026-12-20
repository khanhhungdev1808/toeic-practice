<script setup lang="ts">
// Cảnh Vịnh Hạ Long động (SVG vẽ bằng code + animation CSS), lấy từ giao diện toeicmaster.
// Có nút đổi ngày/đêm và tạm dừng chuyển động. Biến màu CSS (--zenith, --tide...) đổi theo data-night.
import { ref } from 'vue'
import { MapPin, Moon, Pause, Play, Sun } from 'lucide-vue-next'

defineProps<{ poster?: boolean }>()
const night = ref(false)
const paused = ref(false)
</script>

<template>
  <div class="hl-scene" :data-night="night" :data-paused="paused" :data-poster="poster || undefined">
    <div class="hl-art"><svg aria-hidden="true" class="hl-bay" viewBox="0 0 960 660" fill="none"><defs><linearGradient id="bay-sky" x2="0" y2="1"><stop stop-color="var(--zenith)"></stop><stop offset=".52" stop-color="var(--haze)"></stop><stop offset="1" stop-color="var(--horizon)"></stop></linearGradient><linearGradient id="bay-water" x2=".1" y2="1"><stop stop-color="var(--surf)"></stop><stop offset=".52" stop-color="var(--tide)"></stop><stop offset="1" stop-color="var(--deep)"></stop></linearGradient><linearGradient id="bay-cliff" x2=".36" y2="1"><stop stop-color="var(--ridge)"></stop><stop offset=".55" stop-color="var(--cliff)"></stop><stop offset="1" stop-color="var(--inlet)"></stop></linearGradient><linearGradient id="bay-sun" x2="0" y2="1"><stop stop-color="var(--sun-top)"></stop><stop offset="1" stop-color="var(--sun-bottom)"></stop></linearGradient><linearGradient id="bay-silk" x2=".9" y2=".25"><stop stop-color="#ffaf47"></stop><stop offset=".45" stop-color="#f96331"></stop><stop offset="1" stop-color="#c53725"></stop></linearGradient><g id="bay-karst"><path fill="url(#bay-cliff)" d="M0 310l17-26 4-25 16-15 9-43 10-12 8-56 13-21 4-48 19-22 7-26 20-3 14-12 12 2 10 10 18 3 5 10 13-1 13 29 6 46 12 31-5 40 9 30 7 43 25 29 8 24 37 13Z"></path><path fill="var(--fern)" d="m8 298 9-14 4-25 16-15 9-43 10-12 8-56 13-21 4-48 19-22 7-26 20-3 14-12 12 2 10 10 18 3 5 10 13-1 13 29-23-13-13 5-4 17-14-10-11 25-7-5-20 32-14 12-8 47-17 20-7 28-10 9-11 40-2-16-19 36Z"></path><path fill="var(--moss)" d="m82 69 18-27 7-26 21-3 13-11 11 3-19 17-13 26-9-4-10 18-7 26-10 8zm-19 83 8-22 8-9-5 31-9 24-8 5zm79-113 7-22 8 3-6 23-12 14zm-95 164 9-10-5 30-13 16z"></path><path fill="var(--ridge)" d="m122 94 13-23-12 62-17 66 6-62zm32-18 19-29-14 67-17 29 5-37zm34 3 9 57-7 39-12-60zm-52 85-14 73-12 11zm-49 47-10 49-22 27z"></path><path fill="var(--inlet)" opacity=".68" d="m98 288 35-112-8 86 19-26 27-103-8 87 15-41 1 57 19-20 8-86 15 73 12 20 5 38 31 34 35 15H50l10-24 11 5 18-32Z"></path><path fill="var(--cliff)" d="M-9 310q5-14 17-12 2-20 29-18 7-27 33-19 12-19 34-1 30-4 38 23 13-13 37-2 9-28 41-25 8-19 27-11 14 1 16 22 12 5 16 21 28-2 37 22Z"></path><path fill="var(--inlet)" d="M-16 310q11-9 44-7 18-23 68-12 12-7 24-2 13-19 44 3 11-8 28-4 19-22 51-9 21-1 34 19 26-5 49 12Z"></path><path fill="var(--fern)" d="M45 258q9-16 25-8 13-13 27-2l-25-2 14 8-16-2zm-25-6 2-10 13-10 12 4-12 1zm81-233q9-21 22-12l14-7 16 3-24 6-11 9z"></path></g><g id="bay-bird" fill="var(--bird)"><path d="M-24-11Q-7-10 0-1 7-11 26-8 11-7 0 5-9-7-24-11Z"></path></g><path id="bay-glint" d="M0-8Q0 0 7 0 0 0 0 9 0 0-7 0 0 0 0-8" fill="#fffbd1"></path><g id="bay-pines"><path fill="var(--inlet)" d="m4 123 34-35 9-44 6-2-4 36 17-12 9-30 4 2-4 24 30-25-22 30-32 23-17 33z"></path><path fill="var(--cliff)" d="M1 61Q0 46 14 46q-5-9 16-13 18-22 37-6 26-5 27 16 18 7 11 20L68 57 48 68l-22-9zM61 24q3-15 25-11 14-21 35-7 20 1 27 22l-29-6-14 10z"></path><path fill="var(--fern)" d="M2 56q13-17 34-10 14-14 38-6l-32-1-9 10zm64-36 22-7 13-9 23 7-20-2-17 10z"></path></g><g id="bay-sail"><path fill="#a2332c" d="M0 0Q-55 18-92 72q21 45 12 117l112-8Q0 117 0 0"></path><path fill="url(#bay-silk)" d="M0 0Q-69 28-104 70q25 46 15 117L0 181Z"></path><path fill="#ffbc5c" opacity=".5" d="M0 0Q-61 37-91 73q14 39 10 103l-8 11q8-70-15-117Q-66 23 0 0Z"></path><path stroke="#992e23" stroke-width="2.6" d="m-102 70 102-29m-96 47 96-24m-90 42L0 87m-87 40 87-16m-87 35 87-12m-87 33 87-9m-76-115L0 21"></path><path stroke="#ffd171" stroke-width="2.5" d="M-103 67 0 38m-96 46 96-23m-91 42L0 84m-88 40L0 108m-87 35 87-12m-87 33 87-9m-76-115L0 18"></path></g></defs><path fill="url(#bay-sky)" d="M0 0h960v452H0z"></path><g class="hl-stars"><path stroke="#fff9d2" stroke-width="3" stroke-linecap="round" stroke-dasharray=".05 57" d="m87 196 790-122m-518 39 549 133m-789-107 471-82m63 52 142 40m-564 67 433 44"></path><use href="#bay-glint" x="528" y="80"></use><use href="#bay-glint" x="286" y="215"></use><use href="#bay-glint" x="730" y="167"></use></g><g class="hl-sun"><circle cx="555" cy="245" r="159" fill="var(--sun-top)" opacity=".11"></circle><circle cx="555" cy="245" r="133" fill="var(--sun-top)" opacity=".16"></circle><circle cx="555" cy="245" r="106" fill="url(#bay-sun)"></circle><path stroke="var(--horizon)" stroke-width="4" opacity=".38" d="M454 277h202m-192 20h182m-166 18h151m-129 17h107"></path></g><g class="hl-clouds" fill="#fffcdf"><path d="M64 180l104-4q3-20 34-15 13-54 66-36 30-30 58 1 27-1 34 22 31-10 41 13l68 8-132 4 22 6zm271 11 89-6 99 4zM582 210l105-9q15-26 40-12 28-66 91-40l25 54z"></path><path d="M322 253l92-9 95 6-50 3-40 5zm307-122 32-6q8-14 22-10 26-36 59-7 18-4 27 10l110 8zM175 320l71-6q13-22 41-13 23-30 60 5l137 13z"></path></g><g class="hl-flock"><use href="#bay-bird" transform="translate(407 132) rotate(-18) scale(.87)"></use><use href="#bay-bird" transform="translate(458 155) rotate(3) scale(.64)"></use><use href="#bay-bird" transform="translate(472 106) rotate(-7) scale(.48)"></use><use href="#bay-bird" transform="translate(505 132) rotate(-12) scale(.36)"></use></g><g class="hl-distance"><path fill="var(--far)" d="m0 342 90-49 43 16 11-12 42 13 16 56 45-11 39 23 48 2 26-53 31 2 25-56 14-7 14 19 13 58 29 34 23-13 12-41 18-8 33 47 27-31 32-23 24-77 48-17 34 64 94-96 131 89v166H0Z"></path><use href="#bay-karst" transform="translate(278 299) scale(.47 .41)" opacity=".22"></use><use href="#bay-karst" transform="translate(469 333) scale(.26 .31)" opacity=".29"></use><use href="#bay-karst" transform="translate(759 201) scale(-.62 .74)" opacity=".58"></use><use href="#bay-karst" transform="translate(657 300) scale(-.48 .39)" opacity=".49"></use></g><path fill="url(#bay-water)" d="M0 415H960V660H0Z"></path><path fill="var(--reflection)" opacity=".84" d="m224 416 535-1-209 5 68 4-89 5 48 6-114 4 73-9-56-6zm270 28 124-4-41 9 64 4-178 4zm-80 27 170-9 42 7-106 7 38 5-39 5-77-5 48-5zm36 26 73-8 67 8-63 3-10 6-127 7zm-32 30 157-15 54 4-139 15 19 6-132 11zm72 28 77-7 109 14-91-5-105 17 28-12-69-4zm-122 51 117-24 92-5-35 7 34 8-87 3-13 13z"></path><g class="hl-shore"><use href="#bay-karst" transform="translate(65 235) scale(.85 .62)" opacity=".67"></use><use href="#bay-karst" transform="translate(192 265) scale(.71 .55)" opacity=".82"></use><use href="#bay-karst" transform="translate(321 354) scale(.39 .26)"></use><use href="#bay-karst" transform="translate(1082 122) scale(-1.18 1)"></use><use href="#bay-karst" transform="translate(657 222) scale(.66 .68)"></use><use href="#bay-karst" transform="translate(788 74) scale(1.03 1.19)"></use><path fill="var(--inlet)" opacity=".45" d="m716 435 244-2v101l-118-21 61-10-119-10 45-8-51-17 43-10-116-5 100-9zm-553-4 212 3-38 8 52 5-159 8 109 15-157 18z"></path></g><g class="hl-waves" stroke="var(--reflection)" stroke-width="2.8" stroke-linecap="round" opacity=".8"><path d="M228 447h35m34 14h44m10-3h14m-80 25h114m33 12h86m224-47h97m15-6h74m-181 48h133m-55 25h93m-380 80h101m9-4h26m-233 34h114m-308-56h128m22 24h33m-156-84h94m-166 22h91m63 4h80m-122 87h124m360-82h46m-410-37h23"></path><path stroke-width="5" d="M167 576h169m15-5h32m176 53h106m-32-9h90m-16-48h176m-551-24h17m233-97h53"></path></g><g transform="translate(378 383) scale(.32)"><path fill="var(--inlet)" d="M0 180q96 24 198 0l-22 25H24zM97 179V-50h6v230z"></path><use href="#bay-sail" transform="translate(97 -42) scale(.95 1.12)"></use><use href="#bay-sail" transform="translate(162 41) scale(.55 .74)"></use></g><g class="hl-junk"><path fill="var(--inlet)" opacity=".68" d="m455 521 287-7-98 15 43 6-103 9 44 10-110 5 55-10-69-10 62-5z"></path><path fill="#ff7639" opacity=".56" d="m549 545 117-6-56 10 41 8-92 10 16-13zm44 33 64-12-17 9-29 6z"></path><g class="hl-rocking"><path stroke="#3d3030" stroke-width="5" d="M600 496V216m83 279V318M498 493V365"></path><path fill="#de3d24" d="M599 218c-27 8-37-12-65-3l15 12-19 10c31-9 45 11 69 3Z"></path><path fill="#ffd459" d="m580 222 2 6 7 1-5 4 1 6-5-4-6 3 2-6-4-4 6 1z"></path><use href="#bay-sail" transform="translate(600 247) scale(1.08 1.14)"></use><use href="#bay-sail" transform="translate(682 322) scale(.62 .75)"></use><path fill="url(#bay-silk)" d="m494 368-65 99 65-13z"></path><path stroke="#ffe1a0" stroke-width="2" d="m455 434 39-9m-51 24 50-8m-24-26 25-8"></path><path stroke="#44332d" stroke-width="1.8" d="m498 361-74 125 174-247 144 242m-57-154 53 151M494 363l104-121"></path><path fill="#ffda85" d="M490 465h182v38H490z"></path><path fill="var(--cabin)" stroke="#754034" stroke-width="4" d="M502 471h22v23h-22zm36 0h22v23h-22zm36 0h22v23h-22zm36 0h22v23h-22zm36 0h14v23h-14z"></path><path fill="#353435" d="m467 469 37-15h161l32 13-26 4z"></path><path fill="#73312b" d="M405 473q166 50 349-8l-16 24-28 9-15 24H475l-18-21-30-6z"></path><path fill="#143b40" d="M418 484q161 44 327-9l-7 14-28 9-15 24H475l-18-21-30-6z"></path><path stroke="#ffc25e" stroke-width="4" d="M433 491q172 32 300-6"></path><path fill="#f8c05b" d="m480 510 8 5 8-5-8 3zM674 511l8 5 8-5-8 3z"></path></g><path stroke="#fff8cd" stroke-width="4" stroke-linecap="round" d="M428 521h65m18 0h111m15 1h102m-73 12h58m-255 8h49m16 22h26m37-37h60"></path></g><g class="hl-glints"><use href="#bay-glint" x="361" y="499"></use><use href="#bay-glint" x="436" y="582"></use><use href="#bay-glint" x="783" y="512"></use><use href="#bay-glint" x="579" y="606"></use></g><g class="hl-near"><use href="#bay-pines" transform="translate(965 293) scale(-1.45 1.4)"></use><path fill="var(--inlet)" d="M969 321q-29-8-42 36-36-13-62 19-15 35-46 37-11 31-63 26l-46 11 259 2z"></path><path fill="var(--leaf)" d="M960 505q-22 4-28 38-39-6-53 18-28-32-55 2-33-20-53 14-66 0-94 49-31-3-59 34h342z"></path><use href="#bay-pines" transform="translate(976 449) scale(-1.1 1.06)"></use><path fill="var(--inlet)" d="M960 549q-27-6-44 22-28-11-45 18-32-32-56-16-36-5-48 29-36-9-63 16-54-10-67 19l-122 23h445z"></path><path fill="var(--fern)" d="M782 563q32-36 57 6-31-23-57-6m16 32q48-21 62 6-19-9-62-6m41-54q22-18 29-8l-12 6 18 4zm-118 79q15-22 40-12z"></path></g></svg></div>
    <slot />
    <div class="hl-controls">
      <span><MapPin :size="16" /> Vịnh Hạ Long</span>
      <button type="button" :aria-pressed="night" :title="night ? 'Xem bình minh' : 'Xem đêm trăng'" @click="night = !night">
        <Sun v-if="night" :size="19" /><Moon v-else :size="18" />
      </button>
      <button type="button" class="hl-motion" :title="paused ? 'Phát chuyển động' : 'Tạm dừng chuyển động'" @click="paused = !paused">
        <Play v-if="paused" :size="16" /><Pause v-else :size="16" />
      </button>
    </div>
  </div>
</template>

<style>
/* Không dùng scoped: class trong SVG có tiền tố hl- riêng nên không đụng chỗ khác */
.hl-scene{--zenith:#80d4d5;--haze:#fff2c4;--horizon:#ffd090;--sun-top:#ffb635;--sun-bottom:#f5733f;--bird:#264f55;--far:#93c4b4;--ridge:#469e8e;--cliff:#1c7472;--inlet:#114353;--fern:#80b866;--moss:#e2d96e;--leaf:#278063;--surf:#8ee4cf;--tide:#3ab9b6;--deep:#138892;--reflection:#fff9c2;--cabin:#412d31;align-self:stretch;min-width:0;position:relative}
.hl-scene[data-night=true]{--zenith:#101b46;--haze:#505795;--horizon:#ffa671;--sun-top:#ffffdc;--sun-bottom:#ffeeb7;--bird:#fff2c8;--far:#606397;--ridge:#38658b;--cliff:#143959;--inlet:#0d203e;--fern:#42829a;--moss:#92c5b8;--leaf:#134e66;--surf:#ccadb5;--tide:#32588b;--deep:#122650;--reflection:#ffcca5;--cabin:#fff088}
.hl-art{background:var(--zenith);pointer-events:none;transition:background-color .85s;position:absolute;inset:0 min(-32px,592px - 50vw) 0 -38%;overflow:hidden;-webkit-mask-image:linear-gradient(90deg,#0000 6%,#0001 22%,#000b 38%,#000 50%);mask-image:linear-gradient(90deg,#0000 6%,#0001 22%,#000b 38%,#000 50%)}
.hl-bay{width:100%;height:100%;position:absolute;bottom:0;right:0}
.hl-scene stop{transition:stop-color .85s}
.hl-scene path,.hl-scene circle,.hl-scene use{transition:fill .85s,stroke .85s}
.hl-stars{opacity:0;transition:opacity .7s}
.hl-clouds{opacity:.76;transition:opacity .7s}
.hl-scene[data-night=true] .hl-stars{opacity:.95}
.hl-scene[data-night=true] .hl-clouds{opacity:.21}
.hl-controls{color:#fff;background:#083736de;border:1px solid #ffffff70;border-radius:99px;align-items:center;gap:1px;padding:2px;display:flex;position:absolute;bottom:20px;right:0}
.hl-controls span,.hl-controls button{justify-content:center;align-items:center;display:flex}
.hl-controls span{gap:6px;padding-inline:12px;font-size:.79rem;font-weight:700}
.hl-controls button{color:inherit;background:#ffffff1a;border:none;border-radius:100%;flex:none;width:44px;height:44px;padding:0}
.hl-controls button:hover{background:#ffffff40}
.hl-controls button:focus-visible{outline-offset:-2px;outline-color:#fff}
@media (min-width:801px){.hl-bay{width:100%;height:auto}}
@media (min-width:1650px){.hl-art{right:-222px;-webkit-mask-image:linear-gradient(90deg,#0000,#000 34% 88%,#0000);mask-image:linear-gradient(90deg,#0000,#000 34% 88%,#0000)}}
@media (max-width:800px){.hl-scene{aspect-ratio:1.48;width:100vw;margin-left:calc(50% - 50vw)}
.hl-art{background:var(--deep);inset:0;-webkit-mask-image:linear-gradient(#0000,#000 24%);mask-image:linear-gradient(#0000,#000 24%)}
.hl-bay{height:auto;bottom:20px;-webkit-mask-image:linear-gradient(#000 92%,#0000);mask-image:linear-gradient(#000 92%,#0000)}
.hl-controls{bottom:6px;right:14px}
.hl-controls span{font-size:min(.76rem,3.6vw)}}
@media (prefers-reduced-motion:no-preference){.hl-sun{animation:1.7s cubic-bezier(.2,.8,.25,1) both hl-sunrise}
.hl-clouds{animation:27s ease-in-out infinite alternate hl-wind}
.hl-flock{animation:15s ease-in-out infinite alternate hl-fly}
.hl-distance{animation:.95s ease-out hl-rise}
.hl-shore{animation:1.35s ease-out hl-rise}
.hl-near{animation:1.65s cubic-bezier(.16,.8,.34,1) hl-rise}
.hl-waves{animation:6.2s ease-in-out infinite alternate hl-current}
.hl-glints{animation:3.1s ease-in-out infinite alternate hl-glimmer}
.hl-junk{animation:11s ease-in-out infinite alternate hl-sail}
.hl-rocking{transform-origin:580px 516px;animation:4.8s ease-in-out infinite hl-rock}
.hl-scene[data-paused=true] .hl-bay *{animation-play-state:paused}}
@media (prefers-reduced-motion:reduce){.hl-controls .hl-motion{display:none}}
@keyframes hl-sunrise{0%{transform:translateY(168px)}}
@keyframes hl-wind{0%{transform:translate(-64px)}to{transform:translate(76px)}}
@keyframes hl-fly{0%{transform:translate(-65px,45px)}to{transform:translate(97px,-32px)}}
@keyframes hl-rise{0%{transform:translateY(46px)}}
@keyframes hl-current{0%{transform:translate(-25px,2px)}to{transform:translate(23px,-3px)}}
@keyframes hl-glimmer{0%{opacity:.05;transform:translate(-7px)}to{opacity:1;transform:translate(5px)}}
@keyframes hl-sail{0%{transform:translate(-23px)}to{transform:translate(38px)}}
@keyframes hl-rock{0%,to{transform:rotate(-1.3deg)}49%{transform:translateY(3px)rotate(1.6deg)}}
.hl-scene[data-poster]{--poster-ink:#0d423e;--poster-accent:#096458;aspect-ratio:auto;width:100%;height:100%;margin:0;overflow:hidden}
.hl-scene[data-poster][data-night=true]{--poster-ink:#fff8dd;--poster-accent:#8cffe3}
.hl-scene[data-poster] .hl-art{inset:0;-webkit-mask-image:none;mask-image:none}
.hl-scene[data-poster] .hl-bay{width:123%;height:auto;bottom:0;right:-3%;-webkit-mask-image:none;mask-image:none}
.hl-scene[data-poster][data-paused=true] svg *{animation-play-state:paused}
.hl-scene[data-poster] .hl-controls{bottom:18px;right:24px}
@media (max-width:820px){.hl-scene[data-poster] .hl-bay{width:100%;bottom:-24%;right:0}
.hl-scene[data-poster] .hl-controls{flex-direction:column;bottom:50%;right:8px;transform:translateY(50%)}
.hl-scene[data-poster] .hl-controls span{display:none}}
@media (prefers-reduced-motion:reduce){.hl-scene[data-poster] *{transition:none}}

</style>
