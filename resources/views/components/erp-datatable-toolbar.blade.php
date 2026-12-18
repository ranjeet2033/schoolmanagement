@props(['tableId', 'placeholder' => 'Search...', 'initialSearch' => ''])
<div class="dt-toolbar" data-dt-toolbar data-dt-table="{{ $tableId }}">
    <div class="row-actions" style="gap:6px;flex-wrap:wrap">
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:var(--muted)">
            <span>Show</span>
            <select data-dt-length style="min-height:32px;border:1px solid #cbd8e1;border-radius:7px;padding:3px 8px;font-size:12px;background:#fff">
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </label>
        <div class="dt-btn-group">
            <button type="button" data-dt-copy title="Copy to clipboard">Copy</button>
            <button type="button" data-dt-csv>CSV</button>
            <button type="button" data-dt-excel>Excel</button>
            <button type="button" data-dt-pdf>PDF</button>
            <button type="button" data-dt-print title="Print">🖨</button>
        </div>
        <div class="dropdown" data-dropdown>
            <button type="button" class="button secondary" style="min-height:32px;padding:4px 10px;font-size:12px" data-dropdown-toggle>Columns ▾</button>
            <div class="dropdown-menu" data-dropdown-menu hidden style="min-width:190px;max-height:280px;overflow:auto" data-dt-columns></div>
        </div>
    </div>
    <input type="search" data-dt-search value="{{ $initialSearch }}" placeholder="{{ $placeholder }}" style="min-height:34px;border:1px solid #cbd8e1;border-radius:8px;padding:5px 12px;font-size:12.5px;min-width:220px">
</div>
