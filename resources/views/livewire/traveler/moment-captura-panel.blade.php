{{--
    Captura — the traveler picks their own pictures from their device.

    Its own feature, not Moments: nothing here touches a pin, a place or
    moment_photos. Picked files live in Livewire's temporary upload storage
    only; what happens to them afterwards isn't built yet.

    @include()'d from both boards in moments.blade.php. $height matches the map
    it replaces (the two maps are different heights) so switching views leaves
    the page the same length instead of making it jump.

    The dropzone is the same pattern as the Add Pin modal's, scaled up — see
    .moments-photo-dropzone and the drag handlers there. The label-wrapping-a-
    hidden-input structure is what makes it clickable and keyboard-reachable
    with no JavaScript at all.
--}}
{{-- x-data sits here, not on the dropzone: $refs only resolves within the
     nearest x-data ancestor, and the file input lives outside the dropzone so
     the "Add more" label can still reach it. Scoping it to the label would
     leave $refs.capturaInput undefined and drag-and-drop silently dead. --}}
<div x-data="{ over: false, videoNote: false, layoutNote: false }"
     style="background:var(--bg-white);border:1.5px solid var(--border);border-radius:20px;box-shadow:0 6px 28px rgba(45,27,20,.10);min-height:{{ $height }};padding:28px;box-sizing:border-box;display:flex;flex-direction:column;">

    @if (count($capturaPhotos))
    {{-- ── Editor header ───────────────────────────────────
         Download is disabled until a layout is chosen: without one the canvas
         is a thumbnail grid, not a collage, and there would be nothing
         meaningful to export. downloadCapturaCollage() re-checks regardless —
         disabled is an affordance, not a boundary. --}}
    <div class="captura-header">
        {{-- The toggle replaces the old static title. Collage and Video are
             separate editors sharing only the picked pictures — switching
             changes the tools around them and destroys nothing, because the
             pictures have not changed. --}}
        <div class="captura-modes">
            <button type="button"
                    class="moments-viewbtn{{ $capturaMode === 'collage' ? ' is-active' : '' }}"
                    wire:click="setCapturaMode('collage')">Collage</button>

            <button type="button"
                    class="moments-viewbtn{{ $capturaMode === 'video' ? ' is-active' : '' }}"
                    wire:click="setCapturaMode('video')"
                    @disabled(!$this->capturaVideoReady)>Video</button>

            @unless ($this->capturaVideoReady)
            <span class="captura-header-hint">Video needs ffmpeg</span>
            @endunless
        </div>

        <div class="captura-header-actions">
            @if ($capturaMode === 'collage')
            @unless ($capturaLayout)
            <span class="captura-header-hint">Pick a layout to download</span>
            @endunless

            <button type="button" class="captura-download"
                    wire:click="downloadCapturaCollage"
                    wire:target="downloadCapturaCollage"
                    wire:loading.attr="disabled"
                    @disabled(!$capturaLayout)>
                <span wire:loading.remove wire:target="downloadCapturaCollage">
                    <i class="fa-solid fa-arrow-down-to-line"></i> Download JPEG
                </span>
                <span wire:loading wire:target="downloadCapturaCollage">
                    <i class="fa-solid fa-spinner fa-spin"></i> Building…
                </span>
            </button>

            @elseif ($capturaVideoPath === '')
            {{-- No layout is involved: a slideshow uses every picked picture,
                 in the order they appear below. --}}
            <div class="captura-seconds">
                <span class="captura-seconds-label">Each photo</span>
                @foreach (\App\Services\CapturaVideoService::ALLOWED_SECONDS as $option)
                <button type="button"
                        class="moments-viewbtn{{ $capturaSeconds === $option ? ' is-active' : '' }}"
                        wire:click="$set('capturaSeconds', {{ $option }})">{{ $option }}s</button>
                @endforeach
                {{-- The arithmetic stated, because otherwise the only way to
                     learn the length is to generate it and look. --}}
                <span class="captura-header-hint">
                    {{ count($capturaPhotos) }} × {{ $capturaSeconds }}s = {{ $this->capturaVideoLength }} seconds
                </span>
            </div>

            <button type="button" class="captura-download is-secondary"
                    wire:click="createCapturaVideo"
                    wire:target="createCapturaVideo"
                    wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="createCapturaVideo">
                    <i class="fa-solid fa-film"></i> Create video
                </span>
                <span wire:loading wire:target="createCapturaVideo">
                    <i class="fa-solid fa-spinner fa-spin"></i> Encoding…
                </span>
            </button>
            @endif
        </div>
    </div>

    {{-- ── The finished video ──────────────────────────────
         Shown in the page rather than only downloaded, so the result can be
         watched before deciding to keep it. The file lives on the public disk
         because a <video> tag needs a URL — a streamed response cannot be
         played. It is deleted when superseded or when the pictures change. --}}
    @if ($capturaMode === 'video' && $capturaVideoPath !== '')
    <div class="captura-result">
        <video class="captura-result-player" controls preload="metadata"
               src="{{ $this->capturaVideoUrl }}"></video>

        <div class="captura-result-actions">
            <a class="captura-download" download="captura-video-{{ now()->format('Y-m-d') }}.mp4"
               href="{{ $this->capturaVideoUrl }}">
                <i class="fa-solid fa-arrow-down-to-line"></i> Download MP4
            </a>
            <button type="button" class="captura-download is-secondary"
                    wire:click="forgetCapturaVideo">
                <i class="fa-solid fa-rotate-left"></i> Make another
            </button>
        </div>
    </div>
    @endif

    {{-- ── Editor: tool rail, then the pictures ────────────
         Its own classes rather than the app's .sidebar (style.css:795): that
         one is the main navigation — dark, white text, horizontal rows, with
         an .active state tied to routing. Matching it here would mean
         overriding nearly every property and coupling an editor to the nav. --}}
    <div class="captura-editor" @if ($capturaMode === 'collage') :class="{ 'has-panel': layoutNote }" @endif>

        <div class="captura-rail">
            {{-- Layout belongs to Collage only — a slideshow has no
                 arrangement to choose, it plays the pictures in order.

                 A <button>, deliberately not a <label>. Anything inside a
                 label pointing at #capturaInput opens the file dialog, so a
                 Layout label would start an upload instead of choosing a
                 layout — the same trap already avoided on the Video card. --}}
            @if ($capturaMode === 'collage')
            <button type="button" class="captura-tool"
                    :class="{ 'is-open': layoutNote }"
                    @click="layoutNote = !layoutNote">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none"
                     stroke="currentColor" stroke-width="1.8" aria-hidden="true"
                     xmlns="http://www.w3.org/2000/svg">
                    <rect x="3" y="3" width="18" height="18" rx="3"/>
                    <path d="M12 3v18M3 12h18"/>
                </svg>
                <span>Layout</span>
            </button>
            @endif

            {{-- A <label>: opens the picker with no JavaScript and stays
                 reachable by keyboard. The input it targets sits outside both
                 branches further down, which is what lets the rail reach it. --}}
            <label for="capturaInput" class="captura-tool">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none"
                     stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                     aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                <span>Add images</span>
            </label>
        </div>

        {{-- ── Layout chooser ──────────────────────────────────
             Its own column beside the rail, not a strip above the canvas, so
             the diagrams never read as part of the collage being built.
             .captura-editor gains a modifier while it is open so the grid
             makes room for it.

             Options that do not fit the pick count are disabled rather than
             hidden: the full set stays legible and so does the reason. The
             guard in selectCapturaLayout() re-checks regardless — disabled is
             an affordance, not a boundary. --}}
        @if ($capturaMode === 'collage')
        <div x-show="layoutNote" x-cloak class="captura-panel">
            <div class="captura-panel-head">
                <span class="captura-panel-title">Layout</span>
                <button type="button" class="captura-panel-close"
                        @click="layoutNote = false" aria-label="Close layouts">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                         aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>

            @php $picked = count($capturaPhotos); @endphp

            @if ($picked < 2)
            <div class="captura-tool-note">A collage needs at least two pictures.</div>
            @elseif ($picked > 4)
            {{-- The gap the six reference layouts leave: they hold 2-4, but up
                 to 20 can be picked. Say the way out instead of rendering a
                 row of options none of which can be chosen. --}}
            <div class="captura-tool-note">
                Layouts fit 2–4 pictures — remove {{ $picked - 4 }} to use one.
            </div>
            @endif

            <div class="captura-layout-options">
                @foreach ($this->capturaLayoutOptions as $option)
                <button type="button"
                        class="captura-layout-option{{ $capturaLayout === $option['key'] ? ' is-active' : '' }}"
                        wire:click="selectCapturaLayout('{{ $option['key'] }}')"
                        @disabled(!$option['fits'])
                        title="{{ $option['label'] }} · {{ $option['slots'] }} pictures">
                    <span class="captura-layout-diagram captura-layout-{{ $option['key'] }}">
                        @for ($cell = 0; $cell < $option['slots']; $cell++)<i></i>@endfor
                    </span>
                    <span class="captura-layout-slots">{{ $option['slots'] }}</span>
                </button>
                @endforeach
            </div>
        </div>
        @endif

        <div class="captura-canvas">
            {{-- With a layout chosen the pictures fill its cells; without one
                 they stay in the even thumbnail grid. Both keep the remove
                 button, so a layout is never a one-way door. --}}
            <div class="{{ $capturaLayout ? 'captura-layout captura-layout-' . $capturaLayout : 'captura-grid' }}">
                @foreach ($capturaPhotos as $i => $photo)
                <div class="captura-thumb" wire:key="captura-{{ $i }}">
                    {{-- temporaryUrl() is how a Livewire temp upload is previewed
                         before it is stored anywhere. --}}
                    <img src="{{ $photo->temporaryUrl() }}" alt="Picked picture {{ $i + 1 }}">
                    <button type="button" class="captura-thumb-remove"
                            wire:click="removeCapturaPhoto({{ $i }})"
                            aria-label="Remove this picture">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    @else
    {{-- ── Empty state ─────────────────────────────────────
         A <div>, not a <label>: the two choice cards below are the click
         targets now, and only Collage may open the file picker. Were this
         still a label wrapping everything, pressing Video would open it too
         and start an upload for a feature that cannot run. --}}
    <div class="moments-photo-dropzone captura-dropzone"
         x-on:dragover.prevent="over = true"
         x-on:dragleave.prevent="over = false"
         {{-- Assigning .files then firing 'change' by hand is what makes a
              drop reach wire:model at all — without the dispatch Livewire
              never learns the input changed, and the drop does nothing. --}}
         x-on:drop.prevent="
              over = false;
              $refs.capturaInput.files = $event.dataTransfer.files;
              $refs.capturaInput.dispatchEvent(new Event('change'));
         "
         :class="{ 'is-dragover': over }">

        {{-- Prompt and spinner swap in place so the box keeps its size
             instead of collapsing while an upload is in flight. --}}
        <div wire:loading.remove wire:target="capturaPhotos" class="moments-dropzone-prompt">
            {{-- public/systemicons/captura-instagram.svg, inlined so its
                 gradients resolve — a <use fill="url(#id)"> cannot reach an
                 external file.

                 The gradient ids are namespaced, and that is not cosmetic:
                 SVG ids are global to the whole document, so the original
                 a/b/c would be hijacked by any other id="a" on the page and
                 the mark would render black with no error. Same reason the
                 map pins use moment-pin-clip-<id>.

                 aria-hidden because it is decorative — the heading beside it
                 already names the section, and a screen reader announcing
                 "Instagram" mid-sentence would be noise. --}}
            <svg viewBox="0 0 512 512" width="60" height="60" aria-hidden="true"
                 style="flex-shrink:0;display:block;" xmlns="http://www.w3.org/2000/svg">
                <rect width="512" height="512" rx="15%" id="captura-ig-b"/>
                <use fill="url(#captura-ig-a)" href="#captura-ig-b"/>
                <use fill="url(#captura-ig-c)" href="#captura-ig-b"/>
                <radialGradient id="captura-ig-a" cx=".4" cy="1" r="1">
                    <stop offset=".1" stop-color="#fd5"/>
                    <stop offset=".5" stop-color="#ff543e"/>
                    <stop offset="1" stop-color="#c837ab"/>
                </radialGradient>
                <linearGradient id="captura-ig-c" x2=".2" y2="1">
                    <stop offset=".1" stop-color="#3771c8"/>
                    <stop offset=".5" stop-color="#60f" stop-opacity="0"/>
                </linearGradient>
                <g fill="none" stroke="#ffffff" stroke-width="30">
                    <rect width="308" height="308" x="102" y="102" rx="81"/>
                    <circle cx="256" cy="256" r="72"/>
                    <circle cx="347" cy="165" r="6"/>
                </g>
            </svg>
            <div style="font-size:19px;font-weight:700;color:var(--dark);">Capture your travel memories</div>

            {{-- Every gradient below sets gradientUnits="userSpaceOnUse", and
                 that is the whole reason these read as purple-to-orange
                 rather than a flat pink. The default, objectBoundingBox,
                 resolves a gradient against EACH element's own box — so the
                 four squares each rendered the complete colour range inside
                 24px and muddied to the middle stop. userSpaceOnUse spans one
                 gradient across the icon, letting each square sample its own
                 part of it.

                 The ids are namespaced for the usual reason: svg ids are
                 global to the document, so a bare one gets hijacked and the
                 icon renders black with no error anywhere. --}}
            <div class="captura-choices">
                {{-- A <label>, so it opens the picker with no JavaScript and
                     stays reachable by keyboard. The wire:click alongside is
                     what makes the choice mean something: one press records
                     the mode and opens the picker. --}}
                <label for="capturaInput" class="captura-choice"
                       wire:click="setCapturaMode('collage')">
                    <svg viewBox="0 0 64 64" width="72" height="72" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="captura-collage-grad" gradientUnits="userSpaceOnUse" x1="64" y1="0" x2="0" y2="64">
                                <stop offset="0" stop-color="#7B2FF7"/>
                                <stop offset=".45" stop-color="#F021A0"/>
                                <stop offset="1" stop-color="#FFA726"/>
                            </linearGradient>
                        </defs>
                        <g fill="none" stroke="url(#captura-collage-grad)" stroke-width="6">
                            <rect x="5"  y="5"  width="24" height="24" rx="8"/>
                            <rect x="35" y="5"  width="24" height="24" rx="8"/>
                            <rect x="5"  y="35" width="24" height="24" rx="8"/>
                            <rect x="35" y="35" width="24" height="24" rx="8"/>
                        </g>
                    </svg>
                    <div class="captura-choice-title">Collage</div>
                    <div class="captura-choice-text">Combine multiple photos into one layout.</div>
                </label>

                {{-- A label when ffmpeg exists, so it opens the picker like
                     Collage does; a plain button when it does not, so the
                     card explains itself instead of starting an upload for a
                     feature that cannot finish. ffmpeg is a machine-level
                     install, absent on teammates' laptops and most hosts. --}}
                @if ($this->capturaVideoReady)
                <label for="capturaInput" class="captura-choice"
                       wire:click="setCapturaMode('video')">
                @else
                <button type="button" class="captura-choice is-unavailable"
                        @click="videoNote = true">
                @endif
                    <svg viewBox="0 0 64 64" width="72" height="72" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="captura-video-grad" gradientUnits="userSpaceOnUse" x1="62" y1="8" x2="6" y2="56">
                                <stop offset="0" stop-color="#7B2FF7"/>
                                <stop offset=".5" stop-color="#F021A0"/>
                                <stop offset="1" stop-color="#FFA726"/>
                            </linearGradient>
                        </defs>
                        <rect x="6" y="16" width="38" height="32" rx="10" fill="url(#captura-video-grad)"/>
                        <path d="M48 30 L60 20 v24 L48 34 z" fill="url(#captura-video-grad)"/>
                        <path d="M20 24 L33 32 L20 40 z" fill="#fff"/>
                    </svg>
                    <div class="captura-choice-title">Video</div>
                    <div class="captura-choice-text">Create a travel video from your photos.</div>
                @if ($this->capturaVideoReady)
                </label>
                @else
                </button>
                @endif
            </div>

            <div x-show="videoNote" x-cloak class="captura-video-note">
                Video needs ffmpeg installed on this machine — Collage works without it.
            </div>

            {{-- 10MB, not the mockup's 40: Livewire caps its own temporary
                 uploads at 12MB and refuses anything bigger before a single
                 validation rule runs, so a larger number here would be a
                 promise nothing keeps. See CAPTURA_MAX_KILOBYTES. --}}
            {{-- Same chips as Add Expense's receipt upload. WEBP is still
                 accepted (see the input's accept list), just not advertised. --}}
            <div class="dz-format-tags" style="justify-content:center;">
                <span class="dz-format-tag">JPG</span>
                <span class="dz-format-tag">PNG</span>
                <span class="dz-format-tag">Up to 10MB</span>
            </div>
        </div>

        <div wire:loading.flex wire:target="capturaPhotos" class="moments-dropzone-loading" role="status" aria-label="Uploading pictures">
            <i class="fa-solid fa-spinner fa-spin"></i>
        </div>
    </div>
    @endif

    {{-- Outside both branches: the input has to stay in the DOM so the "Add
         more" label can reach it once pictures have been picked. --}}
    <input id="capturaInput" x-ref="capturaInput" type="file"
           wire:model="capturaPhotos" accept="image/jpeg,image/png,image/webp"
           multiple style="display:none;">

    @error('capturaPhotos')
    <div style="font-size:12px;color:#DC2626;margin-top:12px;">{{ $message }}</div>
    @enderror
    @error('capturaPhotos.*')
    <div style="font-size:12px;color:#DC2626;margin-top:12px;">{{ $message }}</div>
    @enderror
</div>
