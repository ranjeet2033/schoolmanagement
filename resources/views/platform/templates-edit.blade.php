@extends('erp.layout')
@section('title', $template ? 'Edit Template' : 'Add New Template')
@section('content')
<div class="page-heading">
    <div>
        <h1>{{ $template ? 'Edit Template' : 'Add New Template' }}</h1>
        <p>Design reusable HTML/print templates with dynamic student, parent &amp; school placeholders.</p>
    </div>
    <div class="heading-actions">
        <a href="{{ route('platform.templates') }}" class="button secondary">← Back to Templates</a>
    </div>
</div>

@php
    $placeholderGroups = [
        'Student' => [
            '[student_name]', '[first_name]', '[middle_name]', '[last_name]', '[dob]', '[dob_words]',
            '[gender]', '[admission_no]', '[admission_date]', '[roll_no]', '[class_name]', '[section_name]',
            '[mother_tongue]', '[place_of_birth]', '[nationality]', '[student_phone]', '[student_email]',
            '[category]', '[religion]', '[caste]', '[sub_caste]', '[blood_group]', '[national_id]',
            '[pen_number]', '[is_bpl]', '[is_rte]', '[house]', '[student_photo]', '[qr_code]',
        ],
        'Parents & Guardian' => [
            '[father_name]', '[father_phone]', '[father_occupation]', '[mother_name]', '[mother_phone]',
            '[mother_occupation]', '[guardian_name]', '[guardian_phone]', '[guardian_relation]', '[permanent_address]',
        ],
        'School & Academic' => [
            '[school_name]', '[school_address]', '[school_phone]', '[school_email]', '[school_logo]',
            '[academic_session]', '[issue_date]', '[certificate_no]', '[principal_signature]', '[class_teacher_signature]',
        ],
        'Exams & Fees' => [
            '[exam_name]', '[marks_table]', '[total_marks]', '[percentage]', '[grade]', '[attendance_percentage]',
            '[receipt_no]', '[fee_amount]', '[paid_amount]', '[payment_mode]', '[payment_date]', '[due_amount]',
        ],
    ];
    $allTagsFlat = collect($placeholderGroups)->flatten()->all();
@endphp

<form method="post" action="{{ route('platform.templates.save') }}" enctype="multipart/form-data" id="tpl-editor-form">
    @csrf
    @if($template)<input type="hidden" name="id" value="{{ $template->id }}">@endif
    <div class="grid-sidebar" style="align-items:start">
        <section class="card" style="border-top:3px solid #ea580c">
            <header class="card-header">
                <div><h2>{{ $template ? 'Edit Template: '.$template->title : 'Create New Template' }}</h2></div>
            </header>
            <div class="card-body" style="display:grid;gap:16px">
                <div class="form-grid" style="grid-template-columns:1fr 1fr">
                    <label>Template Name *
                        <input type="text" name="title" required value="{{ old('title', $template->title ?? '') }}" placeholder="Enter template name (e.g., Monthly Report)">
                    </label>
                    <label>Category *
                        <input type="text" name="category" required list="tpl-categories" value="{{ old('category', $template->category ?? '') }}" placeholder="Enter category (e.g., Academic, General)">
                        <datalist id="tpl-categories">
                            @foreach(['Academic', 'Admit Card', 'Birthday Card', 'Bonafide', 'Certificate', 'Course Certificate', 'Fee Receipt', 'General', 'Id Card', 'Interactive', 'Marksheet', 'Staff Id Card', 'Transfer Certificate'] as $cat)
                                <option value="{{ $cat }}">
                            @endforeach
                        </datalist>
                    </label>
                </div>

                <div>
                    <strong style="display:block;font-size:12px;margin-bottom:6px">Thumbnail Preview Image <small style="font-weight:400;color:var(--muted)">(Optional)</small></strong>
                    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
                        <label style="width:128px;height:106px;border:1.5px dashed #cbd5e1;border-radius:10px;display:grid;place-content:center;text-align:center;cursor:pointer;background:#f8fafc;overflow:hidden;position:relative">
                            <input type="file" name="thumbnail" id="tpl-thumb-input" accept=".jpg,.jpeg,.png,.webp" style="display:none">
                            <img id="tpl-thumb-preview" src="{{ $template?->thumbnail_path ?? '' }}" alt="" style="width:100%;height:100%;object-fit:cover;{{ $template?->thumbnail_path ? '' : 'display:none;' }}">
                            <div id="tpl-thumb-placeholder" style="{{ $template?->thumbnail_path ? 'display:none;' : '' }}color:var(--muted);font-size:11px;padding:8px">
                                <x-erp-icon name="download" style="width:22px;height:22px;display:block;margin:0 auto 4px"/>
                                Click to upload
                            </div>
                        </label>
                        <div style="font-size:12px;color:var(--muted);line-height:1.5">
                            Upload a screenshot of this template for faster gallery loading across all schools.<br>
                            Accepted: JPG, PNG, WebP — Max 2MB
                        </div>
                    </div>
                </div>

                <div>
                    <strong style="display:block;font-size:12px;margin-bottom:6px">Content <em style="color:#dc2626;font-style:normal">*</em></strong>
                    <div style="border:1px solid #cbd8e1;border-radius:10px;overflow:hidden;background:#fff">
                        <div class="tpl-toolbar" role="toolbar" aria-label="Editor toolbar">
                            <button type="button" data-cmd="bold" title="Bold"><strong>B</strong></button>
                            <button type="button" data-cmd="italic" title="Italic"><em>I</em></button>
                            <button type="button" data-cmd="underline" title="Underline"><u>U</u></button>
                            <button type="button" data-cmd="removeFormat" title="Clear formatting">✕</button>
                            <span class="tb-sep"></span>
                            <select id="tpl-font-select" title="Font size" style="height:28px;border:1px solid #d5e0ea;border-radius:5px;font-size:11.5px;padding:0 6px">
                                <option value="3">Normal</option>
                                <option value="4">Medium</option>
                                <option value="5">Large</option>
                                <option value="6">Heading</option>
                            </select>
                            <input type="color" id="tpl-color-pick" value="#0f172a" title="Text color" style="width:28px;height:28px;border:1px solid #d5e0ea;border-radius:5px;padding:2px;background:#fff">
                            <span class="tb-sep"></span>
                            <button type="button" data-cmd="insertUnorderedList" title="Bullet list">• List</button>
                            <button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
                            <button type="button" id="tpl-insert-table" title="Insert table">⊞ Table</button>
                            <button type="button" id="tpl-insert-link" title="Insert link">🔗</button>
                            <span class="tb-sep"></span>
                            <button type="button" id="tpl-code-toggle" title="Toggle HTML Code View" style="margin-left:auto;font-weight:750">&lt;/&gt; Code View</button>
                        </div>
                        <div id="tpl-wysiwyg" contenteditable="true" style="min-height:320px;padding:16px;outline:none;font-size:13.5px;line-height:1.6;overflow:auto">{!! old('content_html', $template->content_html ?? '<table style="width:100%;border-collapse:collapse;font-family:Arial,sans-serif;border:2px solid #0284c7"><tr><td style="padding:18px;text-align:center;background:#f0f9ff"><h2 style="margin:0;color:#0c2340">[school_name]</h2><p style="margin:4px 0 0;color:#475569;font-size:12px">[school_address]</p></td></tr><tr><td style="padding:20px"><p>This is to certify that <strong>[student_name]</strong> (Admission No: <strong>[admission_no]</strong>), son/daughter of <strong>[father_name]</strong>, is a bonafide student of Class <strong>[class_name]</strong> for session <strong>[academic_session]</strong>.</p></td></tr></table>') !!}</div>
                        <textarea name="content_html" id="tpl-code-area" hidden style="width:100%;min-height:320px;padding:14px;border:0;font-family:Consolas,monospace;font-size:12.5px;outline:none;resize:vertical"></textarea>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:8px">
                    <a href="{{ route('platform.templates') }}" class="button secondary">Cancel</a>
                    <button type="submit" class="button btn-orange"><x-erp-icon name="check"/> Save Template</button>
                </div>
            </div>
        </section>

        {{-- Right Sidebar: Available Placeholders --}}
        <aside class="card" style="position:sticky;top:82px">
            <header class="card-header" style="padding:12px 14px;min-height:auto">
                <div>
                    <h2 style="font-size:14px">&lt;/&gt; Available Placeholders</h2>
                    <p style="font-size:11px">Click any tag to insert into editor</p>
                </div>
                <div class="row-actions" style="gap:6px">
                    <button type="button" class="button secondary" style="min-height:28px;padding:3px 9px;font-size:11px;border-color:#93c5fd;color:#0284c7" data-modal-open="ai-assist-modal">AI Assist</button>
                    <span class="badge cyan">{{ count($allTagsFlat) }}+ tags</span>
                </div>
            </header>
            <div class="card-body" style="padding:12px 14px;max-height:540px;overflow:auto">
                <input type="search" id="placeholder-search" placeholder="Search placeholders... e.g. father" style="width:100%;min-height:34px;border:1px solid #cbd8e1;border-radius:7px;padding:6px 10px;font-size:12px;margin-bottom:12px">

                @foreach($placeholderGroups as $grp => $tags)
                    <div class="ph-group" style="margin-bottom:12px">
                        <strong style="display:block;font-size:11.5px;color:#0284c7;margin-bottom:6px">{{ $grp }}</strong>
                        <div style="display:flex;flex-wrap:wrap;gap:5px">
                            @foreach($tags as $tag)
                                <button type="button" class="ph-tag" data-tag="{{ $tag }}">{{ $tag }}</button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </aside>
    </div>
</form>

{{-- AI Assist Modal --}}
<div id="ai-assist-modal" data-modal hidden style="position:fixed;inset:0;background:rgba(15,23,42,.55);display:grid;place-items:center;z-index:60;padding:16px">
    <section class="card" style="width:min(100%,680px)">
        <header class="card-header" style="background:#0284c7;color:#fff">
            <div><h2 style="color:#fff">Generate/Modify Template with AI</h2></div>
            <button type="button" class="icon-button" data-modal-close style="background:rgba(255,255,255,.15);border-color:transparent;color:#fff">✕</button>
        </header>
        <div class="card-body" style="display:grid;gap:14px">
            <div style="background:#0891b2;color:#fff;padding:12px 16px;border-radius:8px;font-size:12.5px;line-height:1.55">
                <strong>ⓘ How to use this:</strong><br>
                1. <strong>Copy</strong> the generated prompt below.<br>
                2. <strong>Open</strong> Gemini, ChatGPT, or Claude using the buttons below.<br>
                3. <strong>Upload</strong> a screenshot/image of your target certificate/ID card design to the AI.<br>
                4. <strong>Paste</strong> the copied prompt and send it.<br>
                5. Copy the HTML code the AI gives you, and paste it into the editor's <strong>Code View (&lt;/&gt;)</strong>.
            </div>
            <div>
                <strong style="display:block;font-size:12.5px;margin-bottom:6px">Optimized AI Prompt <small style="font-weight:400;color:var(--muted)">(Ready to copy)</small></strong>
                <textarea id="ai-prompt-text" rows="9" readonly style="width:100%;border:1px solid #cbd8e1;border-radius:8px;padding:10px;font-family:Consolas,monospace;font-size:11.5px;line-height:1.5;background:#f8fafc">Act as an expert HTML/CSS designer. I am uploading an image of a target design. Please CREATE an HTML template to match the uploaded image as closely as possible.

REQUIREMENTS:
1. Use pure HTML and inline CSS. Do not use external stylesheets.
2. Use standard table structures and basic inline styles so it renders cleanly and prints reliably.
3. The design must be modern, responsive, and print ready.
4. Only return the HTML code. Do not wrap it in &lt;html&gt; or &lt;body&gt; tags.

AVAILABLE PLACEHOLDERS (Use these to populate dynamic data):
- Student: [student_name], [first_name], [last_name], [dob], [gender], [admission_no], [roll_no], [class_name], [section_name], [blood_group], [student_photo], [qr_code]
- Parents: [father_name], [mother_name], [guardian_phone], [permanent_address]
- School: [school_name], [school_address], [school_logo], [academic_session], [issue_date], [principal_signature]</textarea>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
                <div class="row-actions">
                    <a class="button secondary" href="https://gemini.google.com" target="_blank" rel="noopener">↗ Open Gemini</a>
                    <a class="button secondary" href="https://chatgpt.com" target="_blank" rel="noopener">↗ Open ChatGPT</a>
                    <a class="button secondary" href="https://claude.ai" target="_blank" rel="noopener">↗ Open Claude</a>
                </div>
                <div class="row-actions">
                    <button type="button" class="button secondary" data-modal-close>Close</button>
                    <button type="button" class="button btn-orange" id="copy-ai-prompt-btn">Copy Prompt</button>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
.tpl-toolbar{display:flex;align-items:center;flex-wrap:wrap;gap:4px;padding:8px 10px;background:#f8fafc;border-bottom:1px solid #dbe4ee}
.tpl-toolbar button{border:1px solid #dbe4ee;background:#fff;border-radius:5px;padding:4px 9px;font-size:12px;color:#334155;min-height:28px}
.tpl-toolbar button:hover{background:#e0f2fe;border-color:#7dd3fc;color:#0369a1}
.tb-sep{width:1px;height:18px;background:#cbd5e1;margin:0 3px}
.ph-tag{border:0;background:#1e293b;color:#f8fafc;font-family:Consolas,monospace;font-size:11px;padding:3px 7px;border-radius:5px;cursor:pointer}
.ph-tag:hover{background:#0284c7;color:#fff}
</style>

<script>
(() => {
    const wysiwyg = document.getElementById('tpl-wysiwyg');
    const codeArea = document.getElementById('tpl-code-area');
    const codeToggle = document.getElementById('tpl-code-toggle');
    const form = document.getElementById('tpl-editor-form');
    let isCodeView = false;

    document.querySelectorAll('.tpl-toolbar [data-cmd]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (isCodeView) return;
            wysiwyg.focus();
            document.execCommand(btn.dataset.cmd, false, null);
        });
    });

    document.getElementById('tpl-font-select')?.addEventListener('change', (e) => {
        if (!isCodeView) { wysiwyg.focus(); document.execCommand('fontSize', false, e.target.value); }
    });
    document.getElementById('tpl-color-pick')?.addEventListener('input', (e) => {
        if (!isCodeView) { wysiwyg.focus(); document.execCommand('foreColor', false, e.target.value); }
    });
    document.getElementById('tpl-insert-table')?.addEventListener('click', () => {
        if (isCodeView) return;
        wysiwyg.focus();
        document.execCommand('insertHTML', false, '<table style="width:100%;border-collapse:collapse;margin:8px 0" border="1"><tr><td style="padding:6px">Label</td><td style="padding:6px">[value]</td></tr></table>');
    });
    document.getElementById('tpl-insert-link')?.addEventListener('click', () => {
        if (isCodeView) return;
        const url = prompt('Enter URL:', 'https://');
        if (url) { wysiwyg.focus(); document.execCommand('createLink', false, url); }
    });

    codeToggle?.addEventListener('click', () => {
        isCodeView = !isCodeView;
        if (isCodeView) {
            codeArea.value = wysiwyg.innerHTML;
            wysiwyg.hidden = true;
            codeArea.hidden = false;
            codeToggle.style.background = '#0284c7';
            codeToggle.style.color = '#fff';
        } else {
            wysiwyg.innerHTML = codeArea.value;
            codeArea.hidden = true;
            wysiwyg.hidden = false;
            codeToggle.style.background = '';
            codeToggle.style.color = '';
        }
    });

    form?.addEventListener('submit', () => {
        if (!isCodeView) codeArea.value = wysiwyg.innerHTML;
    });

    document.querySelectorAll('.ph-tag').forEach(btn => {
        btn.addEventListener('click', () => {
            const tag = btn.dataset.tag;
            if (isCodeView) {
                const start = codeArea.selectionStart || 0;
                codeArea.value = codeArea.value.slice(0, start) + tag + codeArea.value.slice(codeArea.selectionEnd || start);
                codeArea.focus();
            } else {
                wysiwyg.focus();
                document.execCommand('insertText', false, tag);
            }
        });
    });

    document.getElementById('placeholder-search')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.ph-group').forEach(grp => {
            let visible = 0;
            grp.querySelectorAll('.ph-tag').forEach(btn => {
                const match = btn.dataset.tag.toLowerCase().includes(q);
                btn.hidden = !match;
                if (match) visible++;
            });
            grp.hidden = visible === 0;
        });
    });

    document.getElementById('tpl-thumb-input')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            const img = document.getElementById('tpl-thumb-preview');
            const ph = document.getElementById('tpl-thumb-placeholder');
            if (img) { img.src = ev.target.result; img.style.display = 'block'; }
            if (ph) ph.style.display = 'none';
        };
        reader.readAsDataURL(file);
    });

    document.getElementById('copy-ai-prompt-btn')?.addEventListener('click', function () {
        const txt = document.getElementById('ai-prompt-text')?.value || '';
        navigator.clipboard?.writeText(txt);
        this.textContent = 'Copied!';
        setTimeout(() => this.textContent = 'Copy Prompt', 1800);
    });
})();
</script>
@endsection
