@extends('admin.layout', ['title' => 'Settings'])

@section('body')
    @include('admin.partials.header')

    <div class="admin-topbar">
        <div><h1>Settings</h1><p class="muted">Application, content, storage, and security</p></div>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>About Us</h2>
                    <p class="muted">Add multiple sections for About Us, reorder them, and save header/paragraph content.</p>
                </div>
                <div class="actions">
                    <a class="btn" href="{{ route('admin.dashboard') }}">Back to Dashboard</a>
                </div>
            </div>

            @if(session('success'))
                <div class="alert ok">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert err">{{ $errors->first() }}</div>
            @endif

            <div class="panel" style="margin-bottom: 24px;">
                <div class="panel-head">
                    <div>
                        <h3 class="text-xl font-semibold">Language Selection</h3>
                        <p class="muted">Select which language version of the "About Us" page you want to edit.</p>
                    </div>
                </div>
                <div class="flex items-center gap-4 mt-4">
                    @foreach($languages as $lang)
                        <a href="{{ route('admin.settings', ['locale' => $lang['code']]) }}"
                           class="btn {{ $selectedLocale === $lang['code'] ? 'primary' : '' }}">
                            {{ $lang['name'] }} ({{ strtoupper($lang['code']) }})
                        </a>
                    @endforeach
                </div>
            </div>

            <form method="post" action="{{ route('admin.settings.update') }}" id="about-settings-form">
                @csrf
                <input type="hidden" name="locale" value="{{ $selectedLocale }}">

                <div class="panel" style="margin-bottom:16px;">
                    <div class="panel-head">
                        <div>
                            <h3 class="text-xl font-semibold">Page Header ({{ strtoupper($selectedLocale) }})</h3>
                        </div>
                    </div>

                    <label>Header</label>
                    <input type="text" name="header" value="{{ old('header', $pageTitle ?? '') }}" placeholder="Page header">

                    <label class="mt-4">Subheader</label>
                    <input type="text" name="subheader" value="{{ old('subheader', $pageSubtitle ?? '') }}" placeholder="Page subheader">
                </div>

                <div id="sections-container" ondragover="dragOver(event)" ondrop="dropSection(event)">
                    @foreach(old('sections', $sections) as $index => $section)
                        @php
                            $hasSubtitle = trim(old("sections.{$index}.subtitle", $section['subtitle'] ?? '')) !== '';
                            $hasSubtitleContent = trim(old("sections.{$index}.subtitle_content", $section['subtitle_content'] ?? '')) !== '';
                            $hasContent = trim(old("sections.{$index}.content", $section['content'] ?? '')) !== '';
                        @endphp
                        <div class="panel section-item" draggable="true" data-section-index="{{ $index }}" style="margin-bottom:16px;" ondragstart="dragStart(event)" ondragover="dragOver(event)" ondrop="dropSection(event)" ondragend="dragEnd(event)">
                            <div class="panel-head">
                                <div>
                                    <h3 class="text-xl font-semibold">Section {{ $index + 1 }}</h3>
                                    <div class="muted text-sm">Drag to reorder</div>
                                </div>
                                <div class="actions">
                                    <button type="button" class="btn danger" onclick="removeSection(this)">Remove</button>
                                </div>
                            </div>

                            <label>Heading</label>
                            <input type="text" name="sections[{{ $index }}][title]" value="{{ old("sections.{$index}.title", $section['title'] ?? '') }}" placeholder="Section heading" required>

                            <div class="content-wrapper" style="display: {{ $hasContent ? 'block' : 'none' }}; margin-top: 16px;">
                                <label>Content</label>
                                <textarea name="sections[{{ $index }}][content]" rows="6" placeholder="Section paragraph">{{ old("sections.{$index}.content", $section['content'] ?? '') }}</textarea>
                            </div>

                            <div class="flex items-center gap-2 mt-4">
                                <button type="button" class="btn" onclick="toggleField(this, 'subtitle')">{{ $hasSubtitle || $hasSubtitleContent ? 'Hide Subheading' : 'Add Subheading' }}</button>
                                <button type="button" class="btn" onclick="toggleField(this, 'content')">{{ $hasContent ? 'Hide Content' : 'Add Content' }}</button>
                            </div>

                            <div class="subtitle-wrapper" style="display: {{ $hasSubtitle || $hasSubtitleContent ? 'block' : 'none' }}; margin-top: 16px;">
                                <label>Subheading</label>
                                <input type="text" name="sections[{{ $index }}][subtitle]" value="{{ old("sections.{$index}.subtitle", $section['subtitle'] ?? '') }}" placeholder="Section subheading">
                            </div>

                            <div class="subtitle-content-wrapper" style="display: {{ $hasSubtitleContent ? 'block' : 'none' }}; margin-top: 16px;">
                                <label>Subheading Content</label>
                                <textarea name="sections[{{ $index }}][subtitle_content]" rows="4" placeholder="Subheading content">{{ old("sections.{$index}.subtitle_content", $section['subtitle_content'] ?? '') }}</textarea>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="actions" style="margin-bottom:16px;">
                    <button type="button" class="btn" onclick="addSection()">Add Section</button>
                </div>

                <div class="actions">
                    <button type="submit" class="btn primary">Save About Us</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateSectionIndexes() {
            const sections = document.querySelectorAll('#sections-container > .section-item');
            sections.forEach((section, index) => {
                section.dataset.sectionIndex = index;
                section.querySelector('h3').textContent = 'Section ' + (index + 1);
                section.querySelectorAll('input, textarea').forEach(field => {
                    const name = field.name;
                    const newName = name.replace(/sections\[[0-9]+\]/, 'sections[' + index + ']');
                    field.name = newName;
                });
            });
        }

        function addSection() {
            const container = document.getElementById('sections-container');
            const index = container.children.length;
            const section = document.createElement('div');
            section.className = 'panel section-item';
            section.draggable = true;
            section.dataset.sectionIndex = index;
            section.style.marginBottom = '16px';
            section.setAttribute('ondragstart', 'dragStart(event)');
            section.setAttribute('ondragover', 'dragOver(event)');
            section.setAttribute('ondrop', 'dropSection(event)');
            section.setAttribute('ondragend', 'dragEnd(event)');
            section.innerHTML = `
                <div class="panel-head">
                    <div>
                        <h3 class="text-xl font-semibold">Section ${index + 1}</h3>
                        <div class="muted" style="font-size:13px;">Drag to reorder</div>
                    </div>
                    <div class="actions">
                        <button type="button" class="btn danger" onclick="removeSection(this)">Remove</button>
                    </div>
                </div>
                <label>Heading</label>
                <input type="text" name="sections[${index}][title]" value="" placeholder="Section heading" required>
                <div class="content-wrapper" style="display:none; margin-top:16px;">
                    <label>Content</label>
                    <textarea name="sections[${index}][content]" rows="6" placeholder="Section paragraph"></textarea>
                </div>
                <div class="flex items-center gap-2 mt-4">
                    <button type="button" class="btn" onclick="toggleField(this, 'subtitle')">Add Subheading</button>
                    <button type="button" class="btn" onclick="toggleField(this, 'content')">Add Content</button>
                </div>
                <div class="subtitle-wrapper" style="display:none; margin-top:16px;">
                    <label>Subheading</label>
                    <input type="text" name="sections[${index}][subtitle]" value="" placeholder="Section subheading">
                </div>
                <div class="subtitle-content-wrapper" style="display:none; margin-top:16px;">
                    <label>Subheading Content</label>
                    <textarea name="sections[${index}][subtitle_content]" rows="4" placeholder="Subheading content"></textarea>
                </div>
            `;
            container.appendChild(section);
            updateSectionIndexes();
        }

        function toggleField(button, field) {
            const section = button.closest('.section-item');
            const wrapper = section.querySelector(`.${field}-wrapper`);
            if (!wrapper) return;
            const visible = wrapper.style.display !== 'none';

            if (visible) {
                wrapper.style.display = 'none';
                button.textContent = `Add ${field === 'subtitle' ? 'Subheading' : 'Content'}`;

                if (field === 'subtitle') {
                    const subtitleContentWrapper = section.querySelector('.subtitle-content-wrapper');
                    if (subtitleContentWrapper) subtitleContentWrapper.style.display = 'none';
                }
            } else {
                wrapper.style.display = 'block';
                button.textContent = `Hide ${field === 'subtitle' ? 'Subheading' : 'Content'}`;

                if (field === 'subtitle') {
                    const subtitleContentWrapper = section.querySelector('.subtitle-content-wrapper');
                    if (subtitleContentWrapper) subtitleContentWrapper.style.display = 'block';
                }
            }
        }

        function removeSection(button) {
            const panel = button.closest('.section-item');
            if (!panel) return;
            panel.remove();
            updateSectionIndexes();
        }

        let draggedSection = null;

        function dragStart(event) {
            draggedSection = event.currentTarget.closest('.section-item');
            if (!draggedSection) return;
            draggedSection.classList.add('dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', 'section');
        }

        function dragOver(event) {
            event.preventDefault();
            if (!draggedSection) return;
            event.dataTransfer.dropEffect = 'move';

            const scrollZone = 60;
            if (event.clientY < scrollZone) {
                window.scrollBy(0, -20);
            } else if (window.innerHeight - event.clientY < scrollZone) {
                window.scrollBy(0, 20);
            }

            const container = document.getElementById('sections-container');
            const target = event.target.closest('.section-item');
            if (!target) {
                container.appendChild(draggedSection);
                return;
            }
            if (target === draggedSection) return;

            const rect = target.getBoundingClientRect();
            const next = (event.clientY - rect.top) > (rect.height / 2);
            container.insertBefore(draggedSection, next ? target.nextSibling : target);
        }

        function dropSection(event) {
            event.preventDefault();
            updateSectionIndexes();
        }

        function dragEnd() {
            if (!draggedSection) return;
            draggedSection.classList.remove('dragging');
            draggedSection = null;
            updateSectionIndexes();
        }
    </script>

    <section class="panel" id="rate-limits">
        <div class="panel-head">
            <div><h2>API Rate Limiting</h2><p class="muted">Configure per-minute request quotas. Changes require a Laravel process restart on long-running workers.</p></div>
        </div>
        <form method="post" action="{{ route('admin.settings.rate_limits') }}">
            @csrf
            <label>
                <input type="checkbox" name="enabled" value="1" @checked($rateLimits['enabled']) style="width:auto">
                Enable rate limiting
            </label>
            <div class="form-grid">
                @foreach([
                    'public_api_limit'=>'Public API',
                    'authenticated_api_limit'=>'Authenticated API',
                    'search_api_limit'=>'Search API',
                    'metadata_api_limit'=>'Metadata API',
                    'login_limit'=>'Login',
                    'otp_limit'=>'OTP verification',
                    'password_recovery_limit'=>'Password recovery',
                    'upload_limit'=>'File uploads',
                    'streaming_limit'=>'Streaming',
                ] as $key=>$label)
                    <div>
                        <label for="{{ $key }}">{{ $label }} (requests/minute)</label>
                        <input id="{{ $key }}" type="number" name="{{ $key }}" min="1" value="{{ $rateLimits[$key] }}">
                    </div>
                @endforeach
            </div>
            <div class="actions" style="margin-top:16px">
                <button class="btn primary" type="submit">Save Rate Limits</button>
            </div>
        </form>
    </section>
</main></div>
@endsection
