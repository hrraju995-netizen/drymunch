@extends('admin.layout')

@php
    $isEdit = (bool) $page;
    $title = $isEdit ? "Edit /{$page->slug}" : 'Create New CMS Page';
    $actionUrl = $isEdit ? route('admin.pages.update', $page->id) : route('admin.pages.store');
@endphp

@section('title', "{$title} — Dry Munch Admin")
@section('heading', $isEdit ? "Edit Page: {$page->title}" : 'Visual Page Builder — New Page')
@section('subheading', 'Write rich formatted content without coding and optionally pin it to the Header Menu')

@section('actions')
    @if ($isEdit)
        @php
            $liveUrl = rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/' . $page->slug;
        @endphp
        <button type="button" class="btn btn-amber" data-preview-url="{{ $liveUrl }}" data-preview-title="Live Preview — /{{ $page->slug }}">👁 Live Preview</button>
        <a href="{{ route('admin.pages.show', $page->id) }}" class="btn btn-outline">View Page</a>
    @endif
    <a href="{{ route('admin.pages') }}" class="btn btn-outline">← All Pages</a>
@endsection

@section('content')
<form id="pageBuilderForm" method="POST" action="{{ $actionUrl }}">
    @csrf
    @if ($isEdit)
        @method('PATCH')
    @endif

    <div class="grid-studio">
        <div>
            <div class="card">
                <div class="card-header">
                    <h2>Page Headline &amp; URL</h2>
                    @if ($isEdit)
                        <a href="{{ rtrim(config('drymunch.frontend_url', 'http://localhost:3000'), '/') }}/{{ $page->slug }}" target="_blank" class="btn btn-outline btn-sm">Preview Live ↗</a>
                    @endif
                </div>

                <div class="form-row">
                    <div>
                        <label class="field">Page Title *</label>
                        <input id="pageTitleInput" type="text" name="title" value="{{ old('title', $page?->title) }}" placeholder="e.g. Corporate Gift Boxes" required>
                    </div>
                    @if (!$isEdit)
                        <div>
                            <label class="field">URL Slug (auto if blank)</label>
                            <input id="pageSlugInput" type="text" name="slug" value="{{ old('slug') }}" placeholder="e.g. corporate-gifts">
                        </div>
                    @else
                        <div>
                            <label class="field">Live URL Route</label>
                            <input type="text" value="/{{ $page->slug }}" disabled>
                        </div>
                    @endif
                </div>

                <div class="form-row">
                    <div>
                        <label class="field">Eyebrow Pill (optional)</label>
                        <input type="text" name="eyebrow" value="{{ old('eyebrow', $page?->eyebrow) }}" placeholder="e.g. B2B &amp; GIFTING">
                    </div>
                    <div>
                        <label class="field">Hero Subtitle (optional)</label>
                        <input type="text" name="hero_subtitle" value="{{ old('hero_subtitle', $page?->hero_subtitle) }}" placeholder="Short welcoming sentence under the title">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Visual Page Content Editor</h2>
                    <button type="button" id="toggleSourceBtn" class="btn btn-outline btn-sm" onclick="toggleEditorMode()">&lt;/&gt; HTML Source</button>
                </div>

                <div id="visualToolbar" style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;padding:8px;background:#FAF9F5;border:1px solid #E5E0D5;border-radius:10px;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="execRich('formatBlock','h2')">H2</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="execRich('formatBlock','h3')">H3</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="execRich('formatBlock','p')">Paragraph</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="execRich('bold')"><strong>B</strong></button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="execRich('italic')"><em>I</em></button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="execRich('underline')"><u>U</u></button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="execRich('insertUnorderedList')">• Bullet List</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="execRich('insertOrderedList')">1. Numbered</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="insertRichLink()">🔗 Link</button>
                </div>

                <div id="visualCanvas" contenteditable="true" style="min-height:280px;padding:16px 18px;border:1px solid #D1C9B9;border-radius:12px;background:#FFF;font-size:14px;line-height:1.7;outline:none;">{!! \App\Services\HtmlSanitizer::sanitize(old('content_html', $page?->content_html ?: '<p>Write your page content here...</p>')) !!}</div>

                <textarea id="htmlSourceBox" name="content_html" rows="12" style="display:none;font-family:monospace;font-size:12.5px;">{{ old('content_html', $page?->content_html ?: '<p>Write your page content here...</p>') }}</textarea>
            </div>
        </div>

        <div>
            <div class="card">
                <h2>Publish &amp; Menu Settings</h2>

                <div style="margin-bottom:14px;">
                    <label class="field">Page Visibility</label>
                    <select name="is_active">
                        <option value="1" @selected(old('is_active', $page ? $page->is_active : true))>Published (Live)</option>
                        <option value="0" @selected(!old('is_active', $page ? $page->is_active : true))>Draft (Hidden)</option>
                    </select>
                </div>

                <div style="padding:12px;border:1px solid #E5E0D5;border-radius:12px;background:#FAF9F5;margin-bottom:16px;">
                    <label class="dm-toggle" style="margin-bottom:10px;">
                        <input type="hidden" name="add_to_menu" value="0">
                        <input type="checkbox" name="add_to_menu" value="1" @checked(old('add_to_menu', $inMenu))>
                        <span class="dm-toggle-track"></span>
                        <span>Show in Main Header Menu</span>
                    </label>
                    <div>
                        <label class="field">Menu Button Label (optional)</label>
                        <input type="text" name="menu_label" value="{{ old('menu_label') }}" placeholder="Defaults to Page Title">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">
                    {{ $isEdit ? 'Save & Publish Changes' : 'Create & Publish Page' }}
                </button>
            </div>

            <div class="card">
                <h2>Google SEO Snippet</h2>
                <div style="margin-bottom:10px;">
                    <label class="field">SEO Meta Title</label>
                    <input type="text" name="meta_title" value="{{ old('meta_title', $page?->meta_title) }}" placeholder="Defaults to Page Title">
                </div>
                <div>
                    <label class="field">SEO Meta Description</label>
                    <textarea name="meta_description" rows="3" placeholder="Short summary shown in Google search results...">{{ old('meta_description', $page?->meta_description) }}</textarea>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
let sourceMode = false;
const canvas = document.getElementById('visualCanvas');
const sourceBox = document.getElementById('htmlSourceBox');
const toolbar = document.getElementById('visualToolbar');
const toggleBtn = document.getElementById('toggleSourceBtn');

function execRich(cmd, val = null) {
    if (sourceMode) return;
    canvas.focus();
    document.execCommand(cmd, false, val);
    syncCanvasToSource();
}

function insertRichLink() {
    if (sourceMode) return;
    const url = prompt('Enter URL (e.g. /category or https://...)');
    if (url) {
        execRich('createLink', url);
    }
}

function syncCanvasToSource() {
    if (!sourceMode) {
        sourceBox.value = canvas.innerHTML;
    }
}

function toggleEditorMode() {
    sourceMode = !sourceMode;
    if (sourceMode) {
        sourceBox.value = canvas.innerHTML;
        canvas.style.display = 'none';
        toolbar.style.display = 'none';
        sourceBox.style.display = 'block';
        toggleBtn.textContent = 'Visual Editor';
    } else {
        canvas.innerHTML = sourceBox.value;
        sourceBox.style.display = 'none';
        canvas.style.display = 'block';
        toolbar.style.display = 'flex';
        toggleBtn.textContent = '</> HTML Source';
    }
}

document.getElementById('pageBuilderForm')?.addEventListener('submit', () => {
    if (!sourceMode) {
        sourceBox.value = canvas.innerHTML;
    }
});

canvas?.addEventListener('input', syncCanvasToSource);
</script>
@endpush
@endsection
