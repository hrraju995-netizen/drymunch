@extends('admin.layout')

@section('title', 'Page Builder — Dry Munch Admin')
@section('heading', 'Visual Page Builder')
@section('subheading', 'Create custom storefront pages (/about, /wholesale, /faq), preview inside Admin, or bulk manage')

@section('actions')
    <a href="{{ route('admin.pages.create') }}" class="btn btn-primary">+ Create New Page</a>
@endsection

@section('content')
<div class="card" data-bulk-scope="pages">
    <div class="card-header">
        <h2>Storefront Pages ({{ $pages->count() }})</h2>
        <span class="help-text" style="margin:0;">Every published page is automatically live at <code>{{ rtrim(config('drymunch.frontend_url', 'http://localhost:3000'), '/') }}/{slug}</code></span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="pages" aria-label="Select all pages"></th>
                    <th>Page Title</th>
                    <th>URL Route</th>
                    <th>Navigation Menu</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pages as $page)
                    @php
                        $liveUrl = rtrim(config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/' . $page->slug;
                        $inMenu = in_array('/' . $page->slug, $menuHrefs ?? [], true);
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="pages" value="{{ $page->id }}" aria-label="Select {{ $page->title }}"></td>
                        <td>
                            <a href="{{ route('admin.pages.show', $page->id) }}" style="font-weight:800;color:#122911;">{{ $page->title }}</a>
                            @if ($page->eyebrow)
                                <div style="font-size:11px;color:#8B5E2B;font-weight:700;margin-top:2px;">{{ $page->eyebrow }}</div>
                            @endif
                        </td>
                        <td><code>/{{ $page->slug }}</code></td>
                        <td>
                            @if ($inMenu)
                                <span class="badge badge-green">In Header Menu</span>
                            @else
                                <span class="badge badge-gray">Not in Menu</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $page->is_active ? 'badge-green' : 'badge-amber' }}">
                                {{ $page->is_active ? 'Published' : 'Draft' }}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <a href="{{ route('admin.pages.show', $page->id) }}" class="btn btn-outline btn-sm">View</a>
                                <button type="button" class="btn btn-outline btn-sm" data-preview-url="{{ $liveUrl }}" data-preview-title="Page Preview — {{ $page->title }}">👁 Preview</button>
                                <a href="{{ route('admin.pages.edit', $page->id) }}" class="btn btn-primary btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.pages.destroy', $page->id) }}" data-confirm="Delete page /{{ $page->slug }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:28px;color:#646B61;">
                            No pages yet. <a href="{{ route('admin.pages.create') }}" style="font-weight:700;color:#122911;text-decoration:underline;">Create your first page →</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="dm-bulk-bar" data-bulk-bar="pages">
    <div style="font-size:13px;font-weight:800;">
        <span data-bulk-count="pages">0</span> page(s) selected
    </div>
    <div class="inline-form">
        <form method="POST" action="{{ route('admin.pages.bulk') }}">
            @csrf
            <div data-bulk-inputs="pages"></div>
            <input type="hidden" name="bulk_action" value="publish">
            <button type="submit" class="btn btn-outline btn-sm">✓ Publish</button>
        </form>
        <form method="POST" action="{{ route('admin.pages.bulk') }}">
            @csrf
            <div data-bulk-inputs="pages"></div>
            <input type="hidden" name="bulk_action" value="draft">
            <button type="submit" class="btn btn-outline btn-sm">Set Draft</button>
        </form>
        <form method="POST" action="{{ route('admin.pages.bulk') }}" data-confirm="Delete all selected CMS pages?">
            @csrf
            <div data-bulk-inputs="pages"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete Selected</button>
        </form>
    </div>
</div>
@endsection
