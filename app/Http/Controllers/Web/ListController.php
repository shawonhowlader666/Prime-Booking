<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BedType;
use App\Models\Commission;
use App\Models\ComplementaryService;
use App\Models\HousekeepingChecklist;
use App\Models\ItemCategory;
use App\Models\ItemUnit;
use App\Models\Promocode;
use App\Models\RoomFacility;
use App\Models\RoomSize;
use App\Models\RoomType;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Small lists a hotel keeps, all handled the same way: see, add, change, remove. */
class ListController extends Controller
{
    public const LISTS = 'facilities|beds|sizes|agents|complimentary|offers|checklist|categories|units';

    public function index(string $list): View
    {
        $config = $this->config($list, 'view');

        return view('pages.list', [
            'list' => $list,
            'config' => $config,
            'canEdit' => Gate::allows($config['manage']),
            'rows' => $config['model']::latest('id')->paginate(30),
        ]);
    }

    public function store(Request $request, string $list): RedirectResponse
    {
        $config = $this->config($list, 'manage');
        $row = $config['model']::create([...$this->data($request, $list, $config), 'hotel_id' => $this->hotelId(), 'is_active' => true]);
        AuditService::log($this->hotelId(), strtoupper($list).'_ADDED', $row);

        return back()->with('success', 'Saved.');
    }

    public function update(Request $request, string $list, int $id): RedirectResponse
    {
        $config = $this->config($list, 'manage');
        $row = $config['model']::findOrFail($id);
        $old = $row->toArray();
        $row->update($this->data($request, $list, $config, $id));
        AuditService::log($this->hotelId(), strtoupper($list).'_CHANGED', $row, $old);

        return back()->with('success', 'Saved.');
    }

    public function destroy(string $list, int $id): RedirectResponse
    {
        $config = $this->config($list, 'manage');
        $row = $config['model']::findOrFail($id);
        if (isset($config['used_by']) && $row->{$config['used_by']}()->exists()) {
            return back()->withErrors(['list' => 'This is still in use, so it cannot be removed.']);
        }
        AuditService::log($this->hotelId(), strtoupper($list).'_REMOVED', $row);
        $row->delete();

        return back()->with('success', 'Removed.');
    }

    private function data(Request $request, string $list, array $config, ?int $id = null): array
    {
        $rules = array_map(fn (array $field) => $field['rules'], $config['fields']);
        if ($list === 'offers') {
            $rules['code'] = ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('promocodes')->where('hotel_id', $this->hotelId())->ignore($id)];
            $rules['discount_value'] = 'required|numeric|min:0.01'.($request->input('discount_type') === 'PERCENT' ? '|max:100' : '');
        }

        return $request->validate($rules);
    }

    private function config(string $list, string $need): array
    {
        $rooms = ['view' => 'rooms.setup', 'manage' => 'rooms.setup'];
        $stock = ['view' => 'inventory.view', 'manage' => 'inventory.manage', 'used_by' => 'items'];
        $text = fn (string $label, string $rules = 'required|string|max:100', string $type = 'text', array $options = []) => compact('label', 'rules', 'type', 'options');
        $note = $text('Details', 'nullable|string|max:1000', 'textarea');

        $config = match ($list) {
            'facilities' => $rooms + ['title' => 'Room facilities', 'model' => RoomFacility::class, 'fields' => ['name' => $text('Name'), 'description' => $note]],
            'beds' => $rooms + ['title' => 'Bed types', 'model' => BedType::class, 'fields' => ['name' => $text('Name'), 'capacity' => $text('Sleeps', 'required|integer|min:1|max:10', 'number')]],
            'sizes' => $rooms + ['title' => 'Room sizes', 'model' => RoomSize::class, 'fields' => ['title' => $text('Name'), 'size_sqft' => $text('Square feet', 'required|numeric|min:1|max:99999', 'number')]],
            'agents' => $rooms + ['title' => 'Agents & commission', 'model' => Commission::class, 'fields' => [
                'agent_name' => $text('Agent'), 'rate_percentage' => $text('Commission %', 'required|numeric|min:0|max:100', 'number'), 'channel' => $text('Channel', 'nullable|string|max:50')]],
            'complimentary' => $rooms + ['title' => 'Complimentary items', 'model' => ComplementaryService::class, 'fields' => ['title' => $text('Name'), 'description' => $note]],
            'offers' => $rooms + ['title' => 'Offer codes', 'model' => Promocode::class, 'fields' => [
                'code' => $text('Code'),
                'discount_type' => $text('Type', 'required|in:FLAT,PERCENT', 'select', ['FLAT' => 'Amount (৳)', 'PERCENT' => 'Percent (%)']),
                'discount_value' => $text('Discount', '', 'number'),
                'room_type_id' => $text('Room type', 'nullable|tenant_exists:room_types', 'select', ['' => 'All room types'] + RoomType::orderBy('name')->pluck('name', 'id')->all()),
                'valid_from' => $text('From', 'nullable|date', 'date'),
                'valid_to' => $text('To', 'nullable|date|after_or_equal:valid_from', 'date'),
                'status' => $text('Status', 'required|in:ACTIVE,PAUSED', 'select', ['ACTIVE' => 'Active', 'PAUSED' => 'Paused'])]],
            'checklist' => ['view' => 'housekeeping.view', 'manage' => 'housekeeping.manage', 'title' => 'Cleaning checklist', 'model' => HousekeepingChecklist::class, 'fields' => [
                'checkpoint' => $text('What to check', 'required|string|max:150'), 'type' => $text('For', 'required|string|max:50')]],
            'categories' => $stock + ['title' => 'Item categories', 'model' => ItemCategory::class, 'fields' => ['name' => $text('Name'), 'description' => $note]],
            'units' => $stock + ['title' => 'Item units', 'model' => ItemUnit::class, 'fields' => ['name' => $text('Name', 'required|string|max:50'), 'short_code' => $text('Short name', 'required|string|max:20')]],
        };
        Gate::authorize($config[$need]);

        return $config;
    }
}
