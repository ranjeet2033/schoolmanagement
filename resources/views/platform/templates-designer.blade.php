@extends('erp.layout')
@section('title', 'Canvas Designer')
@section('content')
<div class="designer-shell">
    {{-- Top Purple Studio Bar --}}
    <form method="post" action="{{ route('platform.templates.save') }}" id="designer-save-form" class="designer-topbar">
        @csrf
        @if($template)<input type="hidden" name="id" value="{{ $template->id }}">@endif
        <input type="hidden" name="content_html" id="designer-content-html">
        <input type="hidden" name="design_json" id="designer-design-json">
        <input type="hidden" name="preview_text" value="Canvas Designer Template">

        <div class="row-actions">
            <a href="{{ route('platform.templates') }}" class="button" style="background:rgba(255,255,255,.16);color:#fff;min-height:34px">← Templates</a>
            <input type="text" name="title" id="designer-title" required value="{{ $template->title ?? 'Untitled design — name it here' }}" class="designer-title-input">
        </div>

        <div class="row-actions">
            <label style="color:#e0e7ff;font-size:11.5px;display:flex;align-items:center;gap:6px">Category
                <select name="category" id="designer-category" style="min-height:32px;border-radius:6px;border:0;padding:4px 8px;font-size:12px">
                    @foreach(['Id Card', 'Staff Id Card', 'Certificate', 'Course Certificate', 'Admit Card', 'Marksheet', 'Bonafide', 'Birthday Card', 'Fee Receipt'] as $cat)
                        <option value="{{ $cat }}" @selected(($template->category ?? 'Id Card') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </label>
            <label style="color:#e0e7ff;font-size:11.5px;display:flex;align-items:center;gap:6px">Card size (mm)
                <select id="designer-size-preset" style="min-height:32px;border-radius:6px;border:0;padding:4px 8px;font-size:12px">
                    <option value="54x85.6">CR80 Portrait — 54 × 85.6</option>
                    <option value="85.6x54">CR80 Landscape — 85.6 × 54</option>
                    <option value="210x297">A4 Portrait — 210 × 297</option>
                    <option value="297x210">A4 Landscape — 297 × 210</option>
                </select>
            </label>
            <input type="number" step="0.1" id="designer-w" value="54" style="width:58px;min-height:32px;border-radius:6px;border:0;padding:4px 6px;font-size:12px;text-align:center">
            <input type="number" step="0.1" id="designer-h" value="85.6" style="width:58px;min-height:32px;border-radius:6px;border:0;padding:4px 6px;font-size:12px;text-align:center">
            <button type="submit" class="button" style="background:#06b6d4;color:#fff;min-height:34px;padding:6px 14px"><x-erp-icon name="check"/> Save</button>
        </div>
    </form>

    <div class="designer-body">
        {{-- Left Panel: Fields & Blocks --}}
        <aside class="designer-left">
            <div class="designer-tabs">
                <button type="button" class="active" data-dtab="fields">Fields</button>
                <button type="button" data-dtab="elements">Elements</button>
            </div>

            <div class="designer-left-scroll" id="dtab-fields">
                <div class="d-sec-title">START WITH A LAYOUT</div>
                <div class="d-layout-row">
                    <button type="button" class="d-mini-btn" data-preset="photo-top">Photo on top</button>
                    <button type="button" class="d-mini-btn" data-preset="photo-left">Photo on left</button>
                    <button type="button" class="d-mini-btn" data-preset="colored-header">Coloured header</button>
                </div>

                <div class="d-sec-title">ADD A BLOCK</div>
                <div class="d-block-grid">
                    <button type="button" class="d-mini-btn" data-add-text="[student_name] | Class [class_name]">Name + class</button>
                    <button type="button" class="d-mini-btn" data-add-text="Adm: [admission_no] · Roll: [roll_no]">ID details</button>
                    <button type="button" class="d-mini-btn" data-add-image="[student_photo]">Photo box</button>
                    <button type="button" class="d-mini-btn" data-add-image="[qr_code]">QR + verify</button>
                </div>

                <input type="search" id="designer-field-search" placeholder="Search fields..." style="width:100%;min-height:32px;border:1px solid #cbd8e1;border-radius:6px;padding:5px 9px;font-size:12px;margin:10px 0">

                <div class="d-sec-title">IMAGES</div>
                <div class="d-field-list">
                    @foreach([['Student Photo', '[student_photo]'], ['School Logo', '[school_logo]'], ['QR Code (verify)', '[qr_code]'], ['Principal Signature', '[principal_signature]']] as [$lbl, $tag])
                        <button type="button" class="d-field-item" data-add-image="{{ $tag }}"><span>🖼 {{ $lbl }}</span><span>+</span></button>
                    @endforeach
                </div>

                <div class="d-sec-title" style="margin-top:12px">STUDENT</div>
                <div class="d-field-list">
                    @foreach([
                        ['Student Name', '[student_name]'], ['Admission No.', '[admission_no]'], ['Roll No.', '[roll_no]'],
                        ['Class & Section', '[class_name] [section_name]'], ['Date of Birth', '[dob]'],
                        ['Blood Group', '[blood_group]'], ['Father Name', '[father_name]'], ['Phone', '[guardian_phone]'],
                    ] as [$lbl, $tag])
                        <button type="button" class="d-field-item" data-add-text="{{ $tag }}"><span><strong>A</strong> {{ $lbl }}</span><span>+</span></button>
                    @endforeach
                </div>
            </div>

            <div class="designer-left-scroll" id="dtab-elements" hidden>
                <div class="d-sec-title">SHAPES &amp; TEXT</div>
                <div class="d-field-list">
                    <button type="button" class="d-field-item" data-add-text="Heading Text"><span><strong>A</strong> Add Heading</span><span>+</span></button>
                    <button type="button" class="d-field-item" data-add-shape="rect"><span>□ Rectangle / Header Bar</span><span>+</span></button>
                    <button type="button" class="d-field-item" data-add-shape="circle"><span>○ Circle Badge</span><span>+</span></button>
                    <button type="button" class="d-field-item" data-add-shape="line"><span>— Divider Line</span><span>+</span></button>
                </div>
            </div>
        </aside>

        {{-- Center Stage --}}
        <section class="designer-stage-wrap">
            <div class="designer-toolbar">
                <div class="row-actions" style="gap:4px">
                    <button type="button" class="d-side-btn active" data-side="front">Front</button>
                    <button type="button" class="d-side-btn" data-side="back">Back</button>
                </div>
                <span class="tb-sep"></span>
                <button type="button" class="d-tool-btn" data-add-text="Text Label">A Text</button>
                <button type="button" class="d-tool-btn" data-add-shape="rect">□ Rect</button>
                <button type="button" class="d-tool-btn" data-add-shape="circle">○ Circle</button>
                <button type="button" class="d-tool-btn" data-add-shape="line">— Line</button>
                <button type="button" class="d-tool-btn" data-add-image="[student_photo]">🖼 Image</button>
                <span class="tb-sep"></span>
                <button type="button" class="d-tool-btn" id="d-delete-el" title="Delete selected">🗑 Delete</button>
                <button type="button" class="d-tool-btn" id="d-preview-toggle" title="Toggle sample data preview">👁 Preview</button>
                <span style="margin-left:auto;font-size:11.5px;color:var(--muted)" id="d-zoom-label">100%</span>
            </div>

            <div class="designer-canvas-area">
                <div>
                    <div id="designer-canvas" class="designer-canvas" style="width:270px;height:428px;background:#ffffff"></div>
                    <div id="designer-dim-label" style="text-align:center;font-size:11px;color:#64748b;margin-top:8px">54 × 85.6 mm</div>
                </div>
            </div>
        </section>

        {{-- Right Properties Panel --}}
        <aside class="designer-right">
            <div class="d-sec-title">PROPERTIES</div>
            <div style="margin-bottom:12px">
                <small style="display:block;color:var(--muted);margin-bottom:6px">Card background</small>
                <div style="display:flex;flex-wrap:wrap;gap:6px">
                    @foreach(['#ffffff', '#f0f9ff', '#fefce8', '#fdf2f8', '#0c2340', '#1d4ed8', '#0284c7', '#16a34a', '#7c3aed'] as $bg)
                        <button type="button" class="d-bg-swatch" data-bg="{{ $bg }}" style="background:{{ $bg }}"></button>
                    @endforeach
                </div>
            </div>

            <div id="d-el-props" hidden style="display:grid;gap:8px;padding:10px;border:1px solid var(--line);border-radius:8px;background:#f8fafc;margin-bottom:12px">
                <strong style="font-size:11.5px">Selected Element</strong>
                <label style="font-size:11px;display:grid;gap:3px">Content<input type="text" id="prop-text" style="padding:5px;border:1px solid #cbd8e1;border-radius:5px;font-size:12px"></label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
                    <label style="font-size:11px;display:grid;gap:3px">Size (px)<input type="number" id="prop-size" min="8" max="60" style="padding:4px;border:1px solid #cbd8e1;border-radius:5px;font-size:12px"></label>
                    <label style="font-size:11px;display:grid;gap:3px">Color<input type="color" id="prop-color" style="width:100%;height:30px;border:1px solid #cbd8e1;border-radius:5px"></label>
                </div>
            </div>

            <div id="d-empty-hint" style="font-size:11.5px;color:#64748b;line-height:1.55;margin-bottom:14px">
                Click a field or shape on the left to add it, then drag to position.<br>
                "Preview" shows sample student data.
            </div>

            <div class="d-sec-title">LAYERS</div>
            <div id="d-layers-list" style="display:grid;gap:4px;font-size:11.5px;color:#475569"></div>
        </aside>
    </div>
</div>

<style>
.designer-shell{border:1px solid var(--line);border-radius:12px;overflow:hidden;background:#fff}
.designer-topbar{background:linear-gradient(90deg,#6d28d9,#4f46e5);padding:10px 14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.designer-title-input{background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.25);border-radius:7px;padding:6px 10px;font-size:13px;font-weight:700;min-width:220px}
.designer-title-input::placeholder{color:#e0e7ff}
.designer-body{display:grid;grid-template-columns:250px minmax(0,1fr) 230px;min-height:600px}
.designer-left{border-right:1px solid var(--line);display:flex;flex-direction:column;background:#fff}
.designer-tabs{display:grid;grid-template-columns:1fr 1fr;border-bottom:1px solid var(--line)}
.designer-tabs button{border:0;background:#f8fafc;padding:9px;font-size:12px;font-weight:700;color:var(--muted)}
.designer-tabs button.active{background:#fff;color:#4f46e5;border-bottom:2px solid #4f46e5}
.designer-left-scroll{padding:12px;overflow:auto;max-height:560px}
.d-sec-title{font-size:10px;font-weight:800;letter-spacing:.06em;color:#64748b;margin-bottom:6px}
.d-layout-row{display:grid;grid-template-columns:repeat(3,1fr);gap:5px;margin-bottom:12px}
.d-block-grid{display:grid;grid-template-columns:1fr 1fr;gap:5px}
.d-mini-btn{border:1px solid var(--line);background:#fff;border-radius:6px;padding:6px;font-size:10.5px;font-weight:650;color:var(--ink)}
.d-mini-btn:hover{border-color:#4f46e5;background:#eef2ff;color:#4338ca}
.d-field-list{display:grid;gap:4px}
.d-field-item{display:flex;justify-content:space-between;align-items:center;padding:6px 8px;border:1px solid var(--line);border-radius:6px;background:#fff;font-size:11.5px;text-align:left}
.d-field-item:hover{border-color:#0284c7;background:#f0f9ff}
.designer-stage-wrap{display:flex;flex-direction:column;background:#eef2f6}
.designer-toolbar{background:#fff;border-bottom:1px solid var(--line);padding:7px 12px;display:flex;align-items:center;flex-wrap:wrap;gap:6px}
.d-side-btn,.d-tool-btn{border:1px solid var(--line);background:#fff;border-radius:6px;padding:4px 9px;font-size:11.5px;font-weight:650}
.d-side-btn.active{background:#4f46e5;color:#fff;border-color:#4f46e5}
.designer-canvas-area{flex:1;display:grid;place-items:center;padding:24px;overflow:auto}
.designer-canvas{position:relative;box-shadow:0 12px 34px rgba(15,23,42,.15);border-radius:6px;overflow:hidden;border:1px solid #cbd5e1}
.d-el{position:absolute;cursor:move;user-select:none;padding:2px 4px;border:1px dashed transparent}
.d-el.active{border-color:#4f46e5;background:rgba(79,70,229,.06)}
.designer-right{border-left:1px solid var(--line);padding:12px;background:#fff}
.d-bg-swatch{width:22px;height:22px;border-radius:5px;border:1px solid #cbd5e1}
@media(max-width:1020px){.designer-body{grid-template-columns:1fr}}
</style>

<script>
(() => {
    const canvas = document.getElementById('designer-canvas');
    const layersList = document.getElementById('d-layers-list');
    const propsBox = document.getElementById('d-el-props');
    const emptyHint = document.getElementById('d-empty-hint');
    const propText = document.getElementById('prop-text');
    const propSize = document.getElementById('prop-size');
    const propColor = document.getElementById('prop-color');
    const sampleMap = {
        '[student_name]': 'Aarav Sharma', '[admission_no]': 'ADM-2026-041', '[roll_no]': '14',
        '[class_name]': 'Class 10', '[section_name]': 'A', '[dob]': '14 Aug 2011',
        '[blood_group]': 'O+', '[father_name]': 'Rajesh Sharma', '[guardian_phone]': '+91 98765 43210',
        '[school_name]': 'JUST eCAMPUS Academy', '[student_photo]': 'PHOTO', '[school_logo]': 'LOGO',
        '[qr_code]': 'QR', '[principal_signature]': 'Sign',
    };

    let state = {
        side: 'front',
        bg: '#ffffff',
        preview: false,
        elements: [],
        selectedId: null,
    };

    const existingJson = @json($template?->design_json);
    if (existingJson) {
        try {
            const parsed = JSON.parse(existingJson);
            if (Array.isArray(parsed.elements)) state.elements = parsed.elements;
            if (parsed.bg) { state.bg = parsed.bg; canvas.style.background = parsed.bg; }
        } catch (e) {}
    }

    function render() {
        canvas.innerHTML = '';
        canvas.style.background = state.bg;
        layersList.innerHTML = '';

        const visible = state.elements.filter(el => el.side === state.side);
        visible.forEach((el, idx) => {
            const node = document.createElement('div');
            node.className = 'd-el' + (el.id === state.selectedId ? ' active' : '');
            node.style.left = el.x + 'px';
            node.style.top = el.y + 'px';
            if (el.kind === 'rect') {
                node.style.width = el.w + 'px';
                node.style.height = el.h + 'px';
                node.style.background = el.color;
            } else if (el.kind === 'circle') {
                node.style.width = el.w + 'px';
                node.style.height = el.w + 'px';
                node.style.borderRadius = '50%';
                node.style.background = el.color;
            } else if (el.kind === 'line') {
                node.style.width = el.w + 'px';
                node.style.height = '2px';
                node.style.background = el.color;
            } else if (el.kind === 'image') {
                node.style.width = el.w + 'px';
                node.style.height = el.h + 'px';
                node.style.border = '1.5px solid #94a3b8';
                node.style.background = '#f1f5f9';
                node.style.display = 'grid';
                node.style.placeItems = 'center';
                node.style.fontSize = '10px';
                node.style.fontWeight = '700';
                node.style.color = '#475569';
                node.textContent = el.text;
            } else {
                node.style.fontSize = el.size + 'px';
                node.style.color = el.color;
                node.style.fontWeight = el.bold ? '700' : '500';
                let txt = el.text;
                if (state.preview) {
                    Object.entries(sampleMap).forEach(([k, v]) => { txt = txt.replaceAll(k, v); });
                }
                node.textContent = txt;
            }

            node.addEventListener('mousedown', (ev) => {
                ev.stopPropagation();
                state.selectedId = el.id;
                const startX = ev.clientX, startY = ev.clientY, origX = el.x, origY = el.y;
                const onMove = (m) => {
                    el.x = Math.max(0, origX + (m.clientX - startX));
                    el.y = Math.max(0, origY + (m.clientY - startY));
                    node.style.left = el.x + 'px';
                    node.style.top = el.y + 'px';
                };
                const onUp = () => {
                    document.removeEventListener('mousemove', onMove);
                    document.removeEventListener('mouseup', onUp);
                    syncProps();
                };
                document.addEventListener('mousemove', onMove);
                document.addEventListener('mouseup', onUp);
                render();
            });
            canvas.appendChild(node);

            const lbtn = document.createElement('button');
            lbtn.type = 'button';
            lbtn.className = 'd-field-item';
            lbtn.innerHTML = `<span>${idx + 1}. ${el.text || el.kind}</span>`;
            lbtn.addEventListener('click', () => { state.selectedId = el.id; render(); });
            layersList.appendChild(lbtn);
        });
        syncProps();
    }

    function syncProps() {
        const el = state.elements.find(x => x.id === state.selectedId);
        propsBox.hidden = !el;
        emptyHint.hidden = !!el;
        if (el) {
            propText.value = el.text || '';
            propSize.value = el.size || 13;
            propColor.value = el.color || '#0f172a';
        }
    }

    function addEl(opts) {
        const id = 'el_' + Date.now() + '_' + Math.floor(Math.random() * 999);
        state.elements.push(Object.assign({ id, side: state.side, kind: 'text', text: 'Text', x: 24, y: 30 + (state.elements.length * 18) % 240, w: 72, h: 72, size: 13, color: '#0f172a', bold: false }, opts));
        state.selectedId = id;
        render();
    }

    document.querySelectorAll('[data-add-text]').forEach(b => b.addEventListener('click', () => addEl({ kind: 'text', text: b.dataset.addText })));
    document.querySelectorAll('[data-add-image]').forEach(b => b.addEventListener('click', () => addEl({ kind: 'image', text: b.dataset.addImage, w: 68, h: 76 })));
    document.querySelectorAll('[data-add-shape]').forEach(b => b.addEventListener('click', () => {
        const s = b.dataset.addShape;
        addEl({ kind: s, text: s, w: s === 'line' ? 180 : 120, h: s === 'rect' ? 44 : 44, color: '#0284c7' });
    }));

    document.querySelectorAll('[data-preset]').forEach(b => b.addEventListener('click', () => {
        state.elements = state.elements.filter(e => e.side !== state.side);
        if (b.dataset.preset === 'colored-header') {
            addEl({ kind: 'rect', text: 'Header', x: 0, y: 0, w: 300, h: 58, color: '#0284c7' });
            addEl({ kind: 'text', text: '[school_name]', x: 20, y: 18, size: 14, color: '#ffffff', bold: true });
            addEl({ kind: 'image', text: '[student_photo]', x: 96, y: 74, w: 76, h: 86 });
            addEl({ kind: 'text', text: '[student_name]', x: 64, y: 174, size: 15, color: '#0f172a', bold: true });
            addEl({ kind: 'text', text: 'Adm: [admission_no] · [class_name]', x: 48, y: 200, size: 11, color: '#475569' });
        } else if (b.dataset.preset === 'photo-left') {
            addEl({ kind: 'image', text: '[student_photo]', x: 18, y: 40, w: 70, h: 82 });
            addEl({ kind: 'text', text: '[student_name]', x: 102, y: 44, size: 14, color: '#0f172a', bold: true });
            addEl({ kind: 'text', text: 'Roll: [roll_no]', x: 102, y: 68, size: 12, color: '#475569' });
        } else {
            addEl({ kind: 'image', text: '[student_photo]', x: 96, y: 24, w: 76, h: 86 });
            addEl({ kind: 'text', text: '[student_name]', x: 68, y: 124, size: 15, color: '#0f172a', bold: true });
        }
    }));

    document.querySelectorAll('.d-bg-swatch').forEach(b => b.addEventListener('click', () => { state.bg = b.dataset.bg; render(); }));
    document.querySelectorAll('.d-side-btn').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.d-side-btn').forEach(x => x.classList.remove('active'));
        b.classList.add('active');
        state.side = b.dataset.side;
        state.selectedId = null;
        render();
    }));
    document.querySelectorAll('[data-dtab]').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('[data-dtab]').forEach(x => x.classList.remove('active'));
        b.classList.add('active');
        document.getElementById('dtab-fields').hidden = b.dataset.dtab !== 'fields';
        document.getElementById('dtab-elements').hidden = b.dataset.dtab !== 'elements';
    }));

    document.getElementById('d-preview-toggle')?.addEventListener('click', () => { state.preview = !state.preview; render(); });
    document.getElementById('d-delete-el')?.addEventListener('click', () => {
        state.elements = state.elements.filter(x => x.id !== state.selectedId);
        state.selectedId = null;
        render();
    });
    propText?.addEventListener('input', () => { const el = state.elements.find(x => x.id === state.selectedId); if (el) { el.text = propText.value; render(); } });
    propSize?.addEventListener('input', () => { const el = state.elements.find(x => x.id === state.selectedId); if (el) { el.size = parseInt(propSize.value || '13', 10); render(); } });
    propColor?.addEventListener('input', () => { const el = state.elements.find(x => x.id === state.selectedId); if (el) { el.color = propColor.value; render(); } });

    const sizePreset = document.getElementById('designer-size-preset');
    const wIn = document.getElementById('designer-w');
    const hIn = document.getElementById('designer-h');
    function updateCanvasSize() {
        const w = parseFloat(wIn.value || '54'), h = parseFloat(hIn.value || '85.6');
        const scale = w > 120 ? 1.8 : 5;
        canvas.style.width = Math.round(w * scale) + 'px';
        canvas.style.height = Math.round(h * scale) + 'px';
        document.getElementById('designer-dim-label').textContent = `${w} × ${h} mm`;
    }
    sizePreset?.addEventListener('change', () => {
        const [w, h] = sizePreset.value.split('x');
        wIn.value = w; hIn.value = h;
        updateCanvasSize();
    });
    [wIn, hIn].forEach(i => i?.addEventListener('input', updateCanvasSize));

    document.getElementById('designer-field-search')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.d-field-item').forEach(btn => {
            btn.hidden = !btn.textContent.toLowerCase().includes(q);
        });
    });

    document.getElementById('designer-save-form')?.addEventListener('submit', () => {
        document.getElementById('designer-design-json').value = JSON.stringify({ bg: state.bg, elements: state.elements });
        document.getElementById('designer-content-html').value = canvas.outerHTML;
    });

    render();
})();
</script>
@endsection
